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
use Derafu\Form\Renderer\Support\ControlId;
use Derafu\Form\Renderer\Support\NumericLimits;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for range slider input widgets.
 */
final class SliderWidgetRenderer implements WidgetRendererInterface
{
    /**
     * Constructor.
     *
     * @param string $type The type of input to render.
     */
    public function __construct(private readonly string $type = 'range')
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
                'The "renderer" option in SliderWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $reader = ArrayReader::fromArray($options);
        $customAttrs = $reader->getMapOf('attr', ValueType::scalar()) ?? [];

        $property = $field->getProperty();
        $control = $field->getControl();

        // Determine if there are errors.
        $hasErrors = !$field->isValid();

        // Determine the CSS class of the widget.
        $widgetClass = 'form-range';
        if ($hasErrors) {
            $widgetClass .= ' is-invalid';
        }
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }

        $name = $field->getName();
        $value = $options['value'] ?? $field->getData();

        // Build HTML attributes for the input.
        $attrs = [
            'type' => $this->type,
            'id' => ControlId::of($field, $options),
            'name' => $name,
            'class' => $widgetClass,
        ];

        // The limits and the step of the control are over the ones of the
        // schema, and the value is the one that the browser will have (see
        // NumericLimits).
        $limits = NumericLimits::forRange($property, $name, $control->getOptions(), $value);
        $attrs['min'] = $limits['min'];
        $attrs['max'] = $limits['max'];
        $attrs['step'] = $limits['step'];
        $attrs['value'] = $limits['value'];

        // Merge additional attributes from options
        $attrs = array_merge($attrs, $customAttrs);

        // Additional slider-specific options
        $sliderOptions = [
            'show_value' => $options['show_value'] ?? true,
            'unit' => $options['unit'] ?? '',
            'label' => $options['label'] ?? null,
        ];

        $context = [
            'field' => $field,
            'options' => array_merge($options, $sliderOptions),
            'attrs' => $attrs,
            'has_errors' => $hasErrors,
            'value' => $attrs['value'],
            'name' => $name,
            'min' => $attrs['min'],
            'max' => $attrs['max'],
            'step' => $attrs['step'],
        ];

        $template = 'form/widget/slider';

        return $formRenderer->getRenderer()->render($template, $context);
    }
}
