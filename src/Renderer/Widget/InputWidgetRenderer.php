<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Widget;

use Derafu\Array\ArrayReader;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Service\Notation\HtmlDateNotation;
use Derafu\Date\Service\Notation\HtmlDateTimeLocalNotation;
use Derafu\Date\Service\Notation\HtmlMonthNotation;
use Derafu\Date\Service\Notation\HtmlTimeNotation;
use Derafu\Date\Service\Notation\HtmlWeekNotation;
use Derafu\File\ByteSize;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\Renderer\WidgetRendererInterface;
use Derafu\Form\Contract\Schema\IntegerSchemaInterface;
use Derafu\Form\Contract\Schema\NumberSchemaInterface;
use Derafu\Form\Contract\Schema\StringSchemaInterface;
use Derafu\Form\Renderer\Support\ControlId;
use Derafu\Form\Renderer\Support\NumericLimits;
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for input widgets.
 */
final class InputWidgetRenderer implements WidgetRendererInterface
{
    /**
     * The inputs whose value is the text of a date or of a time.
     */
    private const DATE_TYPES = ['date', 'datetime-local', 'time', 'month', 'week'];

    /**
     * The types of the inputs of HTML.
     */
    private const INPUT_TYPES = [
        'button', 'checkbox', 'color', 'date', 'datetime-local', 'email',
        'file', 'hidden', 'month', 'number', 'password', 'radio', 'range',
        'reset', 'search', 'submit', 'tel', 'text', 'time', 'url', 'week',
    ];

    /**
     * The types of the controls that are not a type of input, with the type
     * of input that writes them.
     */
    private const OPTION_TYPES = [
        'telephone' => 'tel',
        'duration' => 'text',
        'masked' => 'text',
        'regex' => 'text',
        'ipv4' => 'text',
        'ipv6' => 'text',
        'hostname' => 'text',
        'uuid' => 'text',
        'datetime' => 'datetime-local',
        'percent' => 'number',
        'float' => 'number',
        'money' => 'number',
        // HTML's <input type="image"> is a submit button: an image is a file
        // that is uploaded.
        'image' => 'file',
    ];

    /**
     * Constructor.
     *
     * @param string $type The type of input to render.
     */
    public function __construct(private readonly string $type = 'text')
    {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(
        FormFieldInterface $field,
        array $options = []
    ): string {
        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in InputWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $reader = ArrayReader::fromArray($options);
        $customAttrs = $reader->getMapOf('attr', ValueType::scalar()) ?? [];

        $property = $field->getProperty();
        $control = $field->getControl();

        // Determine if there are errors.
        $hasErrors = !$field->isValid();

        // Determine the type of input to render.
        $type = isset($customAttrs['type'])
            ? (string) $customAttrs['type']
            : $this->inputType($reader->getString('type') ?? $this->type, $control->getScope());

        // Prepare CSS classes.
        $widgetClass = 'form-control';

        if ($type === 'checkbox') {
            $widgetClass = 'form-check-input';
        } elseif ($type === 'range') {
            $widgetClass .= ' form-range';
        }
        if ($hasErrors) {
            $widgetClass .= ' is-invalid';
        }
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }

        // Get field name.
        $name = $field->getName();

        // Get field value. With `always_empty` the field never shows one (what
        // was sent, the default of the schema or the option `value`): it
        // comes out as the form was first drawn.
        $value = $reader->getBool('always_empty') === true
            ? null
            : ($options['value'] ?? $field->getData() ?? null);

        // Build HTML attributes for the input.
        $attrs = [
            'type' => $type,
            'id' => ControlId::of($field, $options),
            'name' => $name,
            'class' => $widgetClass,
        ];

        // Set value if provided.
        if ($value !== null) {
            if ($type === 'checkbox') {
                if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                    $attrs['checked'] = 'checked';
                }
            } elseif (is_object($value) && in_array($type, self::DATE_TYPES, true)) {
                // A value of the calendar or a date that was read (a cast, an entity):
                // it is written as the field has it, a date with the day and the time
                // that it shows in its own zone.
                $text = $this->dateValue($type, $value);
                if ($text !== null) {
                    $attrs['value'] = $text;
                }
            } elseif (is_array($value) && in_array($type, self::DATE_TYPES, true)) {
                // A field of a date or a time has a text, never an array: it shows empty.
            } else {
                if (is_array($value) || is_object($value)) {
                    $value = json_encode($value);
                }
                $attrs['value'] = $value;
            }
        }

        if ($property instanceof StringSchemaInterface) {
            if ($property->getMinLength() !== null) {
                $attrs['minlength'] = (string)$property->getMinLength();
            }

            if ($property->getMaxLength() !== null) {
                $attrs['maxlength'] = (string)$property->getMaxLength();
            }

            if ($property->getPattern() !== null) {
                $attrs['pattern'] = $property->getPattern();
            }
        }

        if ($type === 'range') {
            // The same control of HTML as the slider: the same limits, step
            // and value.
            $limits = NumericLimits::forRange($property, $name, $control->getOptions(), $value);
            $attrs['min'] = $limits['min'];
            $attrs['max'] = $limits['max'];
            $attrs['step'] = $limits['step'];
            $attrs['value'] = $limits['value'];
        } elseif ($property instanceof IntegerSchemaInterface || $property instanceof NumberSchemaInterface) {
            $attrs = array_merge($attrs, NumericLimits::forInput($property, $name));
        }

        // Add placeholder from control options if available.
        $controlOptions = $control->getOptions();
        if (!empty($controlOptions['placeholder'])) {
            $attrs['placeholder'] = $controlOptions['placeholder'];
        }

        // Handle multiple file inputs: append [] to name and add multiple attr.
        if ($type === 'file' && !empty($controlOptions['multiple'])) {
            $attrs['name'] .= '[]';
            $attrs['multiple'] = 'multiple';
        }

        // Image upload controls restrict accepted MIME types to images.
        if ($type === 'file' && $control->getControlType() === 'image') {
            $attrs['accept'] = 'image/*';
        }

        // The files that the browser offers (`accept`): extensions or MIME types,
        // like `.xml` or `.p12,.pfx`. It replaces the one of the image controls.
        if ($type === 'file' && !empty($controlOptions['accept'])) {
            $attrs['accept'] = $controlOptions['accept'];
        }

        // The sizes (in bytes) that the server asks of the files, for a script
        // of the page that wants to check them before the file is sent.
        // A size that is not a size is not an attribute: the rule of the file
        // says it when the file is validated.
        if ($type === 'file') {
            $sizes = ArrayReader::fromArray($controlOptions, $control->getScope());
            foreach (['min_size' => 'data-min-size', 'max_size' => 'data-max-size'] as $option => $attribute) {
                $size = $sizes->get($option, ValueType::oneOf(ValueType::string(), ValueType::int()));
                $bytes = $size !== null ? ByteSize::parse((string) $size) : null;
                if ($bytes !== null) {
                    $attrs[$attribute] = (string) $bytes;
                }
            }
        }

        // Handle readonly from schema property or control options.
        if ($property->isReadOnly() || !empty($controlOptions['readonly'])) {
            $attrs['readonly'] = 'readonly';
        }

        // What says that the field is required.
        if ($type !== 'hidden') {
            $attrs = array_merge($attrs, RequiredField::attributes($field, $options));
        }

        // Apply custom attributes from options.
        $attrs = array_merge($attrs, $customAttrs);

        // Prepare context for template.
        $context = [
            'field' => $field,
            'options' => $options,
            'attrs' => $attrs,
            'has_errors' => $hasErrors,
        ];

        // Render the template.
        return $formRenderer->getRenderer()->render(
            'form/widget/input',
            $context
        );
    }

    /**
     * Writes a value as the value of a field of a date or a time, with the
     * notation of the field: a `Day` or a date in `date`, a `DayTime` or a date
     * in `datetime-local`, a `Month` in `month`, a `Week` in `week` and a `Time`
     * or a date in `time` (see the HTML notations of `derafu/date`).
     *
     * @return string|null The text, or `null` if the field cannot show the value
     * (a value of another type, a year out of 1 to 9999, or a fraction of the
     * second that the field does not have): the field shows empty.
     */
    private function dateValue(string $type, object $value): ?string
    {
        $notation = match ($type) {
            'date' => new HtmlDateNotation(),
            'datetime-local' => new HtmlDateTimeLocalNotation(),
            'month' => new HtmlMonthNotation(),
            'week' => new HtmlWeekNotation(),
            default => new HtmlTimeNotation(),
        };

        try {
            return $notation->format($value);
        } catch (InvalidDateException) {
            return null;
        }
    }

    /**
     * The type of the input of a type of control: a type of input of HTML, or
     * the type of input that writes a type of the controls of the package.
     *
     * @param string $type The type of the control.
     * @param string $scope The scope of the control, for the errors.
     * @return string The type of the input.
     * @throws InvalidArgumentException If the type is not one of them.
     */
    private function inputType(string $type, string $scope): string
    {
        if (isset(self::OPTION_TYPES[$type])) {
            return self::OPTION_TYPES[$type];
        }

        if (in_array($type, self::INPUT_TYPES, true)) {
            return $type;
        }

        throw new InvalidArgumentException([
            'The type "{type}" of the control "{scope}" is not a type of an input.',
            'type' => $type,
            'scope' => $scope,
        ]);
    }
}
