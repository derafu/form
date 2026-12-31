<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Processor;

use Derafu\Array\ArrayReader;
use Derafu\DataProcessor\RuleSet;
use Derafu\File\ByteSize;
use Derafu\File\Mime;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\FormRulesResolverInterface;
use Derafu\Form\Contract\Rules\FormRulesInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\BooleanSchemaInterface;
use Derafu\Form\Contract\Schema\IntegerSchemaInterface;
use Derafu\Form\Contract\Schema\NumberSchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Form\Contract\Schema\StringSchemaInterface;
use Derafu\Form\Contract\UiSchema\ControlInterface;
use Derafu\Form\Schema\Pattern;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Resolves the complete, merged processing rules for every field in a form.
 *
 * Combines three sources per field:
 *   1. Rules derived from the JSON Schema property definition.
 *   2. Rules derived from the UI schema control options.
 *   3. Explicit rules from the form's 'rules' section, merged on top.
 *
 * Merge strategy:
 *   - cast:      explicit replaces derived (mutually exclusive).
 *   - sanitize / transform / validate: explicit appended after derived.
 *   - required:  always placed first in validate, deduplicated.
 *
 * Note: 'required' is a property of the parent ObjectSchema (getRequired()),
 * not of a leaf property. It is injected by resolveFormToRules() and must not
 * be derived from the property object itself.
 *
 * A rule that can never fail is not derived: a minimum length or a minimum of
 * items of 1 or less (a value that is not empty meets it, and an empty one is
 * not validated, or it is rejected because it is required), and the validator
 * of the type of a number when the cast of the field already gives that type.
 * The explicit rules are kept as they are written.
 */
final class FormRulesResolver implements FormRulesResolverInterface
{
    /**
     * The validators of the type of a number that each cast always meets:
     * the cast rejects what is not a number, and gives one of its type.
     *
     * @var array<string, list<string>>
     */
    private const array VALIDATORS_MET_BY_CAST = [
        'integer' => ['int', 'numeric'],
        'int' => ['int', 'numeric'],
        'float' => ['numeric'],
        'decimal' => ['numeric'],
    ];

    /**
     * {@inheritDoc}
     */
    public function resolve(FormInterface $form): void
    {
        $form->getRules()->fill(array_map(
            static fn (RuleSet $rules): array => $rules->toArray(),
            $this->resolveFormToRules($form)
        ));
    }

    /**
     * {@inheritDoc}
     *
     * @return array{transform?: list<string>, sanitize?: list<string>, cast?: string, validate?: list<string>}
     */
    public function mapSchemaToRules(PropertySchemaInterface $property): array
    {
        $rules = $this->deriveRules($property);

        return (new RuleSet(
            $rules->cast,
            $rules->transform,
            $rules->sanitize,
            $this->withoutValidatorsMetByCast($rules->cast, $rules->validate)
        ))->toArray();
    }

    /**
     * Derives the rules of a property from its schema.
     *
     * @param PropertySchemaInterface $property The JSON Schema property object.
     * @return RuleSet The rules (the casting ones only for the supported types).
     */
    private function deriveRules(PropertySchemaInterface $property): RuleSet
    {
        $type = $property->getType();

        return new RuleSet(
            cast: $this->isTypeSupportedForCasting($type) ? $this->mapTypeToCastRule($type) : null,
            transform: $this->derivesTransformRules($property),
            sanitize: $this->derivesSanitizeRules($property),
            validate: $this->derivesValidateRules($property),
        );
    }

    // =========================================================================
    // Private resolution logic
    // =========================================================================

    /**
     * Resolves all field rules for the form and returns the rules used
     * internally by resolve() to build the FormRulesInterface.
     *
     * @param FormInterface $form
     * @return array<string, RuleSet>
     */
    private function resolveFormToRules(FormInterface $form): array
    {
        $fieldRules = [];
        // What the definition declares: the rules that are in the form now may
        // be the ones that a previous resolution gave.
        $explicitRules = $form->getRules()->toArray();

        foreach ($form->getFields() as $fieldName => $field) {
            $rules = $this->resolveFieldToRules(
                $field,
                RuleSet::fromArray($explicitRules[$fieldName] ?? [])
            );

            $fieldRules[$fieldName] = $this->withRequired($rules, $field->isRequired());

            // The items of an array are not fields of the form: their rules
            // are the ones of the schema of its items, in the path of the field
            // with `*` in the place of the position of each item. The value
            // of an upload is not the one that its schema describes (see
            // resolveFieldToRules()): it has no rules of the schema, neither
            // for it nor for its items.
            $property = $field->getProperty();
            if ($property instanceof ArraySchemaInterface && !$this->isUploadControl($field->getControl())) {
                $fieldRules += $this->resolveItemsToRules($property, $fieldName, $explicitRules);
            }
        }

        return $fieldRules;
    }

    /**
     * Ensures that 'required' fires first and appears exactly once when the
     * value is required, regardless of what additional rules may have added.
     * This produces a meaningful "required" error rather than "invalid file
     * format" when no value is submitted.
     */
    private function withRequired(RuleSet $rules, bool $required): RuleSet
    {
        if (!$required) {
            return $rules;
        }

        $validate = array_values(
            array_filter($rules->validate, fn (string $r) => $r !== 'required')
        );
        array_unshift($validate, 'required');

        return new RuleSet($rules->cast, $rules->transform, $rules->sanitize, $validate);
    }

    /**
     * Resolves the rules of the items of an array, from the schema of its
     * items.
     *
     * @param ArraySchemaInterface $array The schema of the array.
     * @param string $path The path of the array (`tags`, `tags.*.words`).
     * @param array<string, array<string, mixed>> $explicitRules The rules of the
     * form's 'rules' section, by path.
     * @return array<string, RuleSet> The rules, by path (`tags.*`).
     */
    private function resolveItemsToRules(ArraySchemaInterface $array, string $path, array $explicitRules): array
    {
        $items = $array->getItems();

        // An item that is in the array has a value: an empty item is not
        // an item that is missing, it is an item that has no value. An
        // array without `items` accepts any item, but it must have one.
        return $items !== null
            ? $this->resolveNodeToRules($items, $path . '.*', true, $explicitRules)
            : [$path . '.*' => $this->withRequired(
                RuleSet::fromArray($explicitRules[$path . '.*'] ?? []),
                true
            )]
        ;
    }

    /**
     * Resolves the rules of a value that is inside an item of an array, and
     * the ones of the values that it has.
     *
     * The properties of an object that is an item are not fields of the
     * form either: they are reached through the item.
     *
     * @param PropertySchemaInterface $schema The schema of the value.
     * @param string $path The path of the value (`tags.*`, `tags.*.tag`).
     * @param bool $required Whether the object that has the value requires it.
     * @param array<string, array<string, mixed>> $explicitRules The rules of the
     * form's 'rules' section, by path.
     * @param bool $isProperty Whether the value is a property of an object
     * (`tags.*.tag`), not an item (`tags.*`).
     * @return array<string, RuleSet> The rules, by path.
     */
    private function resolveNodeToRules(
        PropertySchemaInterface $schema,
        string $path,
        bool $required,
        array $explicitRules,
        bool $isProperty = false
    ): array {
        // A property of an object that is an item is drawn in its row as a
        // field is (an object is a text with its JSON), and is read as one.
        // An item is drawn as a row with its values; an item whose schema does
        // not describe its values (an object without properties, an array
        // without items) has none, and its row is a text with its JSON (see
        // CollectionWidgetRenderer and WidgetFactory).
        $derived = $this->deriveRules($schema);
        if (
            $isProperty
            || ($schema instanceof ObjectSchemaInterface && $schema->getProperties() === [])
            || ($schema instanceof ArraySchemaInterface && $schema->getItems() === null)
        ) {
            $derived = new RuleSet(
                $derived->cast,
                array_merge($this->derivesFieldTransformRules($schema), $derived->transform),
                $derived->sanitize,
                $derived->validate
            );
        }
        $rules = [$path => $this->withRequired(
            $this->mergeAdditionalRules($derived, RuleSet::fromArray($explicitRules[$path] ?? [])),
            $required
        )];

        if ($schema instanceof ArraySchemaInterface) {
            $rules += $this->resolveItemsToRules($schema, $path, $explicitRules);
        } elseif ($schema instanceof ObjectSchemaInterface) {
            foreach ($schema->getProperties() as $name => $property) {
                $rules += $this->resolveNodeToRules(
                    $property,
                    $path . '.' . $name,
                    in_array($name, $schema->getRequired(), true),
                    $explicitRules,
                    true
                );
            }
        }

        return $rules;
    }

    /**
     * Resolves Derafu Data Processor rules for a single form field.
     *
     * Considers both the schema property definition and the UI control
     * configuration, then merges any explicit additional rules on top.
     *
     * @param FormFieldInterface $field The form field to resolve.
     * @param RuleSet $additionalRules Extra rules from the form's 'rules' section.
     * @return RuleSet The complete Data Processor rules for this field.
     */
    private function resolveFieldToRules(FormFieldInterface $field, RuleSet $additionalRules): RuleSet
    {
        $property = $field->getProperty();
        $control = $field->getControl();

        // Upload controls (file, image) carry an array value ($_FILES-style or
        // PSR-7 UploadedFileInterface), never a plain string. Applying cast or
        // sanitize rules designed for strings would throw a CastingException.
        // Their only relevant processing is file/image validation.
        if ($this->isUploadControl($control)) {
            return $this->resolveUploadRules($control, $additionalRules);
        }

        // Start with schema-based rules.
        $rules = $this->deriveRules($property);

        // Apply UI-specific transformations and validations based on control
        // options.
        // The control of a password does not trim it either.
        $sanitize = $control->getControlType() === 'password'
            ? array_values(array_diff($rules->sanitize, ['trim']))
            : $rules->sanitize
        ;
        $rules = new RuleSet(
            cast: $rules->cast,
            transform: array_merge(
                $this->derivesFieldTransformRules($property),
                $rules->transform
            ),
            sanitize: $sanitize,
            validate: array_values(array_unique(array_merge(
                $rules->validate,
                $this->derivesControlValidateRules($control)
            ))),
        );

        // Merge explicit rules from the form's 'rules' section on top.
        return $this->mergeAdditionalRules($rules, $additionalRules);
    }

    /**
     * Whether the control is an upload (`file`, `image`).
     */
    private function isUploadControl(ControlInterface $control): bool
    {
        return in_array($control->getControlType(), ['file', 'image'], true);
    }

    /**
     * Merges explicit additional rules into the schema/UI-derived rules.
     *
     * Merge strategy per category:
     *   - cast:      explicit replaces derived (scalar, mutually exclusive).
     *   - sanitize:  explicit appended after derived (sequential pipeline).
     *   - transform: explicit appended after derived (sequential pipeline).
     *   - validate:  explicit appended after derived (all rules must pass).
     *
     * @param RuleSet $rules The rules derived from schema and UI schema.
     * @param RuleSet $additionalRules The extra rules from the form's 'rules' section.
     * @return RuleSet The merged rules.
     */
    private function mergeAdditionalRules(RuleSet $rules, RuleSet $additionalRules): RuleSet
    {
        // cast: explicit replaces derived entirely. When the cast type changes,
        // the derived sanitizers are also cleared because they were derived for
        // the original schema type (e.g. 'trim' is only safe on strings; after
        // casting to integer it would cause a SanitizationException). Any
        // explicit sanitizers from the 'rules' section are added back below.
        $cast = $rules->cast;
        $sanitize = $rules->sanitize;
        $validate = $rules->validate;
        if ($additionalRules->cast !== null) {
            $cast = $additionalRules->cast;
            if ($rules->cast !== $cast) {
                $sanitize = [];

                // The validators that were derived from a text (its length, its
                // format, its pattern, its choices) are for that text: the cast
                // reads it, refuses it if it is not what it reads, and gives
                // another type that they cannot validate. That the field is
                // required is not one of them: it is added to the rules of the
                // field afterwards.
                if ($rules->cast === 'string') {
                    $validate = [];
                }
            }
        }

        // sanitize, transform, validate: explicit appended after derived.
        // The derived validators of the type of a number that the cast of the
        // field meets can never fail: they are not kept.
        return new RuleSet(
            cast: $cast,
            transform: array_merge($rules->transform, $additionalRules->transform),
            sanitize: array_merge($sanitize, $additionalRules->sanitize),
            validate: array_merge(
                $this->withoutValidatorsMetByCast($cast, $validate),
                $additionalRules->validate
            ),
        );
    }

    /**
     * The derived validators without the ones of the type of a number that
     * the cast always meets (`int` after the cast `integer`).
     *
     * @param string|null $cast The cast of the field.
     * @param list<string> $validate The derived validators.
     * @return list<string>
     */
    private function withoutValidatorsMetByCast(?string $cast, array $validate): array
    {
        $met = self::VALIDATORS_MET_BY_CAST[$cast ?? ''] ?? [];

        return array_values(array_diff($validate, $met));
    }

    // =========================================================================
    // Schema derivation helpers
    // =========================================================================

    /**
     * @param string $type JSON Schema type.
     * @return bool
     */
    private function isTypeSupportedForCasting(string $type): bool
    {
        return in_array($type, ['string', 'integer', 'number', 'boolean']);
    }

    /**
     * @param string $type JSON Schema type.
     * @return string Data Processor cast rule.
     */
    private function mapTypeToCastRule(string $type): string
    {
        return match ($type) {
            'integer' => 'integer',
            'number' => 'float',
            'boolean' => 'boolean',
            default => 'string',
        };
    }

    /**
     * @param PropertySchemaInterface $property
     * @return list<string>
     */
    private function derivesSanitizeRules(PropertySchemaInterface $property): array
    {
        // A password is not trimmed: its spaces at the ends are part of it.
        return $property instanceof StringSchemaInterface && $property->getFormat() !== 'password'
            ? ['trim']
            : [];
    }

    /**
     * @param PropertySchemaInterface $property
     * @return list<string>
     */
    private function derivesTransformRules(PropertySchemaInterface $property): array
    {
        // An array of the schema is a list. The keys that the browser sends
        // with its items (`tags[3]`) are positions, not data: the items
        // keep their order and the keys are 0, 1, 2... A key that is not a
        // position (`tags[x]`) is not an item of a list.
        if ($property instanceof ArraySchemaInterface) {
            return ['indexed_to_list'];
        }

        return $property instanceof StringSchemaInterface && $property->getFormat() === 'email'
            ? ['lowercase']
            : [];
    }

    /**
     * @param PropertySchemaInterface $property
     * @return list<string>
     */
    private function derivesValidateRules(PropertySchemaInterface $property): array
    {
        $rules = [];

        // String validations.
        if ($property instanceof StringSchemaInterface) {
            // A minimum of 1 or less can never fail (see the class).
            if ($property->getMinLength() !== null && $property->getMinLength() > 1) {
                $rules[] = "min_length:{$property->getMinLength()}";
            }

            if ($property->getMaxLength() !== null) {
                $rules[] = "max_length:{$property->getMaxLength()}";
            }

            $formatRule = $property->getFormat() !== null
                ? $this->mapFormatToValidationRule($property->getFormat())
                : null
            ;
            if ($formatRule !== null) {
                $rules[] = $formatRule;
            }

            if ($property->getPattern() !== null) {
                // JSON Schema patterns are ECMA (no delimiters). The DataProcessor's
                // RegexRule uses preg_match(), which requires PCRE delimiters.
                $rules[] = 'regex:' . Pattern::toRegex($property->getPattern());
            }

            $mediaTypeRule = $property->getContentMediaType() !== null
                ? $this->mapContentMediaTypeToValidationRule($property->getContentMediaType())
                : null
            ;
            if ($mediaTypeRule !== null) {
                $rules[] = $mediaTypeRule;
            }
        }

        // choices validation: derives allowed values from oneOf (const+title pairs)
        // or enum (plain list). getChoices() normalises both sources to [value => label].
        // A boolean has no choices to list: it is fixed to `true` or to `false`
        // with `const` or with an `enum` of that one value (the terms of a
        // service, for example, with `const: true`).
        if ($property instanceof BooleanSchemaInterface) {
            if ($property->getConst() === true || $property->getEnum() === [true]) {
                $rules[] = 'accepted';
            } elseif ($property->getConst() === false || $property->getEnum() === [false]) {
                $rules[] = 'declined';
            }
        } else {
            $choices = $property->getChoices();
            $const = $property->getConst();
            if ($choices !== null) {
                $rules[] = $this->inRule(array_keys($choices));
            } elseif (is_string($const) || is_int($const) || is_float($const)) {
                $rules[] = $this->inRule([$const]);
            }
        }

        // Integer validations.
        if ($property instanceof IntegerSchemaInterface) {
            $rules[] = 'int';

            if ($property->getMinimum() !== null) {
                $rules[] = "gte:{$property->getMinimum()}";
            }

            if ($property->getMaximum() !== null) {
                $rules[] = "lte:{$property->getMaximum()}";
            }

            array_push($rules, ...$this->derivesNumericLimitRules($property));
        }

        // Number (float) validations.
        if ($property instanceof NumberSchemaInterface) {
            $rules[] = 'numeric';

            if ($property->getMinimum() !== null) {
                $rules[] = "gte:{$property->getMinimum()}";
            }

            if ($property->getMaximum() !== null) {
                $rules[] = "lte:{$property->getMaximum()}";
            }

            array_push($rules, ...$this->derivesNumericLimitRules($property));
        }

        // An object is an array of PHP: an item of an array that must be an
        // object and is a text is not one. It is not a map, because PHP turns
        // the name of a property that is a number (`"1"`) into an integer key.
        if ($property instanceof ObjectSchemaInterface) {
            $rules[] = 'array';
        }

        // Array validations.
        if ($property instanceof ArraySchemaInterface) {
            // A minimum of 1 or less can never fail (see the class).
            if ($property->getMinItems() !== null && $property->getMinItems() > 1) {
                $rules[] = "min_items:{$property->getMinItems()}";
            }

            if ($property->getMaxItems() !== null) {
                $rules[] = "max_items:{$property->getMaxItems()}";
            }

            if ($property->needUniqueItems() === true) {
                $rules[] = 'unique';
            }

            array_push($rules, ...$this->derivesContainsRules($property));
        }

        return $rules;
    }

    /**
     * The rules of `contains`, `minContains` and `maxContains`.
     *
     * Only a `contains` with `const` or `enum` can be derived, because the
     * rules compare the elements with a list of values. Without `minContains`
     * at least one element must match; `minContains: 0` allows none.
     *
     * @param ArraySchemaInterface $property
     * @return list<string>
     */
    private function derivesContainsRules(ArraySchemaInterface $property): array
    {
        $values = $this->containsValues($property->getContains());
        if ($values === null) {
            return [];
        }

        $list = $this->escapedList($values);
        $rules = [];

        $min = $property->getMinContains();
        if ($min === null) {
            $rules[] = "contains:{$list}";
        } elseif ($min > 0) {
            $rules[] = "min_contains:{$min},{$list}";
        }

        $max = $property->getMaxContains();
        if ($max !== null) {
            $rules[] = "max_contains:{$max},{$list}";
        }

        return $rules;
    }

    /**
     * The values of a `contains` schema, when it is a `const` or an `enum`.
     *
     * @param array<string, mixed>|null $contains
     * @return list<string|int|float>|null Null if the values can not be compared.
     */
    private function containsValues(?array $contains): ?array
    {
        if ($contains === null) {
            return null;
        }

        if (array_key_exists('const', $contains)) {
            $values = [$contains['const']];
        } elseif (isset($contains['enum']) && is_array($contains['enum'])) {
            $values = array_values($contains['enum']);
        } else {
            return null;
        }

        // The rules never match a boolean, null or array, and an empty text
        // is not a parameter.
        foreach ($values as $value) {
            if ((!is_string($value) && !is_int($value) && !is_float($value)) || $value === '') {
                return null;
            }
        }

        return $values !== [] ? $values : null;
    }

    /**
     * The limits that exclude their value and the multiple of a number.
     *
     * @param IntegerSchemaInterface|NumberSchemaInterface $property
     * @return list<string>
     */
    private function derivesNumericLimitRules(IntegerSchemaInterface|NumberSchemaInterface $property): array
    {
        $rules = [];

        if ($property->getExclusiveMinimum() !== null) {
            $rules[] = "gt:{$property->getExclusiveMinimum()}";
        }

        if ($property->getExclusiveMaximum() !== null) {
            $rules[] = "lt:{$property->getExclusiveMaximum()}";
        }

        if ($property->getMultipleOf() !== null) {
            $rules[] = "multiple_of:{$property->getMultipleOf()}";
        }

        return $rules;
    }

    /**
     * The rule `in` with some choices.
     *
     * A comma that is in a choice is escaped, because it would split it.
     *
     * @param list<string|int|float> $choices The values that are valid.
     * @return string The rule.
     */
    private function inRule(array $choices): string
    {
        return 'in:' . $this->escapedList($choices);
    }

    /**
     * The values as the parameters of a rule.
     *
     * @param list<string|int|float> $values
     * @return string The values separated by commas.
     */
    private function escapedList(array $values): string
    {
        return implode(',', array_map(
            static fn (string|int|float $value): string => str_replace(',', '\\,', (string) $value),
            $values
        ));
    }

    // =========================================================================
    // UI control derivation helpers
    // =========================================================================

    /**
     * The transforms of a field, or of a value of an item, that come from its
     * schema as something that the form draws.
     *
     * @param PropertySchemaInterface $property The schema of the field.
     * @return list<string>
     */
    private function derivesFieldTransformRules(PropertySchemaInterface $property): array
    {
        // A field or a value of an item that is an array or an object and is
        // drawn as text (the input of a value that has no widget of its own,
        // the JSON editor) has its value written as JSON (see
        // InputWidgetRenderer): it comes back as JSON, and it is read as JSON.
        return $property instanceof ArraySchemaInterface || $property instanceof ObjectSchemaInterface
            ? ['json_to_array']
            : [];
    }

    /**
     * The rules of the controls that are not an upload, from their type.
     *
     * @param ControlInterface $control The UI control element.
     * @return list<string>
     */
    private function derivesControlValidateRules(ControlInterface $control): array
    {
        $rule = match ($control->getControlType()) {
            'ipv4' => 'ip:v4',
            'ipv6' => 'ip:v6',
            'hostname', 'uuid', 'url', 'time', 'color', 'month', 'week' => $control->getControlType(),
            default => null,
        };

        return $rule !== null ? [$rule] : [];
    }

    /**
     * Resolves the rules of an upload control (`file` or `image`).
     *
     * The rule of the control has the size limits that the control says
     * (`max_size` and `min_size`, a text or an integer), and the one of an
     * image control also the most pixels (`max_pixels`, a text or an integer)
     * and whether the image is opened whole (`whole`, a boolean). The values
     * are given to the rule as they are written, and the rule says whether they
     * are valid when the file is validated. The types of files are the union of
     * the ones that the control offers (`accept`) and the ones of the rule
     * `mimetype` that is written in the `rules` of the form, and an empty file
     * has the type of an empty file if the control accepts it (`min_size` is 0).
     *
     * @param ControlInterface $control The upload control.
     * @param RuleSet $additionalRules The extra rules from the form's 'rules' section.
     * @return RuleSet The rules of the field.
     * @throws InvalidArgumentException If an option is not of its type, or a
     * file control has an option of the images.
     */
    private function resolveUploadRules(ControlInterface $control, RuleSet $additionalRules): RuleSet
    {
        $type = (string) $control->getControlType();
        $options = $control->getOptions();
        $reader = ArrayReader::fromArray($options, $control->getScope());
        $number = ValueType::oneOf(ValueType::string(), ValueType::int());

        $parameters = [];
        $sizes = [];
        foreach (['max_size', 'min_size'] as $option) {
            $sizes[$option] = $reader->get($option, $number);
            if ($sizes[$option] !== null) {
                $parameters[] = $option . '=' . $sizes[$option];
            }
        }

        if ($type === 'image') {
            $pixels = $reader->get('max_pixels', $number);
            if ($pixels !== null) {
                $parameters[] = 'max_pixels=' . $pixels;
            }
            if ($reader->get('whole', ValueType::bool()) === true) {
                $parameters[] = 'whole';
            }
        } else {
            foreach (['max_pixels', 'whole'] as $option) {
                if (isset($options[$option])) {
                    throw new InvalidArgumentException([
                        'The "{option}" option of the control "{scope}" is only for image controls.',
                        'option' => $option,
                        'scope' => $control->getScope(),
                    ]);
                }
            }
        }

        $validate = [$parameters === [] ? $type : $type . ':' . implode(',', $parameters)];

        // The `mimetype` that was written is not another rule: its types are
        // joined with the ones of `accept`.
        $types = $this->derivesTypesFromAccept($options['accept'] ?? null);
        $explicit = [];
        foreach ($additionalRules->validate as $rule) {
            $written = explode(':', $rule, 2);
            $writtenTypes = $written[0] === 'mimetype'
                ? array_filter(
                    array_map('trim', explode(',', $written[1] ?? '')),
                    static fn (string $mimetype): bool => $mimetype !== ''
                )
                : []
            ;

            // A rule that has no types is left as it is, to fail as it is.
            if ($writtenTypes === []) {
                $explicit[] = $rule;
                continue;
            }

            array_push($types, ...$writtenTypes);
        }
        $types = array_values(array_unique($types));

        if ($types !== []) {
            if ($sizes['min_size'] !== null && ByteSize::parse((string) $sizes['min_size']) === 0) {
                $types[] = 'application/x-empty';
            }
            $validate[] = 'mimetype:' . implode(',', array_unique($types));
        }

        return $this->mergeAdditionalRules(
            new RuleSet(validate: $validate),
            new RuleSet(
                cast: $additionalRules->cast,
                transform: $additionalRules->transform,
                sanitize: $additionalRules->sanitize,
                validate: $explicit,
            )
        );
    }

    /**
     * Derives the MIME types that a file control receives from its `accept`.
     *
     * Each element of `accept` is a MIME type, a whole type (`image/*`, that the
     * rule `mimetype` understands), or an extension with the types that it is
     * known to have. If one of them is none of those (an extension that is not
     * known, or a wildcard that is not `type/*`), nothing is derived, because the types of the
     * rest would be fewer than the ones that the control offers.
     *
     * @param mixed $accept The option `accept` of the control.
     * @return list<string> The types, or an empty list if they can not be
     * derived.
     */
    private function derivesTypesFromAccept(mixed $accept): array
    {
        if (!is_string($accept)) {
            return [];
        }

        $types = [];
        foreach (explode(',', $accept) as $element) {
            $element = strtolower(trim($element));
            if ($element === '') {
                continue;
            }

            if (str_starts_with($element, '.')) {
                $elementTypes = Mime::typesOfExtension($element);
            } elseif (preg_match('~^[a-z0-9][a-z0-9!#$&^_.+-]*/(?:\*|[a-z0-9][a-z0-9!#$&^_.+-]*)$~', $element)) {
                $elementTypes = [$element];
            } else {
                $elementTypes = [];
            }

            if ($elementTypes === []) {
                return [];
            }

            array_push($types, ...$elementTypes);
        }

        return array_values(array_unique($types));
    }

    // =========================================================================
    // Format / media-type helpers
    // =========================================================================

    /**
     * @param string $format JSON Schema format.
     * @return string|null Data Processor validation rule, or `null` if the
     * format has no rule (as `password`, that accepts any text).
     */
    private function mapFormatToValidationRule(string $format): ?string
    {
        return match ($format) {
            'email' => 'email',
            'uri' => 'url',
            'url' => 'url',
            'date' => 'date',
            'date-time' => 'datetime_local',
            'time' => 'time',
            'color' => 'color',
            'month' => 'month',
            'week' => 'week',
            'tel' => 'regex:/^[\+]?[0-9\s\-\(\)]+$/',
            'hostname' => 'hostname',
            'ipv4' => 'ip:v4',
            'ipv6' => 'ip:v6',
            'uuid' => 'uuid',
            'regex' => 'regex_pattern',
            'base64' => 'base64',
            'json' => 'json',
            default => null,
        };
    }

    /**
     * @param string $contentMediaType JSON Schema contentMediaType.
     * @return string|null Data Processor validation rule, or `null` if the
     * media type has no rule.
     */
    private function mapContentMediaTypeToValidationRule(string $contentMediaType): ?string
    {
        return match ($contentMediaType) {
            'application/json' => 'json',
            'text/json' => 'json',
            default => null,
        };
    }
}
