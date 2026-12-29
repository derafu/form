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

use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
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
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The rule that rejected each value that is not valid, in the path of its
 * error: the one that the data processor says that failed, as the rules of the
 * form have it.
 */
#[CoversClass(FormDataProcessor::class)]
#[CoversClass(ProcessResult::class)]
#[CoversClass(FormRulesResolver::class)]
#[CoversClass(FormRules::class)]
#[CoversClass(PropertySchemaFactory::class)]
#[CoversClass(AbstractPropertySchema::class)]
#[CoversClass(AbstractUiSchemaElement::class)]
#[CoversClass(Form::class)]
#[CoversClass(FormField::class)]
#[CoversClass(FormOptions::class)]
#[CoversClass(FormSchema::class)]
#[CoversClass(FormUiSchemaFactory::class)]
#[CoversClass(UiSchemaElementFactory::class)]
#[CoversTrait(ObjectSchemaTrait::class)]
#[CoversClass(Control::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
final class FormDataProcessorFailedRulesTest extends TestCase
{
    private RuleRegistry $registry;

    private FormDataProcessor $processor;

    protected function setUp(): void
    {
        $this->registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($this->registry);
        $this->processor = new FormDataProcessor(
            new FormRulesResolver(),
            new Processor(new RuleResolver($this->registry), new RuleParser())
        );
    }

    /**
     * A form whose controls are its properties.
     *
     * @param array<string, array<string, mixed>> $properties
     * @param list<string> $required
     * @param array<string, mixed> $schema More of the schema of the form.
     * @param array<string, array<string, mixed>> $rules
     */
    private static function form(array $properties, array $required = [], array $schema = [], array $rules = []): Form
    {
        return Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => $properties, 'required' => $required] + $schema,
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => array_map(
                    static fn (string $name): array => ['type' => 'Control', 'scope' => '#/properties/' . $name],
                    array_keys($properties)
                ),
            ],
            'rules' => $rules,
        ]);
    }

    /**
     * @return array<string, array{0: Form, 1: array<string, mixed>, 2: array<string, string>}>
     */
    public static function failedRuleProvider(): array
    {
        $roles = ['roles' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['admin', 'member']]]];

        return [
            'a rule of the field, with its parameters' => [
                self::form(['name' => ['type' => 'string', 'minLength' => 2]]),
                ['name' => 'A'],
                ['name' => 'min_length:2'],
            ],
            'a required field without a value' => [
                self::form(['name' => ['type' => 'string', 'minLength' => 2]], ['name']),
                [],
                ['name' => 'required'],
            ],
            'a text where a number goes is rejected by its cast' => [
                self::form(['quantity' => ['type' => 'integer', 'minimum' => 1]]),
                ['quantity' => 'three'],
                ['quantity' => 'integer'],
            ],
            'a box that is not checked is not accepted' => [
                self::form(['terms' => ['type' => 'boolean', 'const' => true]], ['terms']),
                [],
                ['terms' => 'accepted'],
            ],
            'an item of a list, in its position' => [
                self::form($roles),
                ['roles' => ['admin', 'owner']],
                ['roles.1' => 'in:admin,member'],
            ],
            'an item of a list, in the position of the list that the form makes' => [
                self::form($roles),
                ['roles' => [5 => 'admin', 7 => 'owner']],
                ['roles.1' => 'in:admin,member'],
            ],
            'a list that is not one is rejected by its transform' => [
                self::form($roles),
                ['roles' => 'admin'],
                ['roles' => 'json_to_array'],
            ],
            'a list whose processed items repeat one' => [
                self::form(['tags' => ['type' => 'array', 'uniqueItems' => true, 'items' => ['type' => 'string']]]),
                ['tags' => ['a', ' a ']],
                ['tags' => 'unique'],
            ],
            'a property of an object of a list' => [
                self::form(['contacts' => [
                    'type' => 'array',
                    'items' => ['type' => 'object', 'properties' => ['email' => ['type' => 'string', 'format' => 'email']]],
                ]]),
                ['contacts' => [['email' => 'ana@example.com'], ['email' => 'not an email']]],
                ['contacts.1.email' => 'email'],
            ],
            'a field that another one requires' => [
                self::form(
                    ['name' => ['type' => 'string'], 'phone' => ['type' => 'string']],
                    [],
                    ['dependentRequired' => ['name' => ['phone']]]
                ),
                ['name' => 'Ana'],
                ['phone' => 'required'],
            ],
            'a property that another one of the same object of a list requires' => [
                self::form(['contacts' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => ['name' => ['type' => 'string'], 'phone' => ['type' => 'string']],
                        'dependentRequired' => ['name' => ['phone']],
                    ],
                ]]),
                ['contacts' => [['name' => 'Ana']]],
                ['contacts.0.phone' => 'required'],
            ],
            'a rule of the rules section of the definition' => [
                self::form(['code' => ['type' => 'string']], [], [], ['code' => ['validate' => ['regex:/^[A-Z]+$/']]]),
                ['code' => 'ab'],
                ['code' => 'regex:/^[A-Z]+$/'],
            ],
            'each field that fails, with its rule' => [
                self::form(['name' => ['type' => 'string', 'minLength' => 2], 'email' => ['type' => 'string', 'format' => 'email']]),
                ['name' => 'A', 'email' => 'not an email'],
                ['name' => 'min_length:2', 'email' => 'email'],
            ],
            'valid data has no rule that failed' => [
                self::form(['name' => ['type' => 'string', 'minLength' => 2]], ['name']),
                ['name' => 'Ana'],
                [],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $expected
     */
    #[DataProvider('failedRuleProvider')]
    public function testEachErrorSaysTheRuleThatRejectedTheValue(Form $form, array $data, array $expected): void
    {
        $result = $this->processor->process($form, $data);

        $this->assertSame($expected, $result->getFailedRules());
        $this->assertSame(array_keys($expected), array_keys($result->getErrors()));
    }

    public function testAnErrorThatIsNotOfARuleHasNoRule(): void
    {
        // A rule of the project that fails with an exception that is not the
        // one of the data processor: the field has its error, and no rule.
        $this->registry->addValidatorRule('broken', new class () implements ValidatorRuleInterface {
            public function validate(mixed $value, array $parameters = []): void
            {
                throw new RuntimeException('The rule could not run.');
            }
        });
        $form = self::form(['name' => ['type' => 'string']], [], [], ['name' => ['validate' => ['broken']]]);

        $result = $this->processor->process($form, ['name' => 'Ana']);

        $this->assertSame(['name' => ['The rule could not run.']], $result->getErrors());
        $this->assertSame([], $result->getFailedRules());
    }
}
