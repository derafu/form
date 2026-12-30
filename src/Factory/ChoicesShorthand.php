<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Factory;

use Derafu\Array\ArrayReader;
use Derafu\Translation\Exception\Core\TranslatableLogicException as LogicException;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Promotes the `options.choices` of the controls to a `oneOf` of the schema.
 *
 * Every `control.options.choices` dict found in the definition is promoted to a
 * proper `oneOf` (const+title pairs) on the corresponding schema property, and
 * the `choices` key is removed so it never reaches any object.
 *
 * This is a write-time convenience: authors may write a compact dict instead of
 * the verbose oneOf/const/title structure. The dict is promoted when the form is
 * created, and is never persisted to any object.
 *
 * ## Choices in groups
 *
 * `choices` can be a list of groups, each one with its `label` and its
 * `choices` (the same dict): `[{"label": "Apps", "choices": {"apps.view":
 * "View apps"}}, ...]`. The choices of every group are the `oneOf` of the
 * property, and the groups go to the option `choice_groups` of the control,
 * each one with the values of its choices (`[{"label": "Apps", "values":
 * ["apps.view"]}]`), which the widget of checkboxes draws.
 *
 * ## Behaviour by property type
 *
 *   - `string`          → oneOf injected directly on the property.
 *   - `array`           → oneOf injected on `property.items` (each item
 *                         must be one of the listed values — checkboxes /
 *                         multi-select pattern).
 *   - `integer`/`number`→ NOT supported. Use oneOf directly in the schema.
 *                         Throws LogicException if attempted.
 *
 * ## Error conditions
 *
 *   - LogicException:
 *       - Nested scope (`#/properties/a/properties/b`) — not supported in v1.
 *       - Property referenced by scope not found in schema.
 *       - Property type is `integer` or `number`.
 *       - Property already has a `oneOf` defined (ambiguity).
 *       - Array property's `items` already has a `oneOf` defined (ambiguity).
 *   - LogicException, for choices in groups:
 *       - The control has the option `choice_groups` too.
 *       - A choice is in more than one group.
 *   - InvalidArgumentException:
 *       - `choices` is not an array, or one of its values is not a string, a
 *         number or a boolean.
 *       - A group is not a `label` (a text) and its `choices`.
 *
 * The schema and the UI schema are not modified: the new ones are returned.
 */
final class ChoicesShorthand
{
    /**
     * The scope of a property that is directly in the schema.
     */
    private const SCOPE = '/^#\/properties\/([^\/]+)$/';

    /**
     * Promotes the choices of the controls to the properties of the schema.
     *
     * @param array<string, mixed> $schema The schema of the form.
     * @param array<string, mixed> $uischema The UI schema of the form.
     * @return array{array<string, mixed>, array<string, mixed>} The schema and
     * the UI schema, in this order.
     * @throws LogicException On any of the conditions of the class.
     * @throws InvalidArgumentException If `choices` is not what it must be.
     */
    public function apply(array $schema, array $uischema): array
    {
        $elements = ArrayReader::fromArray($uischema)->getListOf('elements', ValueType::map());
        $properties = ArrayReader::fromArray($schema)->getMapOf('properties', ValueType::map());

        if (empty($elements) || empty($properties)) {
            return [$schema, $uischema];
        }

        [$elements, $properties] = $this->walk($elements, $properties);

        $schema['properties'] = $properties;
        $uischema['elements'] = $elements;

        return [$schema, $uischema];
    }

    /**
     * Walks the elements, promoting the choices of every control.
     *
     * @param list<array<string, mixed>> $elements
     * @param array<string, array<string, mixed>> $properties
     * @return array{list<array<string, mixed>>, array<string, array<string, mixed>>}
     */
    private function walk(array $elements, array $properties): array
    {
        foreach ($elements as $index => $element) {
            [$element, $properties] = $this->walkElement($element, $properties);
            $elements[$index] = $element;
        }

        return [$elements, $properties];
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, array<string, mixed>> $properties
     * @return array{array<string, mixed>, array<string, array<string, mixed>>}
     */
    private function walkElement(array $element, array $properties): array
    {
        $reader = ArrayReader::fromArray($element);

        // Recurse into layout elements (VerticalLayout, HorizontalLayout,
        // Group, Category, Categorization…) before processing controls so
        // nested controls are also handled.
        $children = $reader->getListOf('elements', ValueType::map());
        if ($children !== null) {
            [$children, $properties] = $this->walk($children, $properties);
            $element['elements'] = $children;
        }

        // Only Control elements carry options.choices.
        if (($element['type'] ?? null) !== 'Control') {
            return [$element, $properties];
        }

        $scope = $reader->getString('scope') ?? '';
        $options = $reader->getMap('options') ?? [];

        // Recurse into the detail elements of array Controls, using the array
        // property's items.properties as the nested property scope.
        [$options, $properties] = $this->walkDetail($options, $scope, $properties);

        if ($options !== []) {
            $element['options'] = $options;
        }

        if (!isset($options['choices'])) {
            return [$element, $properties];
        }

        // Choices in groups are a list of groups (a choice is never an array):
        // their choices are the ones of the schema, and their groups go to the
        // option `choice_groups` of the control.
        $groups = null;
        if (is_array($options['choices']) && array_is_list($options['choices']) && array_filter($options['choices'], is_array(...)) !== []) {
            [$choices, $groups] = $this->groupedChoices($options, $scope);
        } else {
            $choices = ArrayReader::fromArray($options)->get('choices', ValueType::arrayOf(ValueType::scalar()));
        }

        // Reject nested scopes — not supported in v1.
        if (!preg_match(self::SCOPE, $scope, $m)) {
            throw new LogicException([
                'choices shorthand does not support nested scopes: "{scope}". Use oneOf directly in the schema for nested properties.',
                'scope' => $scope,
            ]);
        }

        $name = $m[1];

        // The property must exist in the schema.
        if (!array_key_exists($name, $properties)) {
            throw new LogicException([
                'choices shorthand: property "{name}" not found in schema (referenced by scope "{scope}").',
                'name' => $name,
                'scope' => $scope,
            ]);
        }

        $property = $properties[$name];
        $type = $property['type'] ?? 'string';

        // Integer and number selects are not supported via shorthand. The const
        // values would silently become strings (JSON object keys are always
        // strings), producing wrong validation. Use oneOf directly in the schema
        // instead.
        if ($type === 'integer' || $type === 'number') {
            throw new LogicException([
                'choices shorthand is not supported for type "{type}" (property "{name}"). Use oneOf directly in the schema to preserve numeric const values.',
                'type' => $type,
                'name' => $name,
            ]);
        }

        // Build the oneOf array from the choices dict.
        $oneOf = [];
        foreach ($choices ?? [] as $const => $title) {
            $oneOf[] = ['const' => $const, 'title' => (string) $title];
        }

        if ($type === 'array') {
            // For array types, choices describe each item's allowed values.
            $items = ArrayReader::fromArray($property)->getMap('items') ?? [];

            if (isset($items['oneOf'])) {
                throw new LogicException([
                    'choices shorthand: property "{name}" items already has oneOf defined. Remove either the choices shorthand or the items.oneOf.',
                    'name' => $name,
                ]);
            }

            $items['oneOf'] = $oneOf;
            $property['items'] = $items;
        } else {
            // String (and any other scalar type).
            if (isset($property['oneOf'])) {
                throw new LogicException([
                    'choices shorthand: property "{name}" already has oneOf defined. Remove either the choices shorthand or the schema oneOf.',
                    'name' => $name,
                ]);
            }

            $property['oneOf'] = $oneOf;
        }

        $properties[$name] = $property;

        // Remove choices from the control options — it must not reach any
        // Control object — and drop the options key entirely when it becomes
        // empty.
        unset($options['choices']);
        if ($groups !== null) {
            $options['choice_groups'] = $groups;
        }
        if ($options === []) {
            unset($element['options']);
        } else {
            $element['options'] = $options;
        }

        return [$element, $properties];
    }

    /**
     * Reads the choices in groups of a control: each group has its `label` and
     * its `choices` (value => title), and a choice is in one group only.
     *
     * @param array<string, mixed> $options The options of the control.
     * @param string $scope The scope of the control.
     * @return array{array<array-key, bool|float|int|string>, list<array{label: string, values: list<array-key>}>}
     *     The choices of every group, and the groups with the values of their
     *     choices.
     * @throws LogicException If the groups are written too, or a choice is in
     * more than one group.
     * @throws InvalidArgumentException If a group is not what it must be.
     */
    private function groupedChoices(array $options, string $scope): array
    {
        if (array_key_exists('choice_groups', $options)) {
            throw new LogicException([
                'The control "{scope}" has its choices in groups and the option "choice_groups" too: write only one of them.',
                'scope' => $scope,
            ]);
        }

        $choices = [];
        $groups = [];
        foreach (ArrayReader::fromArray($options)->requireReaders('choices') as $group) {
            $group->assertOnlyKeys('label', 'choices');
            $label = $group->requireString('label');
            $values = [];
            foreach ($group->requireArrayOf('choices', ValueType::scalar()) as $value => $title) {
                if (array_key_exists($value, $choices)) {
                    throw new LogicException([
                        'The choice "{value}" of the control "{scope}" is in more than one group.',
                        'value' => $value,
                        'scope' => $scope,
                    ]);
                }
                $choices[$value] = $title;
                $values[] = $value;
            }
            $groups[] = ['label' => $label, 'values' => $values];
        }

        return [$choices, $groups];
    }

    /**
     * Walks the elements of the detail of a control, with the properties of the
     * items of its array property.
     *
     * @param array<string, mixed> $options The options of the control.
     * @param string $scope The scope of the control.
     * @param array<string, array<string, mixed>> $properties
     * @return array{array<string, mixed>, array<string, array<string, mixed>>}
     *     The options and the properties.
     */
    private function walkDetail(array $options, string $scope, array $properties): array
    {
        $detail = ArrayReader::fromArray($options)->getMap('detail');
        $elements = $detail === null ? null : ArrayReader::fromArray($detail)->getListOf('elements', ValueType::map());

        if ($detail === null || $elements === null || !preg_match(self::SCOPE, $scope, $m)) {
            return [$options, $properties];
        }

        $name = $m[1];
        $items = ArrayReader::fromArray($properties[$name] ?? [])->getMap('items');
        $itemProperties = $items === null
            ? null
            : ArrayReader::fromArray($items)->getMapOf('properties', ValueType::map());

        if ($items === null || $itemProperties === null) {
            return [$options, $properties];
        }

        [$elements, $itemProperties] = $this->walk($elements, $itemProperties);

        $detail['elements'] = $elements;
        $options['detail'] = $detail;
        $items['properties'] = $itemProperties;
        $properties[$name]['items'] = $items;

        return [$options, $properties];
    }
}
