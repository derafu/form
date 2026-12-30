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
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\Renderer\WidgetRendererInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Renderer\Support\ControlId;
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for select input widgets.
 *
 * This class handles the rendering of dropdown select fields, supporting both
 * single and multiple selections.
 */
final class SelectWidgetRenderer implements WidgetRendererInterface
{
    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(FormFieldInterface $field, array $options = []): string
    {
        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in SelectWidgetRenderer must be an instance of FormRendererInterface.'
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

        // Check if multiple selection is enabled.
        $isMultiple = $property instanceof ArraySchemaInterface;

        // Prepare CSS classes.
        $widgetClass = 'form-select';
        if ($hasErrors) {
            $widgetClass .= ' is-invalid';
        }
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }

        // Get field name.
        $name = $field->getName();
        if ($isMultiple) {
            $name .= '[]';
        }

        // Get field value (can be a single value or an array for multiple select).
        $value = $options['value'] ?? $field->getData() ?? null;

        // Build choices from the property schema (oneOf or enum).
        // For array types (multiple select) the choices live on the items
        // sub-schema — consistent with CheckboxWidgetRenderer and JSON Schema
        // semantics (items describes each element, not the array itself).
        $choices = ($isMultiple && $property->getItems() !== null)
            ? ($property->getItems()->getChoices() ?? [])
            : ($property->getChoices() ?? [])
        ;

        // Build HTML attributes for the select.
        $attrs = [
            'id' => ControlId::of($field, $options),
            'name' => $name,
            'class' => $widgetClass,
        ];

        // Add multiple attribute if necessary.
        if ($isMultiple) {
            $attrs['multiple'] = 'multiple';
        }

        // For multiple selects, pass min/max item constraints as data attributes
        // so client-side validation can enforce them (HTML <select> has no native
        // min/max for number of selections).
        if ($isMultiple) {
            if ($property->getMinItems() !== null) {
                $attrs['data-min-items'] = (string)$property->getMinItems();
            }
            if ($property->getMaxItems() !== null) {
                $attrs['data-max-items'] = (string)$property->getMaxItems();
            }
        }

        // Add validation attributes from property
        $attrs = array_merge($attrs, RequiredField::attributes($field, $options));

        // Add size attribute if specified.
        $size = $reader->get('size', ValueType::mixed());
        if ($size !== null) {
            $attrs['size'] = (string) ValueType::toNumber()->parse($size);
        }

        // Add placeholder from control options if available.
        $controlOptions = $control->getOptions();
        if (isset($controlOptions['placeholder'])) {
            $attrs['data-placeholder'] = $controlOptions['placeholder'];
        }

        // Emit cascade configuration for client-side dependent select handling.
        // The 'cascade' key may contain either 'choices' (static map) or 'url'
        // (AJAX endpoint) — the renderer is agnostic to which one is present.
        // The current value travels in the 'value' key, because the options of
        // a cascade select are loaded by the client and the select arrives
        // without them: the client selects it once they are loaded.
        if (isset($controlOptions['cascade']) && is_array($controlOptions['cascade'])) {
            $cascade = $controlOptions['cascade'];
            if ($value !== null && $value !== '') {
                $cascade['value'] = $value;
            }
            $attrs['data-cascade'] = json_encode(
                $cascade,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }

        // Apply custom attributes from options.
        $attrs = array_merge($attrs, $customAttrs);

        // Prepare context for template.
        $context = [
            'field' => $field,
            'options' => $options,
            'attrs' => $attrs,
            'has_errors' => $hasErrors,
            'choices' => $choices,
            'value' => $value,
            'is_multiple' => $isMultiple,
        ];

        // Render the template.
        return $formRenderer->getRenderer()->render('form/widget/select', $context);
    }
}
