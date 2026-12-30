<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm;

use Derafu\Array\ArrayReader;
use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Factory\FormUiSchemaFactory;
use Derafu\Form\Factory\PropertySchemaFactory;
use Derafu\Form\Factory\UiSchemaElementFactory;
use Derafu\Form\Form;
use Derafu\Form\FormDefinition;
use Derafu\Form\FormField;
use Derafu\Form\Options\FormOptions;
use Derafu\Form\Rules\FormRules;
use Derafu\Form\Schema\ArraySchema;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\ObjectSchemaTrait;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\HorizontalLayout;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Value\ValueType;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests the control.options.choices shorthand.
 *
 * The shorthand lets form authors write a compact `key => label` dict in the
 * UI schema control options instead of the verbose oneOf/const/title structure.
 * It is resolved inside FormFactory::normalizeDefinition() — before any object
 * is created — so it never reaches any Control or PropertySchema object.
 *
 * The test goes through FormFactory::create() to validate the full
 * normalization pipeline; Form::fromArray() is a pure hydrator and is not
 * the right entry point for normalization tests.
 */
#[CoversClass(FormFactory::class)]
#[CoversClass(Form::class)]
#[CoversClass(PropertySchemaFactory::class)]
#[CoversClass(AbstractPropertySchema::class)]
#[CoversClass(AbstractUiSchemaElement::class)]
#[CoversClass(FormUiSchemaFactory::class)]
#[CoversClass(UiSchemaElementFactory::class)]
#[CoversClass(FormOptions::class)]
#[CoversClass(FormRules::class)]
#[CoversClass(FormSchema::class)]
#[CoversTrait(ObjectSchemaTrait::class)]
#[CoversClass(StringSchema::class)]
#[CoversClass(ArraySchema::class)]
#[CoversClass(Control::class)]
#[CoversClass(HorizontalLayout::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[CoversClass(FormField::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[CoversClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
final class FormChoicesShorthandTest extends TestCase
{
    private FormFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new FormFactory();
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Builds a minimal single-field form definition.
     *
     * @param array<string, mixed> $propertyDef  The JSON Schema property definition.
     * @param array<string, mixed> $controlOpts  The UI schema control options.
     * @return array<string, mixed>
     */
    private function def(array $propertyDef, array $controlOpts = []): array
    {
        $control = [
            'type'  => 'Control',
            'scope' => '#/properties/field',
        ];

        if ($controlOpts !== []) {
            $control['options'] = $controlOpts;
        }

        return [
            'schema' => [
                'type'       => 'object',
                'properties' => [
                    'field' => $propertyDef,
                ],
            ],
            'uischema' => [
                'type'     => 'VerticalLayout',
                'elements' => [$control],
            ],
        ];
    }

    // =========================================================================
    // String field
    // =========================================================================

    /**
     * choices on a string field injects oneOf into the schema property.
     */
    public function testStringFieldChoicesInjectsOneOf(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'string', 'title' => 'Status'],
            ['type' => 'choice', 'choices' => ['active' => 'Active', 'inactive' => 'Inactive']]
        ));

        $choices = $this->field($form, 'field')->getProperty()->getChoices();

        $this->assertSame(['active' => 'Active', 'inactive' => 'Inactive'], $choices);
    }

    /**
     * choices is removed from the control options — it must not reach the
     * Control object.
     */
    public function testStringFieldChoicesRemovedFromControlOptions(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'string'],
            ['type' => 'choice', 'choices' => ['a' => 'A', 'b' => 'B']]
        ));

        $options = $this->field($form, 'field')->getControl()->getOptions();

        $this->assertArrayNotHasKey('choices', $options);
        // Other options are preserved.
        $this->assertSame('choice', $options['type']);
    }

    /**
     * When choices is the only option key, options is dropped entirely from
     * the element (not left as an empty array).
     */
    public function testStringFieldChoicesOnlyOptionDropsOptionsKey(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'string'],
            ['choices' => ['x' => 'X']]
        ));

        $options = $this->field($form, 'field')->getControl()->getOptions();

        $this->assertSame([], $options);
    }

    /**
     * getChoices() returns the correct value → label mapping derived from
     * the promoted oneOf.
     */
    public function testStringFieldChoicesPreservesOrder(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'string'],
            ['choices' => ['c' => 'C', 'a' => 'A', 'b' => 'B']]
        ));

        $this->assertSame(
            ['c' => 'C', 'a' => 'A', 'b' => 'B'],
            $this->field($form, 'field')->getProperty()->getChoices()
        );
    }

    // =========================================================================
    // Array field (checkboxes / multi-select)
    // =========================================================================

    /**
     * choices on an array field injects oneOf into items, not into the array
     * property itself.
     */
    public function testArrayFieldChoicesInjectsOneOfIntoItems(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array'],
            ['choices' => ['php' => 'PHP', 'js' => 'JavaScript']]
        ));

        $property = $this->field($form, 'field')->getProperty();

        // The array property itself has no choices.
        $this->assertNull($property->getChoices());

        // The items sub-schema carries the choices.
        $this->assertInstanceOf(ArraySchemaInterface::class, $property);
        $this->assertNotNull($property->getItems());
        $this->assertSame(
            ['php' => 'PHP', 'js' => 'JavaScript'],
            $property->getItems()->getChoices()
        );
    }

    /**
     * choices on an array field creates items if not already defined.
     */
    public function testArrayFieldChoicesCreatesItemsWhenAbsent(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array'],
            ['choices' => ['x' => 'X', 'y' => 'Y']]
        ));

        $property = $this->field($form, 'field')->getProperty();

        $this->assertInstanceOf(ArraySchemaInterface::class, $property);
        $this->assertNotNull($property->getItems());
    }

    /**
     * choices on an array field that already has an items definition merges
     * the oneOf into it without removing other items keywords.
     */
    public function testArrayFieldChoicesMergesIntoExistingItems(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array', 'items' => ['type' => 'string']],
            ['choices' => ['a' => 'A', 'b' => 'B']]
        ));

        $property = $this->field($form, 'field')->getProperty();

        $this->assertInstanceOf(ArraySchemaInterface::class, $property);
        $items = $property->getItems();
        $this->assertNotNull($items);
        $this->assertSame('string', $items->getType());
        $this->assertSame(['a' => 'A', 'b' => 'B'], $items->getChoices());
    }

    /**
     * choices is removed from the control options for array fields too.
     */
    public function testArrayFieldChoicesRemovedFromControlOptions(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array'],
            ['choices' => ['m' => 'M']]
        ));

        $this->assertArrayNotHasKey(
            'choices',
            $this->field($form, 'field')->getControl()->getOptions()
        );
    }

    // =========================================================================
    // Nested uischema (recursion)
    // =========================================================================

    /**
     * choices inside a nested layout element (VerticalLayout > HorizontalLayout
     * > Control) is still resolved correctly.
     */
    public function testChoicesResolvedInNestedLayout(): void
    {
        $form = $this->factory->create([
            'schema' => [
                'type'       => 'object',
                'properties' => [
                    'color' => ['type' => 'string'],
                    'size'  => ['type' => 'string'],
                ],
            ],
            'uischema' => [
                'type'     => 'VerticalLayout',
                'elements' => [
                    [
                        'type'     => 'HorizontalLayout',
                        'elements' => [
                            [
                                'type'    => 'Control',
                                'scope'   => '#/properties/color',
                                'options' => ['choices' => ['red' => 'Red', 'blue' => 'Blue']],
                            ],
                            [
                                'type'    => 'Control',
                                'scope'   => '#/properties/size',
                                'options' => ['choices' => ['s' => 'Small', 'l' => 'Large']],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame(
            ['red' => 'Red', 'blue' => 'Blue'],
            $this->field($form, 'color')->getProperty()->getChoices()
        );
        $this->assertSame(
            ['s' => 'Small', 'l' => 'Large'],
            $this->field($form, 'size')->getProperty()->getChoices()
        );
    }

    /**
     * Multiple controls in the same layout each get their choices promoted
     * independently.
     */
    public function testMultipleFieldsWithChoicesInSameLayout(): void
    {
        $form = $this->factory->create([
            'schema' => [
                'type'       => 'object',
                'properties' => [
                    'status'   => ['type' => 'string'],
                    'category' => ['type' => 'string'],
                ],
            ],
            'uischema' => [
                'type'     => 'VerticalLayout',
                'elements' => [
                    [
                        'type'    => 'Control',
                        'scope'   => '#/properties/status',
                        'options' => [
                            'choices' => ['draft' => 'Draft', 'active' => 'Active'],
                        ],
                    ],
                    [
                        'type'    => 'Control',
                        'scope'   => '#/properties/category',
                        'options' => [
                            'choices' => ['books' => 'Books', 'music' => 'Music'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame(
            ['draft' => 'Draft', 'active' => 'Active'],
            $this->field($form, 'status')->getProperty()->getChoices()
        );
        $this->assertSame(
            ['books' => 'Books', 'music' => 'Music'],
            $this->field($form, 'category')->getProperty()->getChoices()
        );
    }

    // =========================================================================
    // No-op cases
    // =========================================================================

    /**
     * A control without choices is untouched.
     */
    public function testControlWithoutChoicesIsUntouched(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'string'],
            ['type' => 'choice', 'placeholder' => 'Select…']
        ));

        $this->assertNull($this->field($form, 'field')->getProperty()->getChoices());
        $this->assertSame('choice', $this->field($form, 'field')->getControl()->getOptions()['type']);
    }

    /**
     * When uischema.elements is absent, the method returns silently.
     */
    public function testEmptyDefinitionDoesNotThrow(): void
    {
        $form = $this->factory->create([
            'schema'   => ['type' => 'object'],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => []],
        ]);

        $this->assertSame([], $form->getFields());
    }

    // =========================================================================
    // LogicException cases
    // =========================================================================

    /**
     * Nested scope throws LogicException.
     */
    public function testNestedScopeThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/nested scopes/');

        $this->factory->create([
            'schema' => [
                'type'       => 'object',
                'properties' => ['address' => ['type' => 'object']],
            ],
            'uischema' => [
                'type'     => 'VerticalLayout',
                'elements' => [
                    [
                        'type'    => 'Control',
                        'scope'   => '#/properties/address/properties/city',
                        'options' => ['choices' => ['a' => 'A']],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Scope referencing a property that does not exist in the schema throws.
     */
    public function testMissingPropertyThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not found in schema/');

        $this->factory->create([
            'schema' => [
                'type'       => 'object',
                'properties' => ['other' => ['type' => 'string']],
            ],
            'uischema' => [
                'type'     => 'VerticalLayout',
                'elements' => [
                    [
                        'type'    => 'Control',
                        'scope'   => '#/properties/ghost',
                        'options' => ['choices' => ['a' => 'A']],
                    ],
                ],
            ],
        ]);
    }

    /**
     * choices on an integer field throws LogicException.
     */
    public function testIntegerFieldThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not supported for type "integer"/');

        $this->factory->create($this->def(
            ['type' => 'integer'],
            ['choices' => ['1' => 'One', '2' => 'Two']]
        ));
    }

    /**
     * choices on a number field throws LogicException.
     */
    public function testNumberFieldThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/not supported for type "number"/');

        $this->factory->create($this->def(
            ['type' => 'number'],
            ['choices' => ['1.5' => 'One point five']]
        ));
    }

    /**
     * choices when the property already has oneOf throws LogicException.
     */
    public function testExistingOneOfOnStringThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/already has oneOf defined/');

        $this->factory->create($this->def(
            [
                'type'  => 'string',
                'oneOf' => [['const' => 'a', 'title' => 'A']],
            ],
            ['choices' => ['b' => 'B']]
        ));
    }

    /**
     * choices when the array items already has oneOf throws LogicException.
     */
    public function testExistingOneOfOnArrayItemsThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageMatches('/items already has oneOf defined/');

        $this->factory->create($this->def(
            [
                'type'  => 'array',
                'items' => ['oneOf' => [['const' => 'x', 'title' => 'X']]],
            ],
            ['choices' => ['y' => 'Y']]
        ));
    }

    private function field(FormInterface $form, string $name): FormFieldInterface
    {
        $field = $form->getField($name);
        $this->assertNotNull($field);

        return $field;
    }

    // =========================================================================
    // What choices must be
    // =========================================================================

    public function testChoicesThatAreNotAnArrayAreRejected(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "choices" must be of type array<bool|float|int|string>, string given.');

        $this->factory->create($this->def(['type' => 'string'], ['choices' => 'a,b']));
    }

    public function testAChoiceThatIsNotTextNorANumberNorABooleanIsRejected(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "choices.b" must be of type bool|float|int|string, array given.');

        $this->factory->create($this->def(['type' => 'string'], ['choices' => ['a' => 'A', 'b' => ['B']]]));
    }

    public function testChoicesThatAreAListAreAccepted(): void
    {
        $form = $this->factory->create($this->def(['type' => 'string'], ['choices' => ['No', 'Yes']]));

        $this->assertSame(['0' => 'No', '1' => 'Yes'], $this->field($form, 'field')->getProperty()->getChoices());
    }

    public function testTheTitleOfAChoiceThatIsANumberOrABooleanIsText(): void
    {
        $form = $this->factory->create($this->def(['type' => 'string'], ['choices' => ['a' => 5, 'b' => 1.5, 'c' => true]]));

        $this->assertSame(['a' => '5', 'b' => '1.5', 'c' => '1'], $this->field($form, 'field')->getProperty()->getChoices());
    }

    public function testChoicesInTheDetailOfAControlThatIsNotAnObjectAreRejected(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "elements" must be of type list<map>, string given.');

        $this->factory->create($this->def(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]]],
            ['detail' => ['elements' => 'x']]
        ));
    }

    public function testChoicesOfTheDetailOfAnArrayControlArePromotedToTheItemsOfItsProperty(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['kind' => ['type' => 'string']]]],
            ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [[
                    'type' => 'Control',
                    'scope' => '#/properties/kind',
                    'options' => ['choices' => ['a' => 'A', 'b' => 'B'], 'placeholder' => 'Kind'],
                ]],
            ]]
        ));

        $property = $form->getSchema()->getProperty('field');
        $this->assertInstanceOf(ArraySchemaInterface::class, $property);
        $items = $property->getItems();
        $this->assertInstanceOf(ObjectSchemaInterface::class, $items);
        $this->assertSame(['a' => 'A', 'b' => 'B'], $items->getProperty('kind')?->getChoices());

        // The shorthand does not reach the control, and its other options stay.
        $detail = ArrayReader::fromArray($this->field($form, 'field')->getControl()->getOptions())->getMap('detail');
        $this->assertNotNull($detail);
        $elements = ArrayReader::fromArray($detail)->getListOf('elements', ValueType::map());
        $this->assertNotNull($elements);
        $this->assertSame(['placeholder' => 'Kind'], $elements[0]['options'] ?? null);
    }

    public function testTheDetailOfAControlWhoseArrayHasNoItemsIsLeftAsItIs(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array'],
            ['detail' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Label', 'text' => 'Item']]]]
        ));

        $detail = ArrayReader::fromArray($this->field($form, 'field')->getControl()->getOptions())->getMap('detail');
        $this->assertNotNull($detail);
        $this->assertSame([['type' => 'Label', 'text' => 'Item']], $detail['elements'] ?? null);
    }

    // =========================================================================
    // Choices in groups
    // =========================================================================

    /**
     * Choices in groups, as a control of permissions by module has them.
     *
     * @return list<array<string, mixed>>
     */
    private static function groupedChoices(): array
    {
        return [
            ['label' => 'Apps', 'choices' => ['apps.view' => 'View apps', 'apps.manage' => 'Manage apps']],
            ['label' => 'Identity', 'choices' => ['members.view' => 'View members']],
        ];
    }

    public function testChoicesInGroupsAreEveryChoiceOfTheSchemaAndTheGroupsOfTheControl(): void
    {
        $form = $this->factory->create($this->def(
            ['type' => 'array', 'items' => ['type' => 'string']],
            ['choices' => self::groupedChoices(), 'search' => true]
        ));

        $property = $this->field($form, 'field')->getProperty();
        $this->assertInstanceOf(ArraySchemaInterface::class, $property);
        $this->assertSame(
            ['apps.view' => 'View apps', 'apps.manage' => 'Manage apps', 'members.view' => 'View members'],
            $property->getItems()?->getChoices()
        );
        $this->assertSame(
            [
                'search' => true,
                'choice_groups' => [
                    ['label' => 'Apps', 'values' => ['apps.view', 'apps.manage']],
                    ['label' => 'Identity', 'values' => ['members.view']],
                ],
            ],
            $this->field($form, 'field')->getControl()->getOptions()
        );
    }

    public function testChoicesInGroupsAndTheGroupsWrittenTooAreRejected(): void
    {
        $this->expectException(\Derafu\Translation\Exception\Core\TranslatableLogicException::class);
        $this->expectExceptionMessage('The control "#/properties/field" has its choices in groups and the option "choice_groups" too: write only one of them.');

        $this->factory->create($this->def(
            ['type' => 'array'],
            ['choices' => self::groupedChoices(), 'choice_groups' => [['label' => 'Apps', 'values' => ['apps.view']]]]
        ));
    }

    public function testAChoiceInTwoGroupsIsRejected(): void
    {
        $this->expectException(\Derafu\Translation\Exception\Core\TranslatableLogicException::class);
        $this->expectExceptionMessage('The choice "apps.view" of the control "#/properties/field" is in more than one group.');

        $this->factory->create($this->def(
            ['type' => 'array'],
            ['choices' => [...self::groupedChoices(), ['label' => 'Other', 'choices' => ['apps.view' => 'View apps']]]]
        ));
    }

    /**
     * @return array<string, array{list<mixed>, string}>
     */
    public static function wrongGroupsProvider(): array
    {
        return [
            'a group that is not an array' => [
                [['label' => 'Apps', 'choices' => ['a' => 'A']], 'B'],
                'The key "choices.1" must be of type array, string given.',
            ],
            'a group without label' => [
                [['choices' => ['a' => 'A']]],
                'The key "choices.0.label" is required.',
            ],
            'a label that is not a text' => [
                [['label' => 5, 'choices' => ['a' => 'A']]],
                'The key "choices.0.label" must be of type string, int given.',
            ],
            'a group without choices' => [
                [['label' => 'Apps']],
                'The key "choices.0.choices" is required.',
            ],
            'a choice of a group that is not a text' => [
                [['label' => 'Apps', 'choices' => ['a' => ['A']]]],
                'The key "choices.0.choices.a" must be of type bool|float|int|string, array given.',
            ],
            'a group with another key' => [
                [['label' => 'Apps', 'choices' => ['a' => 'A'], 'icon' => 'x']],
                'The key "choices.0.icon" is not allowed; the allowed keys are: label, choices.',
            ],
        ];
    }

    /**
     * @param list<mixed> $choices
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('wrongGroupsProvider')]
    public function testAWrongGroupOfChoicesIsRejected(array $choices, string $message): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->factory->create($this->def(['type' => 'array'], ['choices' => $choices]));
    }
}
