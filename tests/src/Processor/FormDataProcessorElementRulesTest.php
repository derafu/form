<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Tests\Processor;

use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Factory\FormUiSchemaFactory;
use Derafu\Form\Factory\PropertySchemaFactory;
use Derafu\Form\Factory\UiSchemaElementFactory;
use Derafu\Form\Form;
use Derafu\Form\FormDefinition;
use Derafu\Form\FormField;
use Derafu\Form\Options\FormOptions;
use Derafu\Form\Processor\FormDataProcessor;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Form\Processor\ProcessResult;
use Derafu\Form\Processor\UiSchemaRuleEvaluator;
use Derafu\Form\Rules\FormRules;
use Derafu\Form\Schema\ArraySchema;
use Derafu\Form\Schema\BooleanSchema;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\IntegerSchema;
use Derafu\Form\Schema\NumberSchema;
use Derafu\Form\Schema\ObjectSchema;
use Derafu\Form\Schema\ObjectSchemaTrait;
use Derafu\Form\Schema\Pattern;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Categorization;
use Derafu\Form\UiSchema\Category;
use Derafu\Form\UiSchema\ConditionSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\Group;
use Derafu\Form\UiSchema\HorizontalLayout;
use Derafu\Form\UiSchema\UiSchemaCompositeCondition;
use Derafu\Form\UiSchema\UiSchemaCompositeConditionType;
use Derafu\Form\UiSchema\UiSchemaCondition;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\UiSchemaRule;
use Derafu\Form\UiSchema\UiSchemaRuleEffect;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A rule of the UI schema can be on any element, and the rule of an element
 * that has elements (a layout, a group, a categorization, a category) applies
 * to every control inside it: a field is processed only if the rule of its
 * control and the rules of all the elements that contain it are active.
 */
#[CoversClass(FormDataProcessor::class)]
#[CoversClass(PropertySchemaFactory::class)]
#[CoversClass(FormRulesResolver::class)]
#[CoversClass(FormRules::class)]
#[CoversClass(ProcessResult::class)]
#[CoversClass(AbstractPropertySchema::class)]
#[CoversClass(AbstractUiSchemaElement::class)]
#[CoversClass(Form::class)]
#[CoversClass(FormField::class)]
#[CoversClass(FormOptions::class)]
#[CoversClass(FormSchema::class)]
#[CoversClass(FormUiSchemaFactory::class)]
#[CoversClass(UiSchemaElementFactory::class)]
#[CoversTrait(ObjectSchemaTrait::class)]
#[CoversClass(StringSchema::class)]
#[CoversClass(ArraySchema::class)]
#[CoversClass(BooleanSchema::class)]
#[CoversClass(IntegerSchema::class)]
#[CoversClass(ObjectSchema::class)]
#[CoversClass(NumberSchema::class)]
#[CoversClass(UiSchemaRuleEvaluator::class)]
#[CoversClass(UiSchemaRule::class)]
#[CoversClass(UiSchemaRuleEffect::class)]
#[CoversClass(UiSchemaCondition::class)]
#[CoversClass(UiSchemaCompositeCondition::class)]
#[CoversClass(UiSchemaCompositeConditionType::class)]
#[CoversClass(ConditionSchema::class)]
#[CoversClass(Control::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(HorizontalLayout::class)]
#[CoversClass(Group::class)]
#[CoversClass(Categorization::class)]
#[CoversClass(Category::class)]
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(Pattern::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
final class FormDataProcessorElementRulesTest extends TestCase
{
    private FormDataProcessor $processor;

    protected function setUp(): void
    {
        $dataProcessorRegistry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($dataProcessorRegistry);
        $this->processor = new FormDataProcessor(
            new FormRulesResolver(),
            new Processor(new RuleResolver($dataProcessorRegistry), new RuleParser())
        );
    }

    /**
     * A rule that is active when `trigger` is `yes`.
     *
     * @return array<string, mixed>
     */
    private static function rule(string $effect = 'SHOW'): array
    {
        return [
            'effect' => $effect,
            'condition' => ['scope' => '#/properties/trigger', 'schema' => ['const' => 'yes']],
        ];
    }

    /**
     * The element that contains the control of `inner`, with the rule.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideContainers(): array
    {
        $inner = ['type' => 'Control', 'scope' => '#/properties/inner'];

        return [
            'a vertical layout' => [['type' => 'VerticalLayout', 'rule' => self::rule(), 'elements' => [$inner]]],
            'a horizontal layout' => [['type' => 'HorizontalLayout', 'rule' => self::rule(), 'elements' => [$inner]]],
            'a group' => [['type' => 'Group', 'label' => 'G', 'rule' => self::rule(), 'elements' => [$inner]]],
            'a category' => [[
                'type' => 'Categorization',
                'elements' => [
                    ['type' => 'Category', 'label' => 'A', 'elements' => []],
                    ['type' => 'Category', 'label' => 'B', 'rule' => self::rule(), 'elements' => [$inner]],
                ],
            ]],
            'a categorization' => [[
                'type' => 'Categorization',
                'rule' => self::rule(),
                'elements' => [['type' => 'Category', 'label' => 'A', 'elements' => [$inner]]],
            ]],
            'a layout inside a layout' => [[
                'type' => 'Group',
                'label' => 'G',
                'rule' => self::rule(),
                'elements' => [['type' => 'HorizontalLayout', 'elements' => [$inner]]],
            ]],
        ];
    }

    /**
     * Processes the form with the container and `trigger`.
     *
     * @param array<string, mixed> $container
     * @return array<array-key, mixed>
     */
    private function processed(array $container, string $trigger): array
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => ['trigger' => ['type' => 'string'], 'inner' => ['type' => 'string']],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/trigger'], $container],
            ],
        ]);

        $data = $this->processor->process($form, ['trigger' => $trigger, 'inner' => 'x'])->getProcessedData();
        $this->assertIsArray($data);

        return $data;
    }

    /**
     * @param array<string, mixed> $container
     */
    #[DataProvider('provideContainers')]
    public function testAFieldInsideAnElementWhoseRuleIsActiveIsProcessed(array $container): void
    {
        $this->assertSame(['trigger' => 'yes', 'inner' => 'x'], $this->processed($container, 'yes'));
    }

    /**
     * @param array<string, mixed> $container
     */
    #[DataProvider('provideContainers')]
    public function testAFieldInsideAnElementWhoseRuleIsNotActiveIsSkipped(array $container): void
    {
        $this->assertSame(['trigger' => 'no'], $this->processed($container, 'no'));
    }

    public function testTheEffectOfTheRuleOfAnElementDecides(): void
    {
        $container = [
            'type' => 'VerticalLayout',
            'rule' => self::rule('HIDE'),
            'elements' => [['type' => 'Control', 'scope' => '#/properties/inner']],
        ];

        $this->assertSame(['trigger' => 'yes'], $this->processed($container, 'yes'));
        $this->assertSame(['trigger' => 'no', 'inner' => 'x'], $this->processed($container, 'no'));
    }

    public function testTheRuleOfTheControlStillAppliesInsideAnElementWhoseRuleIsActive(): void
    {
        // The element is shown when `trigger` is `yes`, and the control is
        // hidden then.
        $container = [
            'type' => 'Group',
            'label' => 'G',
            'rule' => self::rule(),
            'elements' => [['type' => 'Control', 'scope' => '#/properties/inner', 'rule' => self::rule('HIDE')]],
        ];

        $this->assertSame(['trigger' => 'yes'], $this->processed($container, 'yes'));
    }

    public function testAControlWhoseRuleIsActiveIsSkippedInsideAnElementWhoseRuleIsNot(): void
    {
        // The element is shown when `trigger` is `yes`, and the control when it
        // is not.
        $container = [
            'type' => 'Group',
            'label' => 'G',
            'rule' => self::rule(),
            'elements' => [['type' => 'Control', 'scope' => '#/properties/inner', 'rule' => self::rule('HIDE')]],
        ];

        $this->assertSame(['trigger' => 'no'], $this->processed($container, 'no'));
    }

    public function testTheRuleOfAControlBeforeAnElementOfOtherControlsStillApplies(): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'trigger' => ['type' => 'string'],
                    'inner' => ['type' => 'string'],
                    'other' => ['type' => 'string'],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/trigger'],
                    ['type' => 'Control', 'scope' => '#/properties/inner', 'rule' => self::rule()],
                    ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/other']]],
                ],
            ],
        ]);

        $data = $this->processor->process($form, ['trigger' => 'no', 'inner' => 'x', 'other' => 'y'])->getProcessedData();

        $this->assertSame(['trigger' => 'no', 'other' => 'y'], $data);
    }

    public function testTheRuleOfTheRootElementAppliesToEveryControl(): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => ['trigger' => ['type' => 'string'], 'inner' => ['type' => 'string']],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'rule' => self::rule(),
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/trigger'],
                    ['type' => 'Control', 'scope' => '#/properties/inner'],
                ],
            ],
        ]);

        $result = $this->processor->process($form, ['trigger' => 'no', 'inner' => 'x']);

        $this->assertSame([], $result->getProcessedData());
    }
}
