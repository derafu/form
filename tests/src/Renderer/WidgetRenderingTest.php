<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Renderer;

use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\FormDefinition;
use Derafu\Form\Renderer\Widget\TextareaWidgetRenderer;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Value\Exception\TypeMismatchException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * What the renderers of the widgets and of the elements write for the values
 * that the definition of a field can have.
 */
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainElementRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainWidgetRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormExtensionProvider::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[CoversClass(TextareaWidgetRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\SelectWidgetRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\ControlRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\NumericLimits::class)]
#[CoversClass(\Derafu\Form\Renderer\FormRenderer::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\FormFactory::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererRegistry::class)]
#[CoversClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\NumberSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\UiSchema\Group::class)]
#[UsesClass(\Derafu\Form\UiSchema\Label::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Processor\UiSchemaRuleEvaluator::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\VerticalLayoutRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\UiSchema\ConditionSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaCompositeCondition::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaCondition::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaRule::class)]
#[UsesClass(\Derafu\Form\UiSchema\HorizontalLayout::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\RequiredField::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\ControlId::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\CategorizationRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RuleOptions::class)]
final class WidgetRenderingTest extends TestCase
{
    /**
     * Renders the row of a field.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     * @param array<string, mixed> $options
     * @param array<string, mixed> $form Keys of the definition of the form to add.
     */
    private function row(
        array $property,
        array $control,
        array $options = [],
        array $form = [],
        bool $required = false
    ): string {
        // Both definitions have string keys; recursive replacement preserves them.
        /** @var array<string, mixed> $definition */
        $definition = array_replace_recursive([
            'schema' => [
                'type' => 'object',
                'properties' => ['field' => $property + ['type' => 'string']],
                'required' => $required ? ['field'] : [],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/field'] + $control],
            ],
        ], $form);
        $form = (new FormFactory())->create($definition);

        $field = $form->getField('field');
        $this->assertNotNull($field);

        return html_entity_decode(
            (new FormTestContainer())->getFormRenderer()->renderElement($field->getControl(), $form, $options)
        );
    }

    #[Test]
    public function shouldRenderASelectWithItsStateAndItsExtraClass(): void
    {
        $html = $this->row(
            ['enum' => ['a', 'b']],
            ['options' => ['placeholder' => 'Pick one']],
            ['widget_class' => 'extra'],
            ['errors' => ['field' => ['Bad']]],
            true
        );

        $this->assertStringContainsString('class="form-select is-invalid extra"', $html);
        $this->assertStringContainsString('required="required"', $html);
        $this->assertStringContainsString('data-placeholder="Pick one"', $html);
    }

    #[Test]
    public function shouldRenderAMultipleSelectWithTheLimitsOfTheItems(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['enum' => ['a', 'b']], 'minItems' => 1, 'maxItems' => 2],
            ['options' => ['widget' => 'select']]
        );

        $this->assertStringContainsString('name="field[]"', $html);
        $this->assertStringContainsString('multiple="multiple"', $html);
        $this->assertStringContainsString('data-min-items="1"', $html);
        $this->assertStringContainsString('data-max-items="2"', $html);
    }

    #[Test]
    public function shouldRenderARadioWithItsStateAndTheValueAsJson(): void
    {
        $html = $this->row(
            ['enum' => ['a', 'b']],
            ['options' => ['widget' => 'radio', 'placeholder' => 'Pick one']],
            ['widget_class' => 'extra'],
            ['errors' => ['field' => ['Bad']]],
            true
        );

        $this->assertStringContainsString('class="form-check-input is-invalid extra"', $html);
        $this->assertStringContainsString('aria-required="true"', $html);

        $html = $this->row(['enum' => ['a', 'b']], ['options' => ['widget' => 'radio']], ['value' => ['a']]);
        $this->assertStringContainsString('class="form-check-input"', $html);

        $html = $this->row(['enum' => ['a', 'b']], ['options' => ['widget' => 'radio']], ['value' => 'a']);
        $this->assertStringContainsString('class="form-check-input"', $html);
    }

    #[Test]
    public function shouldRenderASliderWithTheLimitsOfTheSchemaAndOfTheControl(): void
    {
        $html = $this->row(
            ['type' => 'integer', 'minimum' => 10, 'maximum' => 20, 'multipleOf' => 5],
            ['options' => ['widget' => 'slider']],
            ['widget_class' => 'extra', 'value' => 15],
            ['errors' => ['field' => ['Bad']]],
            true
        );

        $this->assertStringContainsString('class="form-range is-invalid extra"', $html);
        $this->assertStringContainsString('class="slider-group mb-3 is-invalid"', $html);

        $this->assertStringContainsString('min="10"', $html);
        $this->assertStringContainsString('max="20"', $html);
        $this->assertStringContainsString('step="5"', $html);
        $this->assertStringContainsString('value="15"', $html);
        $this->assertStringNotContainsString('aria-required="true"', $html);

        $html = $this->row(
            ['type' => 'integer'],
            ['options' => ['widget' => 'slider', 'min' => 2, 'max' => 8, 'step' => 2]]
        );
        $this->assertStringContainsString('min="2"', $html);
        $this->assertStringContainsString('max="8"', $html);
        $this->assertStringContainsString('step="2"', $html);
        $this->assertStringContainsString('class="form-range"', $html);
        $this->assertStringContainsString('class="slider-group mb-3"', $html);
    }

    #[Test]
    public function shouldRenderTheCheckboxesWithTheirStateAndFailWithoutChoices(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['enum' => ['a', 'b']]],
            [],
            ['has_errors' => true, 'widget_class' => 'extra'],
            [],
            true
        );
        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('extra', $html);

        $html = $this->row(
            ['enum' => ['a', 'b']],
            ['options' => ['widget' => 'checkboxes']],
            [],
            ['errors' => ['field' => ['Bad']]]
        );
        $this->assertStringContainsString('is-invalid', $html);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('No choices found');
        $this->row(['type' => 'array', 'items' => ['type' => 'string']], ['options' => ['widget' => 'checkboxes']]);
    }

    #[Test]
    public function shouldRenderAnInputWithTheTypeOfTheAttributesAndTheFileThatIsMultiple(): void
    {
        $html = $this->row([], [], ['attr' => ['type' => 'tel']], [], true);
        $this->assertStringContainsString('type="tel"', $html);
        $this->assertStringContainsString('required="required"', $html);

        $html = $this->row(['type' => 'number', 'multipleOf' => 0.5], ['options' => ['widget' => 'number']]);
        $this->assertStringContainsString('step="0.5"', $html);

        $html = $this->row([], ['options' => ['widget' => 'file', 'multiple' => true]]);
        $this->assertStringContainsString('name="field[]"', $html);
        $this->assertStringContainsString('multiple="multiple"', $html);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function optionTypeProvider(): array
    {
        return [
            'telephone' => ['telephone', 'tel'],
            'duration' => ['duration', 'text'],
            'masked' => ['masked', 'text'],
            'regex' => ['regex', 'text'],
            'ipv4' => ['ipv4', 'text'],
            'ipv6' => ['ipv6', 'text'],
            'hostname' => ['hostname', 'text'],
            'uuid' => ['uuid', 'text'],
            'datetime' => ['datetime', 'datetime-local'],
            'percent' => ['percent', 'number'],
            'image' => ['image', 'file'],
            'type of input' => ['search', 'search'],
        ];
    }

    #[Test]
    #[DataProvider('optionTypeProvider')]
    public function shouldRenderTheOptionTypeOfTheControlWithATypeOfInput(string $optionType, string $inputType): void
    {
        $html = $this->row([], ['options' => ['type' => $optionType]]);

        $this->assertMatchesRegularExpression('/<input[^>]* type="' . $inputType . '"/', $html);
    }

    #[Test]
    public function shouldRenderATextareaWithItsStateAndThePattern(): void
    {
        $html = $this->row(
            ['pattern' => '^a'],
            ['options' => ['multi' => true]],
            [],
            ['errors' => ['field' => ['Bad']]],
            true
        );

        $this->assertStringContainsString('is-invalid', $html);
        $this->assertStringContainsString('required="required"', $html);
        $this->assertStringContainsString('pattern="^a"', $html);
    }

    #[Test]
    public function shouldDisableTheFieldWhenTheRuleThatEnablesItIsNotActive(): void
    {
        $definition = [
            'schema' => ['type' => 'object', 'properties' => ['kind' => ['type' => 'string'], 'field' => ['type' => 'string']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/kind'],
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/field',
                        'rule' => [
                            'effect' => 'ENABLE',
                            'condition' => ['scope' => '#/properties/kind', 'schema' => ['const' => 'yes']],
                        ],
                    ],
                ],
            ],
            'data' => ['kind' => 'no'],
            'options' => ['csrf_protection' => false],
        ];
        $form = (new FormFactory())->create($definition);

        $html = (new FormTestContainer())->getFormRenderer()->render($form);

        // The row of the field is a fieldset that is disabled.
        $this->assertMatchesRegularExpression('/<fieldset[^>]*\sdisabled[\s>].*name="field"/s', html_entity_decode($html));
    }

    #[Test]
    public function shouldFailToRenderAControlThatIsNotAFieldOfTheForm(): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['field' => ['type' => 'string']]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => []],
        ]);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('not found in form');
        (new FormTestContainer())->getFormRenderer()->renderElement(new Control(['type' => 'Control', 'scope' => '#/properties/nope']), $form);
    }

    /**
     * @param array<string, mixed> $uischema
     * @param array<string, mixed> $options
     */
    private function layout(array $uischema, array $options = []): string
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string'], 'b' => ['type' => 'string']]],
            'uischema' => $uischema,
            'options' => ['csrf_protection' => false],
        ]);

        return html_entity_decode((new FormTestContainer())->getFormRenderer()->renderElement($form->getUiSchema(), $form, $options));
    }

    #[Test]
    public function shouldRenderTheElementsOfAHorizontalLayoutWithTheSizeOfTheColumn(): void
    {
        $html = $this->layout([
            'type' => 'HorizontalLayout',
            'elements' => [
                ['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['col_size' => 4]],
                ['type' => 'Control', 'scope' => '#/properties/b'],
            ],
        ]);

        $this->assertStringContainsString('name="a"', $html);
        $this->assertStringContainsString('name="b"', $html);
    }

    #[Test]
    public function shouldRenderALabelWithAttributesThatAreFlags(): void
    {
        $uischema = ['type' => 'VerticalLayout', 'elements' => [['type' => 'Label', 'text' => 'Hello']]];

        $html = $this->layout($uischema, ['label_attr' => ['class' => 'x', 'hidden' => true, 'data-off' => false, 'title' => 'T']]);
        $this->assertStringContainsString('<label class="x" hidden title="T">Hello</label>', $html);
        $this->assertStringNotContainsString('data-off', $html);

        $html = $this->layout($uischema, ['heading' => true, 'heading_level' => 2]);
        $this->assertStringContainsString('>Hello</h2>', $html);
    }

    /**
     * @return array<string, mixed>
     */
    private static function collection(): array
    {
        return ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]]];
    }

    #[Test]
    public function shouldRenderACollectionWithoutRowsWhenTheDataIsNotAList(): void
    {
        $html = $this->row(self::collection(), [], [], ['data' => ['field' => 'x']]);

        $this->assertStringContainsString('field', $html);
    }

    #[Test]
    public function shouldRenderTheRowsOfAComplexCollectionFromJsonOrFromNothingUseful(): void
    {
        $detail = [
            'type' => 'VerticalLayout',
            'elements' => [
                ['type' => 'Group', 'label' => 'G', 'elements' => [['type' => 'Control', 'scope' => '#/properties/a']]],
            ],
        ];

        $html = $this->row(
            self::collection(),
            ['options' => ['detail' => $detail]],
            [],
            ['data' => ['field' => ['{"a":"from json"}', 5]]]
        );

        $this->assertStringContainsString('from json', $html);
    }

    #[Test]
    #[TestWith([false, false])]
    #[TestWith([true, false])]
    #[TestWith([true, true])]
    public function shouldRejectNumericFieldKeysInCollectionRows(bool $complex, bool $json): void
    {
        $control = $complex ? ['options' => ['detail' => [
            'type' => 'VerticalLayout',
            'elements' => [['type' => 'Group', 'label' => 'G', 'elements' => [
                ['type' => 'Control', 'scope' => '#/properties/a'],
            ]]],
        ]]] : [];
        $row = ['a' => 'valid field', 123 => 'invalid field'];
        if ($json) {
            $row = json_encode($row, JSON_THROW_ON_ERROR);
        }

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage('The value at "field[0].123" of collection row must be of type string key, int given.');

        $this->row(self::collection(), $control, [], ['data' => ['field' => [$row]]]);
    }

    #[Test]
    public function shouldNotRenderACollectionWithoutTheRendererOrOfAnotherTypeOfProperty(): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['field' => ['type' => 'string']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/field']],
            ],
        ]);
        $field = $form->getField('field');
        $this->assertNotNull($field);
        $widget = new \Derafu\Form\Renderer\Widget\CollectionWidgetRenderer();

        try {
            $widget->render($field);
            $this->fail('The renderer is required.');
        } catch (TranslatableInvalidArgumentException $e) {
            $this->assertStringContainsString('"renderer" option', $e->getMessage());
        }

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('requires an ArraySchemaInterface');
        $widget->render($field, ['renderer' => (new FormTestContainer())->getFormRenderer()]);
    }

    private const ASTERISK = '<span class="text-danger">*</span>';

    #[Test]
    public function shouldShowTheAsteriskOfTheRequiredFieldsUnlessItIsHidden(): void
    {
        $this->assertStringContainsString(self::ASTERISK, $this->row([], [], [], [], true));
        $this->assertStringNotContainsString(self::ASTERISK, $this->row([], []));
        $this->assertStringNotContainsString(self::ASTERISK, $this->row([], ['options' => ['hide_required_asterisk' => true]], [], [], true));
        $this->assertStringNotContainsString(self::ASTERISK, $this->row([], [], ['hide_required_asterisk' => true], [], true));
        $this->assertStringNotContainsString(self::ASTERISK, $this->row([], [], [], ['options' => ['hide_required_asterisk' => true]], true));
    }

    #[Test]
    public function shouldLetTheControlDecideBeforeTheOptionsOfTheRenderAndThemBeforeTheForm(): void
    {
        $form = ['options' => ['hide_required_asterisk' => true]];

        // The control before the options of the render...
        $this->assertStringContainsString(
            self::ASTERISK,
            $this->row([], ['options' => ['hide_required_asterisk' => false]], ['hide_required_asterisk' => true], [], true)
        );
        $this->assertStringNotContainsString(
            self::ASTERISK,
            $this->row([], ['options' => ['hide_required_asterisk' => true]], ['hide_required_asterisk' => false], [], true)
        );

        // ...and these before the form.
        $this->assertStringContainsString(
            self::ASTERISK,
            $this->row([], [], ['hide_required_asterisk' => false], $form, true)
        );
        $this->assertStringNotContainsString(
            self::ASTERISK,
            $this->row([], [], [], $form, true)
        );
    }

    #[Test]
    public function shouldNotAcceptAnAsteriskOptionThatIsNotABoolean(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "hide_required_asterisk" must be of type bool, string given.');

        $this->row([], ['options' => ['hide_required_asterisk' => 'no']], [], [], true);
    }

    #[Test]
    public function shouldAskForAValueOnlyToTheBooleanThatMustBeChecked(): void
    {
        // Required only says that the key is in the data: nothing for the user.
        $html = $this->row(['type' => 'boolean'], [], [], [], true);
        $this->assertStringNotContainsString('required', $html);
        $this->assertStringNotContainsString(self::ASTERISK, $html);

        foreach ([['const' => true], ['enum' => [true]]] as $mustBeTrue) {
            $html = $this->row(['type' => 'boolean'] + $mustBeTrue, [], [], [], true);
            $this->assertStringContainsString('required="required"', $html);
            $this->assertStringContainsString(self::ASTERISK, $html);
        }

        $html = $this->row(['type' => 'boolean', 'const' => false], [], [], [], true);
        $this->assertStringNotContainsString('required="required"', $html);
    }

    #[Test]
    public function shouldAskForTheRequiredFieldsInTheBrowserUnlessTheFormSaysNot(): void
    {
        $off = ['options' => ['native_required' => false]];
        $novalidate = ['options' => ['attributes' => ['novalidate' => true]]];
        $controls = [
            'input' => [[], []],
            'textarea' => [[], ['options' => ['multi' => true]]],
            'select' => [['enum' => ['a', 'b']], []],
            'radio' => [['enum' => ['a', 'b']], ['options' => ['widget' => 'radio']]],
        ];

        foreach ($controls as $kind => [$property, $control]) {
            // By default.
            $this->assertStringContainsString('required="required"', $this->row($property, $control, [], [], true), $kind);

            // Not for the one that is not required.
            $this->assertStringNotContainsString('required="required"', $this->row($property, $control), $kind);

            // The form or the render say not to.
            $this->assertStringNotContainsString('required="required"', $this->row($property, $control, [], $off, true), $kind);
            $this->assertStringNotContainsString('required="required"', $this->row($property, $control, ['native_required' => false], [], true), $kind);

            // A form that is not validated in the browser does not ask for it...
            $this->assertStringNotContainsString('required="required"', $this->row($property, $control, [], $novalidate, true), $kind);

            // ...unless the option says it.
            $both = ['options' => ['native_required' => true, 'attributes' => ['novalidate' => true]]];
            $this->assertStringContainsString('required="required"', $this->row($property, $control, [], $both, true), $kind);
            $this->assertStringContainsString('required="required"', $this->row($property, $control, ['native_required' => true], $off, true), $kind);
        }

        // One radio is enough for the group.
        $html = $this->row(['enum' => ['a', 'b']], ['options' => ['widget' => 'radio']], [], [], true);
        $this->assertSame(1, substr_count($html, 'required="required"'));
    }

    #[Test]
    public function shouldAnnounceTheRequiredFieldsWhenTheBrowserDoesNotAskForThem(): void
    {
        $off = ['options' => ['native_required' => false]];

        foreach ([[[], []], [['enum' => ['a', 'b']], []], [[], ['options' => ['multi' => true]]]] as [$property, $control]) {
            $html = $this->row($property, $control, [], $off, true);
            $this->assertStringContainsString('aria-required="true"', $html);
            $this->assertStringNotContainsString('required="required"', $html);
        }
    }

    /**
     * A hidden field is only its input: it has no label, no help and no
     * errors in its row, because nothing of it is seen. Its errors are errors
     * of the form as a whole.
     */
    #[Test]
    public function shouldDrawAHiddenFieldAsItsInputAndItsErrorsWithTheOnesOfTheForm(): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => [
                'token' => ['type' => 'string', 'title' => 'Token', 'description' => 'The token.'],
                'name' => ['type' => 'string'],
            ]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [
                ['type' => 'Control', 'scope' => '#/properties/token', 'options' => ['type' => 'hidden']],
                ['type' => 'Control', 'scope' => '#/properties/name'],
            ]],
            'errors' => ['token' => ['The token expired.']],
            'options' => ['csrf_protection' => false],
        ]);
        $renderer = (new FormTestContainer())->getFormRenderer();
        $token = $form->getField('token');
        $this->assertNotNull($token);

        $this->assertMatchesRegularExpression('/^\s*<input type="hidden"[^>]*name="token"[^>]*>\s*$/', $renderer->renderRow($token));

        $html = $renderer->renderBody($form);
        $this->assertSame(1, substr_count($html, 'The token expired.'));
        $this->assertMatchesRegularExpression('#<ul class="list-unstyled mb-3 text-danger">\s*<li>[^<]*<i [^>]*></i> The token expired.</li>#', $html);
        $this->assertStringNotContainsString('Token', $html);
        $this->assertStringNotContainsString('The token.', $html);
    }

    #[Test]
    public function shouldNotAskInTheBrowserForWhatCanNotBeAnswered(): void
    {
        // Hidden controls, groups of checkboxes and a boolean that is only required.
        $this->assertStringNotContainsString('required="required"', $this->row([], ['options' => ['widget' => 'hidden']], [], [], true));
        $this->assertStringNotContainsString(
            'required="required"',
            $this->row(['type' => 'array', 'items' => ['enum' => ['a', 'b']]], [], [], [], true)
        );
        $this->assertStringNotContainsString('required="required"', $this->row(['type' => 'boolean'], [], [], [], true));
    }

    #[Test]
    public function shouldDisableTheControlsOfAFieldThatStartsHidden(): void
    {
        $definition = fn (string $kind) => [
            'schema' => ['type' => 'object', 'properties' => ['kind' => ['type' => 'string'], 'field' => ['type' => 'string']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/kind'],
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/field',
                        'rule' => [
                            'effect' => 'SHOW',
                            'condition' => ['scope' => '#/properties/kind', 'schema' => ['const' => 'yes']],
                        ],
                    ],
                ],
            ],
            'data' => ['kind' => $kind],
            'options' => ['csrf_protection' => false],
        ];
        $factory = new FormFactory();

        $hidden = html_entity_decode((new FormTestContainer())->getFormRenderer()->render($factory->create($definition('no'))));
        $this->assertMatchesRegularExpression('/<fieldset[^>]*\sdisabled[\s>].*name="field"/s', $hidden);
        $this->assertStringContainsString('d-none', $hidden);

        $shown = html_entity_decode((new FormTestContainer())->getFormRenderer()->render($factory->create($definition('yes'))));
        $this->assertStringContainsString('<fieldset', $shown);
        $this->assertDoesNotMatchRegularExpression('/<fieldset[^>]*\sdisabled[\s>]/', $shown);
    }

    #[Test]
    public function shouldRenderAWidgetAndALabelThatAreAloneAsTheFormSays(): void
    {
        foreach ([[[], true, false], [['native_required' => false, 'hide_required_asterisk' => true], false, true]] as [$options, $native, $hidden]) {
            $form = (new FormFactory())->create([
                'schema' => ['type' => 'object', 'required' => ['field'], 'properties' => ['field' => ['type' => 'string']]],
                'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/field']]],
                'options' => ['csrf_protection' => false] + $options,
            ]);
            $field = $form->getField('field');
            $this->assertNotNull($field);
            $renderer = (new FormTestContainer())->getFormRenderer();

            $this->assertSame($native, str_contains($renderer->renderWidget($field), 'required="required"'));
            $this->assertSame(!$hidden, str_contains($renderer->renderLabel($field), self::ASTERISK));
        }
    }

    #[Test]
    public function shouldApplyTheAttributesToEveryCheckboxOfAGroup(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['enum' => ['a', 'b']]],
            [],
            ['attr' => ['disabled' => true, 'data-x' => 'y']]
        );

        $this->assertSame(2, substr_count($html, 'data-x="y"'));
        $this->assertSame(2, preg_match_all('/<input[^>]*type="checkbox"[^>]*disabled/', $html));
    }

    /**
     * @param list<array<string, mixed>> $controls
     * @param array<string, mixed> $options
     */
    private function columns(array $controls, array $options = []): string
    {
        return $this->layout([
            'type' => 'HorizontalLayout',
            'elements' => $controls,
        ], $options);
    }

    #[Test]
    public function shouldGiveEachColumnTheSizeThatItsElementAsksFor(): void
    {
        $html = $this->columns([
            ['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['col_size' => 4]],
            ['type' => 'Control', 'scope' => '#/properties/b'],
        ]);

        $this->assertStringContainsString('class="col-md-4"', $html);
        $this->assertStringContainsString('class="col-md"', $html);
    }

    #[Test]
    public function shouldLetTheOptionsOfTheColumnsOfTheCallerDecideBeforeTheElements(): void
    {
        $html = $this->columns(
            [
                ['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['col_size' => 4]],
                ['type' => 'Control', 'scope' => '#/properties/b', 'options' => ['col_size' => 4]],
            ],
            ['elements_options' => [['col_size' => 8, 'class' => 'extra'], []]]
        );

        $this->assertStringContainsString('class="col-md-8 extra"', $html);
        $this->assertStringContainsString('class="col-md-4"', $html);
    }

    #[Test]
    public function shouldNotAcceptASizeOfColumnThatIsNotScalar(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "col_size" must be of type bool|float|int|string, array given.');

        $this->columns([['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['col_size' => [4]]]]);
    }

    #[Test]
    public function shouldGiveTheSameSpaceToEveryColumnWithoutSize(): void
    {
        $controls = array_map(
            fn (string $name) => ['type' => 'Control', 'scope' => '#/properties/' . $name],
            ['a', 'b']
        );

        $this->assertSame(2, substr_count($this->columns($controls), 'class="col-md"'));
    }

    #[Test]
    public function shouldUseTheOptionsOfTheLayoutsAndOfTheGroupsThatTheDefinitionHas(): void
    {
        $html = $this->layout([
            'type' => 'VerticalLayout',
            'options' => ['layout_attr' => ['class' => 'my-vertical']],
            'elements' => [
                [
                    'type' => 'HorizontalLayout',
                    'options' => ['layout_attr' => ['class' => 'my-horizontal'], 'elements_options' => [['col_size' => 9]]],
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['col_size' => 3]]],
                ],
                [
                    'type' => 'Group',
                    'label' => 'G',
                    'options' => ['footer' => 'My footer'],
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/b']],
                ],
            ],
        ]);

        $this->assertStringContainsString('my-vertical', $html);
        $this->assertStringContainsString('my-horizontal', $html);
        $this->assertStringContainsString('class="col-md-9"', $html);
        $this->assertStringContainsString('My footer', $html);
    }

    #[Test]
    public function shouldPassTheOptionsOfEachElementOfAHorizontalLayoutToIt(): void
    {
        $html = $this->columns(
            [
                ['type' => 'Control', 'scope' => '#/properties/a'],
                ['type' => 'Control', 'scope' => '#/properties/b'],
            ],
            ['elements_options' => [['attr' => ['data-x' => 'y']]]]
        );

        $this->assertSame(1, substr_count($html, 'data-x="y"'));
    }

    #[Test]
    public function shouldRenderTheFieldsThatWereNotRenderedWhenTheFormEnds(): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string'], 'b' => ['type' => 'string']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/a'],
                    ['type' => 'Control', 'scope' => '#/properties/b'],
                ],
            ],
            'options' => ['csrf_protection' => false],
        ]);
        $renderer = (new FormTestContainer())->getFormRenderer();
        $extension = new \Derafu\Form\Renderer\FormTwigExtension($renderer);

        // Only one of the fields is rendered: the other one comes with the end.
        $field = $form->getField('a');
        $this->assertNotNull($field);
        $renderer->renderRow($field);

        $end = (string) $extension->renderFormEnd($form, ['attr' => ['data-x' => 'y']]);
        $this->assertStringContainsString('name="b"', $end);
        $this->assertStringContainsString('data-x="y"', $end);
        $this->assertStringNotContainsString('name="a"', $end);
        $this->assertStringEndsWith('</form>', trim($end));
    }

    #[Test]
    public function shouldNotRenderTheRestWhenTheEndOfTheFormSaysNot(): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string']]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/a']]],
            'options' => ['csrf_protection' => false],
        ]);

        $end = (string) (new \Derafu\Form\Renderer\FormTwigExtension((new FormTestContainer())->getFormRenderer()))
            ->renderFormEnd($form, ['render_rest' => false]);

        $this->assertStringNotContainsString('name="a"', $end);
        $this->assertStringContainsString('</form>', $end);
    }

    #[Test]
    public function shouldRenderTheFieldsOfAnObjectWithTheNameOfPhpAndAnAsteriskByTheListOfTheirObject(): void
    {
        $form = (new FormFactory())->create([
            'schema' => [
                'type' => 'object',
                'required' => ['contact'],
                'properties' => [
                    'contact' => [
                        'type' => 'object',
                        'required' => ['address'],
                        'properties' => ['address' => ['type' => 'string'], 'city' => ['type' => 'string']],
                    ],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/contact/properties/address'],
                    ['type' => 'Control', 'scope' => '#/properties/contact/properties/city'],
                ],
            ],
            'data' => ['contact' => ['address' => 'Street 1']],
            'options' => ['csrf_protection' => false],
        ]);

        $html = html_entity_decode((new FormTestContainer())->getFormRenderer()->render($form));

        $this->assertMatchesRegularExpression('/<input[^>]*name="contact\[address\]"[^>]*value="Street 1"[^>]*required/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="contact\[city\]"(?![^>]*required)/', $html);
        $this->assertSame(1, substr_count($html, self::ASTERISK));
        $this->assertStringContainsString('for="contact[address]_field"', $html);
    }

    /**
     * The attributes of the input of the field `field`.
     *
     * @return array<string, string> A boolean attribute has its own name as value.
     */
    private function inputAttributes(string $html): array
    {
        $this->assertSame(1, preg_match('/<input\b[^>]*\bname="field(?:\[\])?"[^>]*>/', $html, $tag), 'The input of the field must be drawn.');

        preg_match_all('/\s([a-z-]+)(?:="([^"]*)")?/', $tag[0] ?? '', $found, PREG_SET_ORDER);
        $attributes = [];
        foreach ($found as $attribute) {
            $attributes[$attribute[1]] = $attribute[2] ?? $attribute[1];
        }

        return $attributes;
    }

    /**
     * The label of a field points to its control (the `for` of a label is the
     * id of the control that it labels): to the id that the options give to
     * the control, when they give one.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideFieldsOfOneControl(): array
    {
        return [
            'a text' => [[], []],
            'a number' => [['type' => 'integer'], []],
            'a textarea' => [[], ['options' => ['type' => 'textarea']]],
            'a select' => [['enum' => ['a', 'b']], []],
            'a checkbox' => [['type' => 'boolean'], []],
            'chips' => [['type' => 'array', 'items' => ['type' => 'string']], ['options' => ['type' => 'chips']]],
            'a slider' => [['type' => 'integer'], ['options' => ['type' => 'slider']]],
            'a range' => [['type' => 'integer'], ['options' => ['type' => 'range']]],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideFieldsOfOneControl')]
    public function shouldPointTheLabelToTheIdOfTheControl(array $property, array $control): void
    {
        foreach ([[], ['attr' => ['id' => 'mine']]] as $options) {
            $html = $this->row($property, $control, $options);
            $id = $options === [] ? 'field_field' : 'mine';

            $this->assertSame(1, preg_match('/<label\b[^>]*\bfor="([^"]*)"/', $html, $label));
            $this->assertSame($id, $label[1] ?? null);
            $this->assertSame(1, preg_match_all('/<(?:input|select|textarea)\b[^>]*\bid="' . $id . '"/', $html));
        }
    }

    /**
     * A field of several controls is a group of them: its label is the legend
     * of the fieldset of the group (a label of HTML points to one control),
     * and every label that it has points to a control that exists.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideFieldsOfSeveralControls(): array
    {
        return [
            'radios' => [['enum' => ['a', 'b']], ['options' => ['widget' => 'radio']]],
            'checkboxes' => [['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['a', 'b']]], []],
            'a collection of objects' => [['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['x' => ['type' => 'string']]]], []],
            'a collection of integers' => [['type' => 'array', 'items' => ['type' => 'integer']], ['options' => ['widget' => 'collection']]],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideFieldsOfSeveralControls')]
    public function shouldDrawTheLabelOfAFieldOfSeveralControlsAsTheLegendOfItsGroup(array $property, array $control): void
    {
        $html = $this->row($property + ['title' => 'Things'], $control, [], [], true);
        $document = \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>' . $html, LIBXML_NOERROR);

        $legend = $document->querySelector('fieldset > legend');
        $this->assertNotNull($legend);
        $this->assertSame('Things*', preg_replace('/\s+/', '', $legend->textContent ?? ''));

        foreach ($document->querySelectorAll('label') as $label) {
            $target = $document->getElementById($label->getAttribute('for') ?? '');
            $this->assertNotNull($target, 'The label "' . trim($label->textContent ?? '') . '" points to no control.');
            $this->assertContains($target->localName, ['input', 'select', 'textarea']);
        }
    }

    #[Test]
    public function shouldDrawAnInputWithTheNameTheIdAndTheClassOfAText(): void
    {
        $attributes = $this->inputAttributes($this->row([], []));

        $this->assertSame('text', $attributes['type']);
        $this->assertSame('field', $attributes['name']);
        $this->assertSame('field_field', $attributes['id']);
        $this->assertSame('form-control', $attributes['class']);
    }

    #[Test]
    public function shouldMarkTheInputOfAFieldWithErrorsAndOnlyThatOne(): void
    {
        $withErrors = $this->inputAttributes($this->row([], [], [], ['errors' => ['field' => ['Bad']]]));
        $this->assertSame('form-control is-invalid', $withErrors['class']);

        $valid = $this->inputAttributes($this->row([], []));
        $this->assertSame('form-control', $valid['class']);
    }

    #[Test]
    public function shouldPutTheExtraClassAfterTheOthersSeparatedBySpaces(): void
    {
        $attributes = $this->inputAttributes(
            $this->row([], [], ['widget_class' => 'extra'], ['errors' => ['field' => ['Bad']]])
        );

        $this->assertSame('form-control is-invalid extra', $attributes['class']);
    }

    #[Test]
    public function shouldGiveEachTypeOfInputItsClass(): void
    {
        $range = $this->inputAttributes($this->row([], [], ['attr' => ['type' => 'range']], ['errors' => ['field' => ['Bad']]]));
        $this->assertSame('form-control form-range is-invalid', $range['class']);

        $checkbox = $this->inputAttributes($this->row([], [], ['attr' => ['type' => 'checkbox']], ['errors' => ['field' => ['Bad']]]));
        $this->assertSame('form-check-input is-invalid', $checkbox['class']);

        $number = $this->inputAttributes($this->row([], [], ['attr' => ['type' => 'number']]));
        $this->assertSame('form-control', $number['class']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideTypesThatAreANumber(): array
    {
        return ['percent' => ['percent'], 'float' => ['float'], 'money' => ['money']];
    }

    #[Test]
    #[DataProvider('provideTypesThatAreANumber')]
    public function shouldDrawAnInputOfANumberForAPercentAFloatAndMoney(string $type): void
    {
        $attributes = $this->inputAttributes($this->row([], [], ['type' => $type]));

        $this->assertSame('number', $attributes['type']);
    }

    #[Test]
    public function shouldShowTheValueThatIsGivenBeforeTheDataOfTheField(): void
    {
        $attributes = $this->inputAttributes(
            $this->row(['default' => 'from the data'], [], ['value' => 'from the option'])
        );
        $this->assertSame('from the option', $attributes['value']);

        $attributes = $this->inputAttributes($this->row(['default' => 'from the data'], []));
        $this->assertSame('from the data', $attributes['value']);
    }

    #[Test]
    public function shouldLimitTheLengthAndThePatternOfAText(): void
    {
        $attributes = $this->inputAttributes($this->row(['minLength' => 2, 'maxLength' => 8, 'pattern' => '^[a-z]+$'], []));
        $this->assertSame('2', $attributes['minlength']);
        $this->assertSame('8', $attributes['maxlength']);
        $this->assertSame('^[a-z]+$', $attributes['pattern']);

        $attributes = $this->inputAttributes($this->row([], []));
        $this->assertArrayNotHasKey('minlength', $attributes);
        $this->assertArrayNotHasKey('maxlength', $attributes);
        $this->assertArrayNotHasKey('pattern', $attributes);
    }

    /**
     * The limits of the schema as the browser of a number has to see them: the
     * browser accepts the values that the schema accepts. HTML counts the steps
     * from the min (1 when there is no step), and JSON Schema counts the
     * multiples from 0 and accepts any number when there is no multipleOf.
     *
     * @return array<string, array{array<string, mixed>, ?string, ?string, string}>
     */
    public static function provideLimitsOfANumber(): array
    {
        return [
            'a number, that accepts any number' => [['type' => 'number', 'minimum' => 0], '0', null, 'any'],
            'a number without limits' => [['type' => 'number'], null, null, 'any'],
            'an integer' => [['type' => 'integer', 'minimum' => 3, 'maximum' => 9], '3', '9', '1'],
            'the exclusive limits of an integer' => [['type' => 'integer', 'exclusiveMinimum' => 0, 'exclusiveMaximum' => 10], '1', '9', '1'],
            'the exclusive limits of a number, that HTML can not say' => [['type' => 'number', 'exclusiveMinimum' => 0, 'exclusiveMaximum' => 10], '0', '10', 'any'],
            'the multiples inside the limits' => [['type' => 'number', 'minimum' => 10, 'maximum' => 20, 'multipleOf' => 3], '12', '18', '3'],
            'the multiples of a decimal' => [['type' => 'number', 'minimum' => 0.25, 'maximum' => 0.95, 'multipleOf' => 0.1], '0.3', '0.9', '0.1'],
            'the multiples inside exclusive limits' => [['type' => 'number', 'exclusiveMinimum' => 0, 'exclusiveMaximum' => 2, 'multipleOf' => 0.5], '0.5', '1.5', '0.5'],
            'negative limits' => [['type' => 'integer', 'minimum' => -7, 'maximum' => -1, 'multipleOf' => 3], '-6', '-3', '3'],
            'limits that are multiples' => [['type' => 'integer', 'minimum' => -6, 'maximum' => 6, 'multipleOf' => 3], '-6', '6', '3'],
            'the stricter of each pair of limits' => [['type' => 'integer', 'minimum' => 2, 'exclusiveMinimum' => 4, 'maximum' => 9, 'exclusiveMaximum' => 20], '5', '9', '1'],
            'the stricter of a pair, the inclusive one' => [['type' => 'number', 'minimum' => 5, 'exclusiveMinimum' => 1], '5', null, 'any'],
            'a decimal minimum of a number without multiples' => [['type' => 'number', 'minimum' => 0.5], '0.5', null, 'any'],
            'the multiples of a decimal of three decimals' => [['type' => 'number', 'minimum' => 0, 'maximum' => 1, 'multipleOf' => 0.125], '0', '1', '0.125'],
            'a large limit with decimals' => [['type' => 'number', 'minimum' => 0, 'maximum' => 10000000.5], '0', '10000000.5', 'any'],
            'decimals that are not exact in binary' => [['type' => 'number', 'minimum' => 0.29, 'maximum' => 1.1, 'multipleOf' => 0.01], '0.29', '1.1', '0.01'],
            'negative decimal limits' => [['type' => 'number', 'minimum' => -0.5, 'maximum' => 0.5, 'multipleOf' => 0.25], '-0.5', '0.5', '0.25'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     */
    #[Test]
    #[DataProvider('provideLimitsOfANumber')]
    public function shouldLimitANumberToTheValuesOfTheSchema(array $property, ?string $min, ?string $max, string $step): void
    {
        $attributes = $this->inputAttributes($this->row($property, []));

        $this->assertSame('number', $attributes['type']);
        $this->assertSame(
            ['min' => $min, 'max' => $max, 'step' => $step],
            ['min' => $attributes['min'] ?? null, 'max' => $attributes['max'] ?? null, 'step' => $attributes['step'] ?? null]
        );
    }

    #[Test]
    public function shouldMakeAFileMultipleOnlyWhenTheControlSaysSo(): void
    {
        $multiple = $this->inputAttributes($this->row([], ['options' => ['widget' => 'file', 'multiple' => true]]));
        $this->assertSame('field[]', $multiple['name']);
        $this->assertSame('multiple', $multiple['multiple']);

        $single = $this->inputAttributes($this->row([], ['options' => ['widget' => 'file']]));
        $this->assertSame('field', $single['name']);
        $this->assertArrayNotHasKey('multiple', $single);

        $text = $this->inputAttributes($this->row([], ['options' => ['multiple' => true]]));
        $this->assertSame('field', $text['name']);
        $this->assertArrayNotHasKey('multiple', $text);
    }

    #[Test]
    public function shouldMakeAnInputReadonlyWhenTheSchemaOrTheControlSaysSo(): void
    {
        $schema = $this->inputAttributes($this->row(['readOnly' => true], []));
        $this->assertSame('readonly', $schema['readonly']);

        $control = $this->inputAttributes($this->row([], ['options' => ['readonly' => true]]));
        $this->assertSame('readonly', $control['readonly']);

        $neither = $this->inputAttributes($this->row([], []));
        $this->assertArrayNotHasKey('readonly', $neither);
    }

    /**
     * The limits of the schema as the browser of a slider has to see them: each
     * value that the slider can take is valid for the schema, the max is a step
     * of the slider, and the value without data is the middle moved to the
     * nearest step (the greater one on a tie), as the HTML standard moves it.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>, string, string, string, string}>
     */
    public static function provideLimitsOfASlider(): array
    {
        return [
            'the limits that are the default ones' => [[], [], '0', '100', '1', '50'],
            'the limits of the schema' => [['type' => 'integer', 'minimum' => 10, 'maximum' => 20], [], '10', '20', '1', '15'],
            'a maximum that is not a step' => [['type' => 'number', 'maximum' => 2.5], [], '0', '2', '1', '1'],
            'a middle that is a tie' => [['type' => 'number', 'maximum' => 3], [], '0', '3', '1', '2'],
            'the step of the control' => [['type' => 'integer', 'minimum' => 10, 'maximum' => 20], ['step' => 3], '10', '19', '3', '16'],
            'the multiples of the schema' => [['type' => 'number', 'minimum' => 10, 'maximum' => 20, 'multipleOf' => 3], [], '12', '18', '3', '15'],
            'the multiples of a decimal' => [['type' => 'number', 'minimum' => 0, 'maximum' => 1, 'multipleOf' => 0.1], [], '0', '1', '0.1', '0.5'],
            'the limits of a number with multiples' => [['type' => 'number', 'minimum' => 0.5, 'maximum' => 9.5, 'multipleOf' => 0.5], [], '0.5', '9.5', '0.5', '5'],
            'an exclusive limit of an integer' => [['type' => 'integer', 'exclusiveMinimum' => 0, 'maximum' => 10], [], '1', '10', '1', '6'],
            'the exclusive limits of a number' => [['type' => 'number', 'exclusiveMinimum' => 0, 'exclusiveMaximum' => 10], [], '1', '9', '1', '5'],
            'the limits of the control over the schema' => [['type' => 'number', 'minimum' => 0, 'maximum' => 100], ['min' => 10, 'max' => 20], '10', '20', '1', '15'],
            'the limits of the control that are zero' => [['type' => 'number', 'minimum' => 5, 'maximum' => 50], ['min' => -10, 'max' => 0], '-10', '0', '1', '-5'],
            'a step of the control over the multiples' => [['type' => 'integer', 'minimum' => 3, 'multipleOf' => 5], ['step' => 10], '5', '95', '10', '55'],
            'limits that leave no value' => [['type' => 'integer', 'minimum' => 10, 'maximum' => 11, 'multipleOf' => 3], [], '12', '9', '3', '12'],
            'a decimal minimum of a number without multiples' => [['type' => 'number', 'minimum' => 0.5, 'maximum' => 2], [], '0.5', '1.5', '1', '1.5'],
            'a decimal minimum of an integer' => [['type' => 'integer', 'minimum' => 0.5, 'maximum' => 3], [], '1', '3', '1', '2'],
            'a negative exclusive minimum' => [['type' => 'number', 'exclusiveMinimum' => -5, 'maximum' => 5], [], '-4', '5', '1', '1'],
            'a minimum over the exclusive minimum' => [['type' => 'number', 'minimum' => 5, 'exclusiveMinimum' => 1, 'maximum' => 9], [], '5', '9', '1', '7'],
            'an exclusive maximum with the step of the control' => [['type' => 'integer', 'minimum' => 0, 'exclusiveMaximum' => 10], ['step' => 3], '0', '9', '3', '6'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideLimitsOfASlider')]
    public function shouldLimitASliderToTheValuesOfTheSchema(
        array $property,
        array $control,
        string $min,
        string $max,
        string $step,
        string $value
    ): void {
        $attributes = $this->inputAttributes(
            $this->row($property, ['options' => ['widget' => 'slider'] + $control])
        );

        $this->assertSame(
            ['min' => $min, 'max' => $max, 'step' => $step, 'value' => $value],
            ['min' => $attributes['min'], 'max' => $attributes['max'], 'step' => $attributes['step'], 'value' => $attributes['value']]
        );
    }

    /**
     * A range is the same control of HTML as a slider (the slider is how the
     * browser draws a range): it has the same limits, step and value.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideLimitsOfASlider')]
    public function shouldLimitARangeAsASlider(
        array $property,
        array $control,
        string $min,
        string $max,
        string $step,
        string $value
    ): void {
        $attributes = $this->inputAttributes(
            $this->row($property, ['options' => ['type' => 'range'] + $control])
        );

        $this->assertSame('range', $attributes['type']);
        $this->assertSame(
            ['min' => $min, 'max' => $max, 'step' => $step, 'value' => $value],
            ['min' => $attributes['min'] ?? null, 'max' => $attributes['max'] ?? null, 'step' => $attributes['step'] ?? null, 'value' => $attributes['value'] ?? null]
        );
    }

    #[Test]
    public function shouldDrawAnArrayWithoutItemsAsATextWithItsJson(): void
    {
        $html = $this->row(['type' => 'array'], [], [], ['data' => ['field' => ['x', ['a' => 1]]]]);

        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="field"[^>]*value="\["x",\{"a":1\}\]"~', $html);
        $this->assertStringNotContainsString('data-collection', $html);
    }

    #[Test]
    public function shouldPutTheRangeInTheValueOfTheDataOfTheField(): void
    {
        $attributes = $this->inputAttributes(
            $this->row(['type' => 'integer'], ['options' => ['type' => 'range']], [], ['data' => ['field' => 0]])
        );

        $this->assertSame('0', $attributes['value']);
    }

    /**
     * The value of a range is the one that the browser will have, so that what
     * the slider and its label show is what the form sends: the browser moves
     * a number inside the limits and to the nearest step (the greater one on a
     * tie), and it takes the middle for a value that is not a number.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>, mixed, string}>
     */
    public static function provideValuesOfARange(): array
    {
        return [
            'a value that is a step' => [['type' => 'integer', 'minimum' => 10, 'maximum' => 20], [], 15, '15'],
            'a decimal of a number without multipleOf' => [['type' => 'number'], [], 2.5, '3'],
            'a value between the steps of the control' => [['type' => 'integer', 'minimum' => 3, 'multipleOf' => 5], ['step' => 10], 20, '25'],
            'a value under the min' => [['type' => 'integer'], [], -5, '0'],
            'a value over the max' => [['type' => 'integer'], [], 150, '100'],
            'a value over a max that is not a step' => [['type' => 'number', 'maximum' => 2.5], [], 2.4, '2'],
            'a text that is not a number' => [['type' => 'string'], [], 'abc', '50'],
            'a text that is a number' => [['type' => 'string'], [], '15', '15'],
            'a value that is not a scalar' => [['type' => 'integer'], [], [1], '50'],
            'a decimal that is nearer the lower step' => [['type' => 'number'], ['step' => 2], 0.6, '0'],
            'a decimal of a decimal step' => [['type' => 'number', 'maximum' => 1, 'multipleOf' => 0.1], [], 0.33, '0.3'],
            'limits that leave no value' => [['type' => 'integer', 'minimum' => 10, 'maximum' => 11, 'multipleOf' => 3], [], 10, '12'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideValuesOfARange')]
    public function shouldGiveTheSliderTheValueThatTheBrowserWillHave(
        array $property,
        array $control,
        mixed $value,
        string $expected
    ): void {
        $html = $this->row($property, ['options' => ['widget' => 'slider'] + $control], ['value' => $value]);

        $this->assertSame($expected, $this->inputAttributes($html)['value']);
        $this->assertMatchesRegularExpression('~<span data-range-value-for="field_field">' . preg_quote($expected, '~') . '</span>~', $html);
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideValuesOfARange')]
    public function shouldGiveTheRangeTheValueThatTheBrowserWillHave(
        array $property,
        array $control,
        mixed $value,
        string $expected
    ): void {
        $html = $this->row($property, ['options' => ['type' => 'range'] + $control], ['value' => $value]);

        $this->assertSame($expected, $this->inputAttributes($html)['value']);
    }

    #[Test]
    public function shouldDrawASliderForAFieldThatIsNotANumber(): void
    {
        $attributes = $this->inputAttributes($this->row([], ['options' => ['widget' => 'slider']]));

        $this->assertSame('0', $attributes['min']);
        $this->assertSame('100', $attributes['max']);
        $this->assertSame('1', $attributes['step']);
    }

    #[Test]
    public function shouldAddTheAttributesOfTheOptionsToASlider(): void
    {
        $attributes = $this->inputAttributes(
            $this->row(['type' => 'integer'], ['options' => ['widget' => 'slider']], ['attr' => ['data-x' => 'y']])
        );

        $this->assertSame('y', $attributes['data-x']);
    }

    #[Test]
    public function shouldShowTheValueOfASliderForItsScriptWithItsUnitAndItsLabel(): void
    {
        $html = $this->row(
            ['type' => 'integer'],
            ['options' => ['widget' => 'slider']],
            ['value' => 30, 'unit' => 'km', 'label' => 'Distance']
        );

        // The value says which slider it shows, so that range-input.js keeps it up to date.
        $this->assertMatchesRegularExpression('~<div class="slider-value[^"]*">\s*<span data-range-value-for="field_field">30</span>\s*km\s*</div>~', $html);
        $this->assertMatchesRegularExpression('~<input[^>]* id="field_field"[^>]*>~', $html);
        $this->assertMatchesRegularExpression('~<label class="form-label[^"]*" for="field_field">\s*Distance\s*</label>~', $html);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideDataOfASlider(): array
    {
        return [
            'a value between the limits' => [30, '30'],
            'the lowest limit, that is zero' => [0, '0'],
        ];
    }

    #[Test]
    #[DataProvider('provideDataOfASlider')]
    public function shouldPutTheSliderInTheValueOfTheDataOfTheField(int $data, string $expected): void
    {
        $attributes = $this->inputAttributes(
            $this->row(['type' => 'integer'], ['options' => ['widget' => 'slider']], [], ['data' => ['field' => $data]])
        );

        $this->assertSame($expected, $attributes['value']);
    }

    #[Test]
    public function shouldPutTheSliderInTheValueOfTheOptionsOverTheDataOfTheField(): void
    {
        $attributes = $this->inputAttributes(
            $this->row(['type' => 'integer'], ['options' => ['widget' => 'slider']], ['value' => 70], ['data' => ['field' => 30]])
        );

        $this->assertSame('70', $attributes['value']);
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideWidgetsWithAnErrorMessage(): array
    {
        return [
            'checkboxes' => [['type' => 'array', 'items' => ['enum' => ['a', 'b']]], []],
            'radio' => [['enum' => ['a', 'b']], ['widget' => 'radio']],
            'slider' => [['type' => 'integer'], ['widget' => 'slider']],
        ];
    }

    /**
     * The message is not next to an input with `is-invalid`, so it is shown
     * with `d-block`, as the errors of the row: without it Bootstrap hides it.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $options
     */
    #[Test]
    #[DataProvider('provideWidgetsWithAnErrorMessage')]
    public function shouldShowTheErrorMessageOfAWidgetWithErrors(array $property, array $options): void
    {
        $control = ['options' => $options + ['error_message' => 'Pick another one']];

        $html = $this->row($property, $control, [], ['errors' => ['field' => ['Bad']]]);
        $this->assertMatchesRegularExpression('~<div class="invalid-feedback d-block">\s*Pick another one\s*</div>~', $html);

        $valid = $this->row($property, $control);
        $this->assertStringNotContainsString('Pick another one', $valid);
    }

    #[Test]
    public function shouldShowTheValueOfASliderUnlessTheOptionHidesIt(): void
    {
        $shown = $this->row(['type' => 'integer'], ['options' => ['widget' => 'slider']], ['value' => 30]);
        $this->assertStringContainsString('data-range-value-for="field_field"', $shown);

        $hidden = $this->row(['type' => 'integer'], ['options' => ['widget' => 'slider']], ['value' => 30, 'show_value' => false]);
        $this->assertStringNotContainsString('data-range-value-for', $hidden);
    }

    /**
     * The attributes of the textarea of the field `field`, and its content.
     *
     * @return array{array<string, string>, string}
     */
    private function textarea(string $html): array
    {
        $this->assertSame(1, preg_match('~<textarea\b([^>]*)>(.*?)</textarea>~s', $html, $found), 'The textarea of the field must be drawn.');

        preg_match_all('/\s([a-z-]+)(?:="([^"]*)")?/', ' ' . ($found[1] ?? ''), $attributes, PREG_SET_ORDER);
        $result = [];
        foreach ($attributes as $attribute) {
            $result[$attribute[1]] = $attribute[2] ?? $attribute[1];
        }

        return [$result, html_entity_decode($found[2] ?? '')];
    }

    #[Test]
    public function shouldDrawATextareaWithTheNameTheIdAndTheClassOfTheState(): void
    {
        [$attributes] = $this->textarea($this->row([], ['options' => ['widget' => 'textarea']]));
        $this->assertSame('field', $attributes['name']);
        $this->assertSame('field_field', $attributes['id']);
        $this->assertSame('form-control', $attributes['class']);

        [$attributes] = $this->textarea(
            $this->row([], ['options' => ['widget' => 'textarea']], ['widget_class' => 'extra'], ['errors' => ['field' => ['Bad']]])
        );
        $this->assertSame('form-control is-invalid extra', $attributes['class']);
    }

    #[Test]
    public function shouldDrawATextareaWithTheRowsAndTheColumnsThatAreGivenOrTheDefaultOnes(): void
    {
        [$attributes] = $this->textarea($this->row([], ['options' => ['widget' => 'textarea']]));
        $this->assertSame('5', $attributes['rows']);
        $this->assertSame('40', $attributes['cols']);

        [$attributes] = $this->textarea($this->row([], ['options' => ['widget' => 'textarea', 'rows' => 8, 'cols' => 60]], ['rows' => 8, 'cols' => 60]));
        $this->assertSame('8', $attributes['rows']);
        $this->assertSame('60', $attributes['cols']);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideRowsOfAFloatingTextarea(): array
    {
        return [
            'no rows' => [0, 'height: calc(1 * 1.25rem + 2.25rem + 2px)'],
            'one row' => [1, 'height: calc(1 * 1.25rem + 2.25rem + 2px)'],
            'two rows' => [2, 'height: calc(2 * 1.25rem + 2.25rem + 2px)'],
        ];
    }

    #[Test]
    #[DataProvider('provideRowsOfAFloatingTextarea')]
    public function shouldGiveAFloatingTextareaAtLeastTheHeightOfOneRow(int $rows, string $style): void
    {
        [$attributes] = $this->textarea(
            $this->row([], ['options' => ['widget' => 'textarea']], ['rows' => $rows, 'floating_labels' => true])
        );

        $this->assertSame($style, $attributes['style']);
    }

    #[Test]
    public function shouldShowInTheTextareaTheValueThatIsGivenBeforeTheDataOfTheField(): void
    {
        [, $content] = $this->textarea(
            $this->row(['default' => 'from the data'], ['options' => ['widget' => 'textarea']], ['value' => 'from the option'])
        );
        $this->assertSame('from the option', $content);

        [, $content] = $this->textarea($this->row(['default' => 'from the data'], ['options' => ['widget' => 'textarea']]));
        $this->assertSame('from the data', $content);
    }

    #[Test]
    public function shouldLimitTheLengthOfATextarea(): void
    {
        [$attributes] = $this->textarea($this->row(['minLength' => 3, 'maxLength' => 300], ['options' => ['widget' => 'textarea']]));
        $this->assertSame('3', $attributes['minlength']);
        $this->assertSame('300', $attributes['maxlength']);

        [$attributes] = $this->textarea($this->row([], ['options' => ['widget' => 'textarea']]));
        $this->assertArrayNotHasKey('minlength', $attributes);
        $this->assertArrayNotHasKey('maxlength', $attributes);
    }

    /**
     * The values of the field `field` that are checked in a group of checkboxes.
     *
     * @return list<string>
     */
    private function checkedChoices(string $html): array
    {
        preg_match_all('~<input\b[^>]*>~', $html, $inputs);
        $checked = [];
        foreach ($inputs[0] as $input) {
            if (str_contains($input, ' checked')) {
                preg_match('~\bvalue="([^"]*)"~', $input, $value);
                $checked[] = $value[1] ?? '';
            }
        }

        return $checked;
    }

    #[Test]
    public function shouldDrawTheCheckboxesWithTheClassOfTheState(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['enum' => ['a', 'b']]],
            [],
            ['widget_class' => 'extra'],
            ['errors' => ['field' => ['Bad']]]
        );

        $this->assertSame(2, substr_count($html, 'class="form-check-input is-invalid extra"'));
    }

    /**
     * @return array<string, array{mixed, list<string>}>
     */
    public static function provideValuesOfCheckboxes(): array
    {
        return [
            'a list of values' => [['a', 'b'], ['a', 'b']],
            'one value of the list' => [['b'], ['b']],
            'a single value' => ['b', ['b']],
            'an empty text' => ['', []],
            'null' => [null, []],
            'an empty list' => [[], []],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('provideValuesOfCheckboxes')]
    public function shouldCheckTheChoicesThatTheValueHas(mixed $value, array $expected): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['enum' => ['a', 'b', 'c']]],
            [],
            ['value' => $value]
        );

        $this->assertSame($expected, $this->checkedChoices($html));
    }

    #[Test]
    public function shouldCheckNoChoiceWhenTheValueIsEmptyAndOneOfTheChoicesIsZero(): void
    {
        foreach ([null, ''] as $value) {
            $html = $this->row(
                ['type' => 'array', 'items' => ['type' => 'integer', 'enum' => [0, 1]]],
                [],
                ['value' => $value]
            );

            $this->assertSame([], $this->checkedChoices($html));
        }
    }

    #[Test]
    public function shouldDrawEachRadioWithItsTypeAndTheAttributesOfTheOptions(): void
    {
        $html = $this->row(
            ['enum' => ['a', 'b']],
            ['options' => ['widget' => 'radio']],
            ['attr' => ['data-x' => 'y']]
        );

        preg_match_all('~<input\b[^>]*>~', $html, $inputs);
        $this->assertCount(2, $inputs[0]);
        foreach ($inputs[0] as $input) {
            $this->assertStringContainsString('type="radio"', $input);
            $this->assertStringContainsString('data-x="y"', $input);
            $this->assertStringContainsString('name="field"', $input);
        }
    }

    #[Test]
    public function shouldDrawASelectWithItsIdAndTheAttributesOfTheOptions(): void
    {
        $html = $this->row(['enum' => ['a', 'b']], [], ['attr' => ['data-x' => 'y']]);

        $this->assertMatchesRegularExpression('~<select\b[^>]*\bid="field_field"[^>]*>~', $html);
        $this->assertMatchesRegularExpression('~<select\b[^>]*\bdata-x="y"[^>]*>~', $html);
    }

    #[Test]
    public function shouldSelectTheValueThatIsGivenBeforeTheDataOfTheField(): void
    {
        $html = $this->row(['enum' => ['a', 'b'], 'default' => 'b'], [], ['value' => 'a']);
        $this->assertMatchesRegularExpression('~<option value="a" selected="selected">~', $html);
        $this->assertDoesNotMatchRegularExpression('~<option value="b" selected~', $html);

        $html = $this->row(['enum' => ['a', 'b'], 'default' => 'b'], []);
        $this->assertMatchesRegularExpression('~<option value="b" selected="selected">~', $html);
    }

    #[Test]
    public function shouldWriteTheCascadeOfASelectWithTheSlashesAndTheLettersAsTheyAre(): void
    {
        $html = $this->row(
            ['enum' => ['a', 'b']],
            ['options' => ['cascade' => ['url' => '/api/ciudades', 'title' => 'Año']]]
        );

        $this->assertSame(1, preg_match('~\bdata-cascade="(\{.*?\})"~', $html, $cascade));
        $this->assertSame('{"url":"/api/ciudades","title":"Año"}', $cascade[1] ?? '');
    }
}
