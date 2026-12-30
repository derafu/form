<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.org>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Widget;

use Derafu\Array\ArrayReader;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\Renderer\WidgetRendererInterface;
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for radio widgets.
 */
final class RadioWidgetRenderer implements WidgetRendererInterface
{
    /**
     * Constructor.
     *
     * @param string $type The type of input to render.
     */
    public function __construct(private readonly string $type = 'radio')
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
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in RadioWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $reader = ArrayReader::fromArray($options);
        $customAttrs = $reader->getMapOf('attr', ValueType::scalar()) ?? [];

        $property = $field->getProperty();
        $control = $field->getControl();

        // The choices in groups are drawn by the widget of checkboxes only.
        if (array_key_exists('choice_groups', $options)) {
            throw new InvalidArgumentException([
                'The control "{scope}" has its choices in groups, which only the widget of checkboxes draws.',
                'scope' => $control->getScope(),
            ]);
        }

        // Determine if there are errors.
        $hasErrors = !$field->isValid();

        // Determine the CSS class of the widget.
        $widgetClass = 'form-check-input';
        if ($hasErrors) {
            $widgetClass .= ' is-invalid';
        }
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }

        $name = $field->getName();
        $value = $options['value'] ?? $field->getData();

        // Build HTML attributes for the radio.
        $attrs = [
            'type' => $this->type,
            'id' => $name . '_field',
            'name' => $name,
            'class' => $widgetClass,
        ];

        $controlOptions = $control->getOptions();
        if (!empty($controlOptions['placeholder'])) {
            $attrs['placeholder'] = $controlOptions['placeholder'];
        }

        $attrs = array_merge($attrs, $customAttrs);

        // Build choices from the property schema (oneOf or enum).
        $choices = $property->getChoices() ?? [];

        $context = [
            'field' => $field,
            'options' => $options,
            'attrs' => $attrs,
            'has_errors' => $hasErrors,
            'choices' => $choices,
            'value' => $value,
            'name' => $name,
            'required' => RequiredField::isAnnounced($field),
            'native_required' => RequiredField::isNative($field, $options),
        ];

        return $formRenderer->getRenderer()->render(
            'form/widget/radio',
            $context
        );
    }
}
