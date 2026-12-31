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
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Translation\MessageTranslator;
use Derafu\Value\ValueType;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Renderer for multiple checkboxes: an array whose items have choices.
 *
 * Options of the control:
 *
 *   - `search`: `true` draws an input that filters the options by their
 *     label; an integer draws it only when the field has at least that many
 *     options. `false` (the default) draws none.
 *   - `select_all`: `true` draws a box that checks or unchecks all the
 *     options (and one in each group). `false` by default.
 *   - `choice_groups`: the options in groups, each one with its `label` and
 *     the `values` of its choices; every choice is in one group. The
 *     shorthand of `choices` in groups writes it.
 *
 * With `search` or `select_all` the widget also shows how many options are
 * checked of all of them. The script of the widget (`checkboxes-widget.js`)
 * filters, checks and keeps that count; the server draws the state of the
 * field as it is. The texts of the widget are in the language of the
 * translator.
 */
final class CheckboxWidgetRenderer implements WidgetRendererInterface
{
    /**
     * The translator of the texts of the package.
     */
    private readonly MessageTranslator $translator;

    /**
     * Constructor.
     *
     * @param TranslatorInterface|null $translator The translator of the texts
     * of the widget, or `null` for English.
     * @param string|null $locale The locale of the texts, or `null` for the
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
    public function render(
        FormFieldInterface $field,
        array $options = []
    ): string {
        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in CheckboxWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $reader = ArrayReader::fromArray($options);
        $customAttrs = $reader->getMapOf('attr', ValueType::scalar()) ?? [];

        $property = $field->getProperty();
        $scope = $field->getControl()->getScope();

        // Determine if there are errors.
        $hasErrors = !$field->isValid();

        // Prepare CSS classes.
        $widgetClass = 'form-check-input';
        if ($hasErrors) {
            $widgetClass .= ' is-invalid';
        }
        $extraClass = $reader->getString('widget_class');
        if ($extraClass !== null) {
            $widgetClass .= ' ' . $extraClass;
        }

        // Get field name.
        $name = $field->getName();

        // Get field value.
        $value = $options['value'] ?? $field->getData();

        // For multiple checkboxes, ensure value is an array.
        if (!is_array($value)) {
            // Handle case where single value is passed.
            $value = $value !== null && $value !== '' ? [$value] : [];
        }

        // Build choices from the property schema (oneOf or enum).
        // For array-type fields the choices live on the items sub-schema;
        // for other field types they live on the property itself.
        $choices = ($property instanceof ArraySchemaInterface && $property->getItems() !== null)
            ? ($property->getItems()->getChoices() ?? [])
            : ($property->getChoices() ?? []);

        if (empty($choices)) {
            throw new InvalidArgumentException([
                'CheckboxWidgetRenderer: No choices found for multiple checkbox field "{name}"',
                'name' => $name,
            ]);
        }

        $search = $this->search($options['search'] ?? false, count($choices), $scope);
        $selectAll = $reader->getBool('select_all') ?? false;

        // The options, in their groups (one without label when the choices are
        // not in groups), with the position of each one in the field.
        $groupReaders = $reader->getReaders('choice_groups', ValueType::map());
        $groups = [];
        $position = 0;
        $checked = 0;
        foreach ($this->groups($groupReaders, $choices, $scope) as $group) {
            $groupOptions = [];
            foreach ($group['values'] as $choiceValue) {
                $isChecked = in_array($choiceValue, $value);
                $groupOptions[] = [
                    'value' => $choiceValue,
                    'label' => $choices[$choiceValue],
                    'id' => $name . '_' . $position . '_field',
                    'checked' => $isChecked,
                ];
                $position++;
                $checked += $isChecked ? 1 : 0;
            }
            $groups[] = [
                'label' => $group['label'],
                'options' => $groupOptions,
                'all_checked' => !in_array(false, array_column($groupOptions, 'checked'), true),
                'select_all_label' => $group['label'] === null
                    ? null
                    : $this->translator->trans('Select all in {group}', ['group' => $group['label']]),
            ];
        }

        // Prepare context for template.
        $context = [
            'field' => $field,
            'options' => $options,
            'groups' => $groups,
            'in_groups' => $groupReaders !== null,
            'name' => $name,
            'attrs' => $customAttrs,
            'widget_class' => $widgetClass,
            'has_errors' => $hasErrors,
            'required' => RequiredField::isAnnounced($field),
            'search' => $search,
            'select_all' => $selectAll,
            'checked_count' => $checked,
            'total_count' => count($choices),
            'texts' => [
                'search' => $this->translator->trans('Search'),
                'select_all' => $this->translator->trans('Select all'),
                'no_match' => $this->translator->trans('No option matches the search.'),
            ],
        ];

        // Render the template.
        return $formRenderer->getRenderer()->render(
            'form/widget/checkbox',
            $context
        );
    }

    /**
     * Whether the search is drawn, from the option `search`: `true`, `false`,
     * or the number of options from which it is drawn.
     *
     * @param mixed $search The option.
     * @param int $count The number of options of the field.
     * @param string $scope The scope of the control.
     * @throws InvalidArgumentException If the option is not one of those.
     */
    private function search(mixed $search, int $count, string $scope): bool
    {
        if (is_bool($search)) {
            return $search;
        }

        if (!is_int($search) || $search < 1) {
            throw new InvalidArgumentException([
                'The option "search" of the control "{scope}" must be a boolean or an integer greater than 0, {type} given.',
                'scope' => $scope,
                'type' => get_debug_type($search),
            ]);
        }

        return $count >= $search;
    }

    /**
     * The groups of the options: the ones of the option `choice_groups`, or
     * one without label with every choice.
     *
     * @param list<ArrayReader<array-key>>|null $readers The groups of the
     * option `choice_groups`, or `null` if it has none.
     * @param array<array-key, string> $choices The choices of the field.
     * @param string $scope The scope of the control.
     * @return list<array{label: string|null, values: list<array-key>}>
     * @throws InvalidArgumentException If a group is not what it must be, a
     * value is not a choice, or a choice is in more than one group or in none.
     */
    private function groups(?array $readers, array $choices, string $scope): array
    {
        if ($readers === null) {
            return [['label' => null, 'values' => array_keys($choices)]];
        }

        $groups = [];
        $grouped = [];
        foreach ($readers as $group) {
            $group->assertOnlyKeys('label', 'values');
            $label = $group->requireString('label');
            $values = [];
            foreach ($group->requireList('values') as $groupValue) {
                if (!(is_int($groupValue) || is_string($groupValue)) || !array_key_exists($groupValue, $choices)) {
                    throw new InvalidArgumentException([
                        'The group "{group}" of the control "{scope}" has the value "{value}", which is not one of its choices.',
                        'group' => $label,
                        'scope' => $scope,
                        'value' => is_scalar($groupValue) ? (string) $groupValue : get_debug_type($groupValue),
                    ]);
                }
                if (array_key_exists($groupValue, $grouped)) {
                    throw new InvalidArgumentException([
                        'The choice "{value}" of the control "{scope}" is in more than one group.',
                        'value' => $groupValue,
                        'scope' => $scope,
                    ]);
                }
                $grouped[$groupValue] = true;
                $values[] = $groupValue;
            }
            if ($values === []) {
                throw new InvalidArgumentException([
                    'The group "{group}" of the control "{scope}" has no choices.',
                    'group' => $label,
                    'scope' => $scope,
                ]);
            }
            $groups[] = ['label' => $label, 'values' => $values];
        }

        foreach (array_keys($choices) as $choiceValue) {
            if (!array_key_exists($choiceValue, $grouped)) {
                throw new InvalidArgumentException([
                    'The choice "{value}" of the control "{scope}" is in no group.',
                    'value' => $choiceValue,
                    'scope' => $scope,
                ]);
            }
        }

        return $groups;
    }
}
