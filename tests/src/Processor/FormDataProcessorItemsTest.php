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
use Derafu\Form\Rules\FormRules;
use Derafu\Form\Schema\ArraySchema;
use Derafu\Form\Schema\BooleanSchema;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\IntegerSchema;
use Derafu\Form\Schema\ObjectSchema;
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
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The items of an array are checked one by one, with the rules of the schema
 * of the items, and the error of an item is in its path (`field.1`,
 * `field.0.tag`).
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
#[CoversClass(Control::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(Widget::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
final class FormDataProcessorItemsTest extends TestCase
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
     * Processes one field.
     *
     * @param array<string, mixed> $property The schema of the field.
     * @param mixed $value What the browser sent for the field.
     * @param array<string, mixed> $definition More of the definition of the
     * form (`rules`).
     */
    private function process(array $property, mixed $value, array $definition = []): ProcessResult
    {
        return $this->processor->process(Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => ['field' => $property],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/field']],
            ],
        ] + $definition), ['field' => $value]);
    }

    /**
     * The processed value of the field.
     */
    private function processedField(ProcessResult $result): mixed
    {
        $data = $result->getProcessedData();
        $this->assertIsArray($data);
        $this->assertArrayHasKey('field', $data);

        return $data['field'];
    }

    /**
     * A list of texts of 5 characters at most, that can not be repeated.
     *
     * @return array<string, mixed>
     */
    private static function texts(): array
    {
        return [
            'type' => 'array',
            'items' => ['type' => 'string', 'maxLength' => 5],
            'uniqueItems' => true,
        ];
    }

    /**
     * A list of rows that have a tag.
     *
     * @param array<string, mixed> $object More of the schema of each row.
     * @return array<string, mixed>
     */
    private static function rows(array $object = []): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'required' => ['tag'],
                'properties' => ['tag' => ['type' => 'string', 'maxLength' => 5]],
            ] + $object,
        ];
    }

    public function testTheItemsAreProcessedWithTheRulesOfTheirSchema(): void
    {
        $result = $this->process(self::texts(), [' php ', 'json']);

        $this->assertTrue($result->isValid());
        $this->assertSame(['php', 'json'], $this->processedField($result));
    }

    public function testTheErrorOfAnItemIsInItsPath(): void
    {
        $result = $this->process(self::texts(), ['php', 'too long']);

        $this->assertFalse($result->isValid());
        $this->assertSame(['field.1' => ['Must not exceed 5 characters.']], $result->getErrors());
        $this->assertSame(['php', 'too long'], $this->processedField($result));
    }

    public function testAnEmptyItemIsAnError(): void
    {
        $result = $this->process(self::texts(), ['php', '', ' ']);

        $this->assertSame([
            'field.1' => ['Field is required.'],
            'field.2' => ['Field is required.'],
        ], $result->getErrors());
    }

    public function testTheRulesOfTheArrayCheckTheProcessedItems(): void
    {
        $result = $this->process(self::texts(), ['php', ' php']);

        $this->assertSame(['field' => ['Array must contain unique values.']], $result->getErrors());
    }

    public function testThePositionsThatTheBrowserSendsBecomeAList(): void
    {
        $result = $this->process(self::texts(), [3 => 'php', 0 => 'json', 7 => 'css']);

        $this->assertTrue($result->isValid());
        $this->assertSame(['php', 'json', 'css'], $this->processedField($result));
    }

    public function testAKeyThatIsNotAPositionIsAnError(): void
    {
        $result = $this->process(self::texts(), ['x' => 'php']);

        $this->assertSame(['field' => ['Value must have integer keys.']], $result->getErrors());
    }

    public function testAnArrayThatIsSentAsJsonIsRead(): void
    {
        $result = $this->process(self::texts(), '["php","json"]');

        $this->assertTrue($result->isValid());
        $this->assertSame(['php', 'json'], $this->processedField($result));
    }

    public function testAnArrayThatIsSentAsJsonThatIsNotValidIsAnError(): void
    {
        $result = $this->process(self::texts(), '["php"');

        $this->assertSame(['field'], array_keys($result->getErrors()));
        $this->assertSame('["php"', $this->processedField($result));
    }

    public function testAnObjectIsAnArray(): void
    {
        $valid = $this->process(['type' => 'object'], '{"name":"Ana"}');
        $this->assertTrue($valid->isValid());
        $this->assertSame(['name' => 'Ana'], $this->processedField($valid));

        $invalid = $this->process(['type' => 'object'], '"Ana"');
        $this->assertSame(['field' => ['JSON decoded value is not an array.']], $invalid->getErrors());
    }

    public function testThePropertiesOfAnItemThatIsAnObjectAreCheckedInTheirPath(): void
    {
        $result = $this->process(self::rows(), [['tag' => 'too long'], ['other' => 'x'], ['tag' => ' ok ']]);

        $this->assertSame([
            'field.0.tag' => ['Must not exceed 5 characters.'],
            'field.1.tag' => ['Field is required.'],
        ], $result->getErrors());
        $this->assertSame([['tag' => 'too long'], ['tag' => null], ['tag' => 'ok']], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectKeepsOnlyItsProperties(): void
    {
        $result = $this->process(self::rows(), [['tag' => 'a', 'other' => 'x']]);

        $this->assertSame([['tag' => 'a']], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectWithAdditionalPropertiesKeepsTheOthers(): void
    {
        $result = $this->process(self::rows(['additionalProperties' => true]), [['tag' => 'a', 'other' => 'x']]);

        $this->assertTrue($result->isValid());
        $this->assertSame([['tag' => 'a', 'other' => 'x']], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectWithAdditionalPropertiesKeepsItsPropertiesProcessed(): void
    {
        $result = $this->process(self::rows(['additionalProperties' => true]), [['tag' => ' a ', 'other' => 'x']]);

        $this->assertSame([['tag' => 'a', 'other' => 'x']], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectThatBreaksARuleKeepsItsPropertiesProcessed(): void
    {
        $result = $this->process(self::rows(), [['tag' => ' a ']], [
            'rules' => ['field.*' => ['validate' => ['max_items:0']]],
        ]);

        $this->assertSame(['field.0'], array_keys($result->getErrors()));
        $this->assertSame([['tag' => 'a']], $this->processedField($result));
    }

    public function testAnItemThatIsNotAnObjectWhenItMustBeIsAnError(): void
    {
        $result = $this->process(self::rows(), ['php']);

        $this->assertSame(['field.0' => ['Value must be an array.']], $result->getErrors());
    }

    public function testThePropertiesThatAnItemRequiresWhenAnotherHasAValue(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'dependentRequired' => ['card' => ['address']],
                'properties' => [
                    'card' => ['type' => 'string'],
                    'address' => ['type' => 'string'],
                ],
            ],
        ], [['card' => '4111'], ['card' => '', 'address' => ''], ['card' => '1', 'address' => 'x']]);

        $this->assertSame(['field.0.address' => ['Field is required.']], $result->getErrors());
    }

    public function testEveryTriggerOfAnItemRequiresAllItsProperties(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'dependentRequired' => ['card' => ['address'], 'phone' => ['country', 'area']],
                'properties' => [
                    'card' => ['type' => 'string'],
                    'address' => ['type' => 'string'],
                    'phone' => ['type' => 'string'],
                    'country' => ['type' => 'string'],
                    'area' => ['type' => 'string'],
                ],
            ],
        ], [['phone' => '555']]);

        $this->assertSame(['field.0.country', 'field.0.area'], array_keys($result->getErrors()));
    }

    public function testATriggerThatIsFalseDoesNotRequireTheOtherProperties(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'dependentRequired' => ['accept' => ['terms']],
                'properties' => [
                    'accept' => ['type' => 'boolean'],
                    'terms' => ['type' => 'string'],
                ],
            ],
        ], [['accept' => false, 'terms' => ''], ['accept' => true, 'terms' => '']]);

        $this->assertSame(['field.1.terms' => ['Field is required.']], $result->getErrors());
    }

    public function testTheItemsOfAnArrayInsideAnItemAreCheckedInTheirPath(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'words' => ['type' => 'array', 'items' => ['type' => 'integer']],
                ],
            ],
        ], [['words' => ['1', ' 2 ', 'x']]]);

        $this->assertSame(['field.0.words.2' => ['Cannot cast non-numeric string to integer.']], $result->getErrors());
        $this->assertSame([['words' => [1, 2, 'x']]], $this->processedField($result));
    }

    /**
     * A list of rows that have settings, an object that the row draws as text
     * with its JSON.
     *
     * @param array<string, mixed> $settings More of the schema of the settings.
     * @return array<string, mixed>
     */
    private static function rowsWithSettings(array $settings = []): array
    {
        return [
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => ['settings' => ['type' => 'object'] + $settings],
            ],
        ];
    }

    public function testAnObjectInsideAnItemThatIsSentAsJsonIsRead(): void
    {
        $result = $this->process(self::rowsWithSettings(), [['settings' => '{"visible":false}']]);

        $this->assertTrue($result->isValid());
        $this->assertSame([['settings' => ['visible' => false]]], $this->processedField($result));
    }

    public function testThePropertiesOfAnObjectInsideAnItemThatIsSentAsJsonAreCheckedInTheirPath(): void
    {
        $result = $this->process(
            self::rowsWithSettings(['properties' => ['size' => ['type' => 'integer']]]),
            [['settings' => '{"size":" 2 "}'], ['settings' => '{"size":"x"}']]
        );

        $this->assertSame(['field.1.settings.size' => ['Cannot cast non-numeric string to integer.']], $result->getErrors());
        $this->assertSame([['settings' => ['size' => 2]], ['settings' => ['size' => 'x']]], $this->processedField($result));
    }

    public function testAnObjectInsideAnItemThatIsSentAsJsonThatIsNotValidIsAnError(): void
    {
        $result = $this->process(self::rowsWithSettings(), [['settings' => '{"visible":']]);

        $this->assertSame(['field.0.settings' => 'json_to_array'], $result->getFailedRules());
        $this->assertSame([['settings' => '{"visible":']], $this->processedField($result));
    }

    public function testAnArrayInsideAnItemThatIsSentAsJsonIsRead(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'words' => ['type' => 'array', 'items' => ['type' => 'integer']],
                ],
            ],
        ], [['words' => '[1," 2 "]']]);

        $this->assertTrue($result->isValid());
        $this->assertSame([['words' => [1, 2]]], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectWithoutPropertiesIsSentAsJson(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'object']], ['{"a":1}', '{"b":[2]}']);

        $this->assertTrue($result->isValid());
        $this->assertSame([['a' => 1], ['b' => [2]]], $this->processedField($result));
    }

    public function testAnItemThatIsAnObjectWithoutPropertiesThatIsNotJsonIsAnError(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'object']], ['{"a":1}', '{"b":']);

        $this->assertSame(['field.1' => 'json_to_array'], $result->getFailedRules());
        $this->assertSame([['a' => 1], '{"b":'], $this->processedField($result));
    }

    public function testAnItemThatIsAnArrayWithoutItemsIsSentAsJson(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'array']], ['["x",1]', '[{"a":2}]']);

        $this->assertTrue($result->isValid());
        $this->assertSame([['x', 1], [['a' => 2]]], $this->processedField($result));
    }

    public function testAnItemThatIsAnArrayWithoutItemsThatIsNotJsonIsAnError(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'array']], ['[1]', '[1,']);

        $this->assertSame(['field.1' => 'json_to_array'], $result->getFailedRules());
        $this->assertSame([[1], '[1,'], $this->processedField($result));
    }

    public function testAnItemThatIsAnArrayWithItemsIsNotReadAsJson(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'array', 'items' => ['type' => 'integer']]], ['[1]']);

        $this->assertSame(['field.0' => 'indexed_to_list'], $result->getFailedRules());
    }

    public function testTheRulesOfTheDefinitionApplyToTheItems(): void
    {
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'string']], ['PHP', 'Json Forms'], [
            'rules' => ['field.*' => ['transform' => ['lowercase'], 'validate' => ['slug']]],
        ]);

        $this->assertSame(['field.1' => ['String must be a valid slug.']], $result->getErrors());
        $this->assertSame(['php', 'Json Forms'], $this->processedField($result));
    }

    public function testTheItemsOfAnArrayWithoutItemsMustHaveAValue(): void
    {
        $valid = $this->process(['type' => 'array'], ['x', 1, ['y']]);
        $this->assertTrue($valid->isValid());
        $this->assertSame(['x', 1, ['y']], $this->processedField($valid));

        $invalid = $this->process(['type' => 'array'], ['x', '']);
        $this->assertSame(['field.1' => ['Field is required.']], $invalid->getErrors());
    }

    public function testTheRulesOfTheDefinitionApplyToTheItemsOfAnArrayWithoutItems(): void
    {
        $result = $this->process(['type' => 'array'], ['abc', 'abcd'], [
            'rules' => ['field.*' => ['validate' => ['max_length:3']]],
        ]);

        $this->assertSame(['field.1'], array_keys($result->getErrors()));
    }

    public function testAPropertyOfAnItemKeepsTheTransformationsOfItsSchema(): void
    {
        $result = $this->process([
            'type' => 'array',
            'items' => ['type' => 'object', 'properties' => ['email' => ['type' => 'string', 'format' => 'email']]],
        ], [['email' => 'Ada@Example.COM']]);

        $this->assertSame([], $result->getErrors());
        $this->assertSame([['email' => 'ada@example.com']], $this->processedField($result));
    }

    public function testACheckboxOfAnItemThatIsNotCheckedIsFalse(): void
    {
        // The browser does not send a checkbox that is not checked, as in the
        // fields of the form.
        $result = $this->process(
            [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => ['name' => ['type' => 'string'], 'primary' => ['type' => 'boolean']],
                ],
            ],
            [['name' => 'a', 'primary' => 'on'], ['name' => 'b']]
        );

        $this->assertSame([], $result->getErrors());
        $this->assertSame(
            [['name' => 'a', 'primary' => true], ['name' => 'b', 'primary' => false]],
            $this->processedField($result)
        );
    }

    public function testAnItemOfAListOfBooleansThatIsEmptyIsMissing(): void
    {
        // An item is in the list only if it was sent: an empty one is not a
        // checkbox that is not checked.
        $result = $this->process(['type' => 'array', 'items' => ['type' => 'boolean']], ['on', '']);

        $this->assertSame(['field.1' => ['Field is required.']], $result->getErrors());
    }
}
