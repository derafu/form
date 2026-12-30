<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Widget;

use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\StringSchemaInterface;
use Derafu\Form\Contract\Widget\WidgetFactoryInterface;
use Derafu\Form\Contract\Widget\WidgetInterface;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;

/**
 * Factory class for creating widget instances.
 */
final class WidgetFactory implements WidgetFactoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function create(FormFieldInterface $field): WidgetInterface
    {
        $widgetType = $this->determineWidgetType($field);

        return new Widget($widgetType);
    }

    /**
     * Determines the appropriate widget type based on the form field.
     *
     * @param FormFieldInterface $field The form field.
     * @return string The widget type (e.g., 'text', 'email', 'select', etc.).
     * @throws InvalidArgumentException If the "widget" option is not a string.
     */
    private function determineWidgetType(FormFieldInterface $field): string
    {
        $property = $field->getProperty();
        $control = $field->getControl();

        // Check if the control has a specific widget type defined in options.
        $options = $control->getOptions();
        if (isset($options['widget'])) {
            return is_string($options['widget']) ? $options['widget'] : throw new InvalidArgumentException([
                'The "widget" option of the control "{scope}" must be a string, {given} given.',
                'scope' => $control->getScope(),
                'given' => get_debug_type($options['widget']),
            ]);
        }

        // Determine widget type based on property type and format.
        // A control of type `hidden` is a hidden input, whatever the value is.
        if ($control->getControlType() === 'hidden') {
            return 'hidden';
        }

        $type = $property->getType();
        $format = $property instanceof StringSchemaInterface
            ? $property->getFormat()
            : null
        ;

        // Map property type and format to widget type.
        if ($property instanceof StringSchemaInterface) {
            if ($format === 'email') {
                return 'email';
            } elseif ($format === 'date') {
                return 'date';
            } elseif ($format === 'date-time') {
                return 'datetime';
            } elseif ($format === 'week') {
                return 'week';
            } elseif ($format === 'month') {
                return 'month';
            } elseif ($format === 'password' || ($options['type'] ?? null) === 'password') {
                return 'password';
            } elseif ($format === 'time') {
                return 'time';
            } elseif ($format === 'color') {
                return 'color';
            } elseif ($control->getControlType() === 'radio') {
                return 'radio';
            } elseif ($control->getControlType() === 'choice') {
                return 'select';
            } elseif ($format === 'uri') {
                return 'url';
            } elseif ($property->getChoices() !== null) {
                return 'select';
            } elseif (
                !empty($options['multi'])
                || (
                    $property->getMaxLength() !== null
                    && $property->getMaxLength() > 255
                )
                || $control->getControlType() === 'textarea'
            ) {
                return 'textarea';
            }
            return 'text';
        } elseif (
            $type === 'number'
            || $type === 'integer'
            || $type === 'float'
            || $control->getControlType() === 'float'
            || $type === 'percent'
        ) {
            // Check if slider widget is explicitly requested.
            if ($control->getControlType() === 'slider') {
                return 'slider';
            }
            // Check if range widget is explicitly requested: the same control
            // as the slider (an input of type range), without the label of
            // its value.
            if ($control->getControlType() === 'range') {
                return 'range';
            }
            return 'number';
        } elseif ($type === 'boolean') {
            return 'checkbox';
        } elseif ($type === 'array') {
            // A list of texts that is written as chips.
            if ($control->getControlType() === 'chips') {
                return 'chips';
            }
            // An array without items has no schema to draw each item with: it
            // is a text with its JSON, as an object without properties is.
            if ($property instanceof ArraySchemaInterface && $property->getItems() === null) {
                return 'text';
            }
            if (
                $property instanceof ArraySchemaInterface
                && $property->getItems() !== null
                && $property->getItems()->getChoices() !== null
            ) {
                return 'checkboxes';
            }
            return 'collection';
        } elseif ($type === 'object') {
            return 'compound';
        }

        // Check if the control has a specific format defined in options.
        if (isset($options['format'])) {
            // A boolean property already gives a single checkbox: the format asks for
            // multiple checkboxes.
            if ($options['format'] === 'checkbox') {
                return 'checkboxes';
            }
        }

        // Default to text.
        return 'text';
    }
}
