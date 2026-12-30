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
use Derafu\Form\UiSchema\ConditionSchema;
use Derafu\Form\UiSchema\Control;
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
 * The rules of the UI schema see the fields as the browser does: what was
 * sent, of the type of the field (a checkbox that is checked is `true`, a
 * number is a number), before the other rules change it. What the browser
 * shows is what the server processes.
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
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(Pattern::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
final class FormDataProcessorRuleValuesTest extends TestCase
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
     * A field `trigger`, in an object, and a field `shown` that is shown when
     * the trigger meets a condition.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>, bool}>
     */
    public static function provideTriggers(): array
    {
        return [
            'a checkbox that is checked, const true' => [['type' => 'boolean'], ['const' => true], ['trigger' => 'on'], true],
            'a checkbox that is not checked, const true' => [['type' => 'boolean'], ['const' => true], [], false],
            'a checkbox that is not checked, const false' => [['type' => 'boolean'], ['const' => false], [], true],
            'a checkbox that is checked, const false' => [['type' => 'boolean'], ['const' => false], ['trigger' => 'on'], false],
            'an integer, const' => [['type' => 'integer'], ['const' => 30], ['trigger' => '30'], true],
            'an integer, minimum' => [['type' => 'integer'], ['minimum' => 10], ['trigger' => '30'], true],
            'a number, enum' => [['type' => 'number'], ['enum' => [2.5]], ['trigger' => '2.5'], true],
            'an integer that is not one, const' => [['type' => 'integer'], ['const' => 30], ['trigger' => 'abc'], false],
            'an integer that is not one, pattern' => [['type' => 'integer'], ['pattern' => '^a'], ['trigger' => 'abc'], true],
            'a text with spaces, before trim' => [['type' => 'string'], ['const' => ' x '], ['trigger' => ' x '], true],
            'a text before its transforms' => [['type' => 'string'], ['const' => 'ABC'], ['trigger' => 'ABC'], true],
            'an empty text, const ""' => [['type' => 'string'], ['const' => ''], ['trigger' => ''], true],
            'an empty text, not const ""' => [['type' => 'string'], ['not' => ['const' => '']], ['trigger' => ''], false],
            'a text, not const ""' => [['type' => 'string'], ['not' => ['const' => '']], ['trigger' => 'rm'], true],
            'an empty integer, not const ""' => [['type' => 'integer'], ['not' => ['const' => '']], ['trigger' => ''], false],
        ];
    }

    /**
     * @param array<string, mixed> $trigger
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $sent
     */
    #[DataProvider('provideTriggers')]
    public function testTheRuleSeesTheTriggerAsTheBrowser(array $trigger, array $condition, array $sent, bool $shown): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'group' => ['type' => 'object', 'properties' => ['trigger' => $trigger]],
                    'shown' => ['type' => 'string'],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/group/properties/trigger'],
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/shown',
                        'rule' => [
                            'effect' => 'SHOW',
                            'condition' => ['scope' => '#/properties/group/properties/trigger', 'schema' => $condition],
                        ],
                    ],
                ],
            ],
            'rules' => ['group.trigger' => ['transform' => $trigger['type'] === 'string' ? ['lowercase'] : []]],
        ]);

        $data = $this->processor->process($form, ['group' => $sent, 'shown' => 'yes'])->getProcessedData();

        $this->assertSame($shown, is_array($data) && array_key_exists('shown', $data));
    }
}
