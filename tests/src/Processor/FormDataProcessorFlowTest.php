<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Processor;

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
use Derafu\Form\Rules\FormRules;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\ObjectSchemaTrait;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * How the processor goes over the fields of a form: the ones that a rule skips
 * and the ones that are read only do not stop the rest, the data of a visitor
 * that is not a field is kept when the object allows it, and the superglobals are the
 * data when none is given.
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
#[CoversClass(Control::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(FormDefinition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\Pattern::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Data\FormData::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Processor\UiSchemaRuleEvaluator::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\UiSchemaRule::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\UiSchemaCompositeCondition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\UiSchemaCondition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\ConditionSchema::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\UiSchemaRuleEffect::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\UiSchema\UiSchemaCompositeConditionType::class)]
final class FormDataProcessorFlowTest extends TestCase
{
    private FormDataProcessor $processor;

    protected function setUp(): void
    {
        $dataProcessorRegistry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($dataProcessorRegistry);
        $this->processor = new FormDataProcessor(new FormRulesResolver(), new Processor(new RuleResolver($dataProcessorRegistry), new RuleParser()));
    }

    /**
     * @param array<string, mixed> $schema
     * @param list<array<string, mixed>> $elements
     */
    private function form(array $schema, array $elements): Form
    {
        return Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object'] + $schema,
            'uischema' => ['type' => 'VerticalLayout', 'elements' => $elements],
        ]);
    }

    /**
     * A control that is shown only when the field `flag` is `yes`.
     *
     * @return array<string, mixed>
     */
    private function shownWithFlag(string $scope): array
    {
        return [
            'type' => 'Control',
            'scope' => $scope,
            'rule' => [
                'effect' => 'SHOW',
                'condition' => ['scope' => '#/properties/flag', 'schema' => ['const' => 'yes']],
            ],
        ];
    }

    #[Test]
    public function shouldTakeTheDataFromThePostAndTheFilesWhenNoneIsGiven(): void
    {
        $form = $this->form(
            ['properties' => ['a' => ['type' => 'string'], 'b' => ['type' => 'string']]],
            [['type' => 'Control', 'scope' => '#/properties/a'], ['type' => 'Control', 'scope' => '#/properties/b']]
        );

        $post = $_POST;
        $files = $_FILES;
        $_POST = ['a' => 'from the post'];
        $_FILES = ['b' => 'from the files'];
        try {
            $result = $this->processor->process($form);
        } finally {
            $_POST = $post;
            $_FILES = $files;
        }

        $this->assertSame(['a' => 'from the post', 'b' => 'from the files'], $result->getProcessedData());
    }

    #[Test]
    public function shouldGoOnWithTheFieldsThatFollowOneThatARuleSkips(): void
    {
        $form = $this->form(
            ['properties' => ['flag' => ['type' => 'string'], 'hidden' => ['type' => 'string'], 'name' => ['type' => 'string']]],
            [
                ['type' => 'Control', 'scope' => '#/properties/flag'],
                $this->shownWithFlag('#/properties/hidden'),
                ['type' => 'Control', 'scope' => '#/properties/name'],
            ]
        );

        $result = $this->processor->process($form, ['flag' => 'no', 'hidden' => 'secret', 'name' => 'Ana']);

        $this->assertSame(['flag' => 'no', 'name' => 'Ana'], $result->getProcessedData());
    }

    #[Test]
    public function shouldGoOnWithTheFieldsThatFollowOneThatIsReadOnly(): void
    {
        $form = $this->form(
            ['properties' => ['code' => ['type' => 'string', 'readOnly' => true, 'default' => 'fixed'], 'name' => ['type' => 'string']]],
            [['type' => 'Control', 'scope' => '#/properties/code'], ['type' => 'Control', 'scope' => '#/properties/name']]
        );

        $result = $this->processor->process($form, ['code' => 'changed', 'name' => 'Ana']);

        $this->assertSame(['code' => 'fixed', 'name' => 'Ana'], $result->getProcessedData());
    }

    #[Test]
    public function shouldNotKeepTheValueOfANestedFieldThatARuleSkips(): void
    {
        $form = $this->form(
            [
                'properties' => [
                    'flag' => ['type' => 'string'],
                    'contact' => ['type' => 'object', 'properties' => ['phone' => ['type' => 'string'], 'city' => ['type' => 'string']]],
                ],
            ],
            [
                ['type' => 'Control', 'scope' => '#/properties/flag'],
                $this->shownWithFlag('#/properties/contact/properties/phone'),
                ['type' => 'Control', 'scope' => '#/properties/contact/properties/city'],
            ]
        );

        $result = $this->processor->process($form, ['flag' => 'no', 'contact' => ['phone' => '123', 'city' => 'Santiago']]);

        $this->assertSame(['flag' => 'no', 'contact' => ['city' => 'Santiago']], $result->getProcessedData());
    }

    #[Test]
    public function shouldKeepTheDataOfAnObjectThatIsNotAFieldWhenTheObjectAllowsIt(): void
    {
        $form = $this->form(
            [
                'additionalProperties' => true,
                'properties' => [
                    'ab' => ['type' => 'string'],
                    'contact' => ['type' => 'object', 'additionalProperties' => true, 'properties' => ['city' => ['type' => 'string']]],
                ],
            ],
            [['type' => 'Control', 'scope' => '#/properties/ab'], ['type' => 'Control', 'scope' => '#/properties/contact/properties/city']]
        );

        $result = $this->processor->process($form, [
            'ab' => 'x',
            'a' => 'extra of the root',
            'contact' => ['city' => 'Santiago', 'note' => 'extra of an object'],
        ]);

        $this->assertSame(
            ['ab' => 'x', 'contact' => ['city' => 'Santiago', 'note' => 'extra of an object'], 'a' => 'extra of the root'],
            $result->getProcessedData()
        );
    }

    #[Test]
    public function shouldKeepTheDataOfAnObjectThatIsInsideAnotherObject(): void
    {
        $form = $this->form(
            [
                'properties' => [
                    'contact' => [
                        'type' => 'object',
                        'properties' => [
                            'address' => [
                                'type' => 'object',
                                'additionalProperties' => true,
                                'properties' => ['street' => ['type' => 'string']],
                            ],
                        ],
                    ],
                ],
            ],
            [['type' => 'Control', 'scope' => '#/properties/contact/properties/address/properties/street']]
        );

        $result = $this->processor->process($form, ['contact' => ['address' => ['street' => 'Main', 'floor' => '3']]]);

        $this->assertSame(['contact' => ['address' => ['street' => 'Main', 'floor' => '3']]], $result->getProcessedData());
    }

    #[Test]
    public function shouldRequireWhatDependsOnAFieldOfAnObjectThatIsInsideAnotherObject(): void
    {
        $form = $this->form(
            [
                'properties' => [
                    'contact' => [
                        'type' => 'object',
                        'properties' => [
                            'address' => [
                                'type' => 'object',
                                'dependentRequired' => ['street' => ['zip']],
                                'properties' => ['street' => ['type' => 'string'], 'zip' => ['type' => 'string']],
                            ],
                        ],
                    ],
                ],
            ],
            [
                ['type' => 'Control', 'scope' => '#/properties/contact/properties/address/properties/street'],
                ['type' => 'Control', 'scope' => '#/properties/contact/properties/address/properties/zip'],
            ]
        );

        $result = $this->processor->process($form, ['contact' => ['address' => ['street' => 'Main', 'zip' => '']]]);

        $this->assertFalse($result->isValid());
        $this->assertSame(['contact.address.zip' => ['Field is required.']], $result->getErrors());
    }

    #[Test]
    public function shouldNotRequireWhatDependsOnAFieldThatIsNotOneOfTheForm(): void
    {
        $form = $this->form(
            ['additionalProperties' => true, 'dependentRequired' => ['extra' => ['phone']], 'properties' => ['phone' => ['type' => 'string']]],
            [['type' => 'Control', 'scope' => '#/properties/phone']]
        );

        $result = $this->processor->process($form, ['extra' => 'something', 'phone' => '']);

        $this->assertTrue($result->isValid());
    }

    #[Test]
    public function shouldRequireWhatDependsOnTheSecondTriggerWhenTheFirstOneHasNoValue(): void
    {
        $form = $this->form(
            [
                'dependentRequired' => ['first' => ['phone'], 'second' => ['phone']],
                'properties' => ['first' => ['type' => 'string'], 'second' => ['type' => 'string'], 'phone' => ['type' => 'string']],
            ],
            [
                ['type' => 'Control', 'scope' => '#/properties/first'],
                ['type' => 'Control', 'scope' => '#/properties/second'],
                ['type' => 'Control', 'scope' => '#/properties/phone'],
            ]
        );

        $result = $this->processor->process($form, ['first' => '', 'second' => 'x', 'phone' => '']);

        $this->assertFalse($result->isValid());
        $this->assertSame(['phone' => ['Field is required.']], $result->getErrors());
    }
}
