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
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Translation\MessageTranslator;
use Derafu\Value\ValueType;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Renderer for a field of chips: a list of texts that is written in one input.
 *
 * Each text is a chip with a hidden input (`name[]`), and the text that is
 * being written is in an input without a name: the script of the widget
 * (`chips-input.js`) turns what is written into chips. Each chip shows the
 * errors of its item. The button of each chip says which chip it removes, in
 * the language of the translator.
 */
final class ChipsWidgetRenderer implements WidgetRendererInterface
{
    /**
     * The translator of the texts of the package.
     */
    private readonly MessageTranslator $translator;

    /**
     * Constructor.
     *
     * @param TranslatorInterface|null $translator The translator of the names
     * of the buttons, or `null` for English.
     * @param string|null $locale The locale of the names, or `null` for the
     * one of the translator.
     */
    public function __construct(?TranslatorInterface $translator = null, ?string $locale = null)
    {
        $this->translator = new MessageTranslator($translator, FormTranslationResourceProvider::TEXTS_DOMAIN, $locale);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(FormFieldInterface $field, array $options = []): string
    {
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in ChipsWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $property = $field->getProperty();
        if (!$property instanceof ArraySchemaInterface) {
            throw new InvalidArgumentException(
                'ChipsWidgetRenderer requires an ArraySchemaInterface property.'
            );
        }

        $reader = ArrayReader::fromArray($options);
        $name = $field->getName();

        // The chips are the items of the value, in their positions: the
        // errors of each item are in its position too.
        $value = $options['value'] ?? $field->getData();
        $chips = [];
        foreach (is_array($value) ? array_values($value) : [] as $index => $item) {
            $text = is_scalar($item) ? (string) $item : (string) json_encode($item);
            $chips[] = [
                'value' => $text,
                'errors' => $field->getItemErrors()[$index] ?? [],
                'remove_label' => $this->removeLabel($text),
            ];
        }

        // The input where the texts are written. It is required while there
        // is no chip (the script keeps it so).
        $widgetClass = 'derafu-form-chips-input border-0 flex-grow-1';
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }
        $attrs = [
            'type' => 'text',
            'id' => ControlId::of($field, $options),
            'class' => $widgetClass,
            'autocomplete' => 'off',
        ];
        $isNativeRequired = RequiredField::isNative($field, $options);
        if ($isNativeRequired && $chips === []) {
            $attrs['required'] = 'required';
        } elseif (RequiredField::isAnnounced($field)) {
            $attrs['aria-required'] = 'true';
        }
        $placeholder = $field->getControl()->getOptions()['placeholder'] ?? null;
        if (is_string($placeholder)) {
            $attrs['placeholder'] = $placeholder;
        }
        $attrs = array_merge($attrs, $reader->getMapOf('attr', ValueType::scalar()) ?? []);

        return $formRenderer->getRenderer()->render('form/widget/chips', [
            'field' => $field,
            'options' => $options,
            'name' => $name,
            'chips' => $chips,
            'attrs' => $attrs,
            'has_errors' => !$field->isValid(),
            'is_required' => $isNativeRequired,
            'max_items' => $property->getMaxItems(),
            // The name of the button of a chip that the script adds, with the
            // placeholder `{value}` that the script replaces by its text.
            'remove_label' => $this->removeLabel('{value}'),
        ]);
    }

    /**
     * The name of the button that removes a chip.
     */
    private function removeLabel(string $value): string
    {
        return $this->translator->trans('Remove {value}', ['value' => $value]);
    }
}
