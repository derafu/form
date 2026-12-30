<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Schema;

use DateTimeImmutable;
use Derafu\DataProcessor\Exception\RuleNotFoundException;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\Date\ValueObject\Day;
use Derafu\Date\ValueObject\DayTime;
use Derafu\Date\ValueObject\Month;
use Derafu\Date\ValueObject\Time;
use Derafu\Date\ValueObject\Week;
use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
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
use Derafu\Form\Schema\Pattern;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Schema\SchemaGuesser;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(SchemaGuesser::class)]
#[UsesClass(FormRulesResolver::class)]
#[UsesClass(PropertySchemaFactory::class)]
#[UsesClass(AbstractPropertySchema::class)]
#[UsesClass(StringSchema::class)]
#[UsesClass(Pattern::class)]
#[UsesClass(AbstractUiSchemaElement::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormFactory::class)]
#[UsesClass(FormUiSchemaFactory::class)]
#[UsesClass(UiSchemaElementFactory::class)]
#[UsesClass(Form::class)]
#[UsesClass(FormDefinition::class)]
#[UsesClass(FormField::class)]
#[UsesClass(FormOptions::class)]
#[UsesClass(FormDataProcessor::class)]
#[UsesClass(ProcessResult::class)]
#[UsesClass(FormRules::class)]
#[UsesClass(FormSchema::class)]
#[UsesTrait(ObjectSchemaTrait::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(Control::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(VerticalLayout::class)]
#[UsesClass(Widget::class)]
#[UsesClass(WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\NumberSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
final class SchemaGuesserTest extends TestCase
{
    /**
     * @return array<string, array{mixed, array<string, mixed>}>
     */
    public static function valueProvider(): array
    {
        return [
            'true' => [true, ['type' => 'boolean']],
            'false' => [false, ['type' => 'boolean']],
            'integer' => [42, ['type' => 'integer']],
            'float' => [50.5, ['type' => 'number']],
            'day' => [Day::fromString('2020-06-25'), ['type' => 'string', 'format' => 'date']],
            'day and time' => [DayTime::fromString('2020-06-25T23:08'), ['type' => 'string', 'format' => 'date-time']],
            'date of php' => [new DateTimeImmutable('2020-06-25 23:08:42'), ['type' => 'string', 'format' => 'date-time']],
            'time' => [Time::fromString('23:08'), ['type' => 'string', 'format' => 'time']],
            'week' => [Week::fromString('2025-W10'), ['type' => 'string', 'format' => 'week']],
            'month' => [Month::fromString('2025-03'), ['type' => 'string', 'format' => 'month']],
            'array' => [['a', 'b'], ['type' => 'array']],
            'object' => [new stdClass(), ['type' => 'object']],
        ];
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('valueProvider')]
    public function shouldGuessTheSchemaOfTheTypeOfAValueThatIsNotAText(mixed $value, array $expected): void
    {
        $this->assertSame($expected, (new SchemaGuesser())->guess($value));
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function textProvider(): array
    {
        return [
            'integer' => ['42', ['type' => 'integer']],
            'number' => ['50.5', ['type' => 'number']],
            'email' => ['user@example.com', ['type' => 'string', 'format' => 'email']],
            'date and time' => ['2020-06-25T23:08', ['type' => 'string', 'format' => 'date-time']],
            'date and time with seconds' => ['2020-06-25T23:08:42', ['type' => 'string', 'format' => 'date-time']],
            'date' => ['2020-06-25', ['type' => 'string', 'format' => 'date']],
            'time' => ['23:08', ['type' => 'string', 'format' => 'time']],
            'time with seconds' => ['23:08:00', ['type' => 'string', 'format' => 'time']],
            'week' => ['2025-W10', ['type' => 'string', 'format' => 'week']],
            'month' => ['2025-03', ['type' => 'string', 'format' => 'month']],
            'uuid' => ['550e8400-e29b-41d4-a716-446655440000', ['type' => 'string', 'format' => 'uuid']],
            'ipv4' => ['192.168.1.1', ['type' => 'string', 'format' => 'ipv4']],
            'ipv6' => ['2001:db8::ff00:42:8329', ['type' => 'string', 'format' => 'ipv6']],
            'url' => ['https://example.com', ['type' => 'string', 'format' => 'uri']],
            'uri' => ['mailto:user@example.com', ['type' => 'string', 'format' => 'uri']],
            'color' => ['#ff5733', ['type' => 'string', 'format' => 'color']],
            'text' => ['This is a string', ['type' => 'string']],
            'empty text' => ['', ['type' => 'string']],
            'text with only spaces' => ['   ', ['type' => 'string']],
            'date and time with an offset' => ['2020-06-25T23:08:42+02:00', ['type' => 'string']],
            'day that does not exist' => ['2020-02-30', ['type' => 'string']],
            'whole number that does not fit in an integer' => ['99999999999999999999', ['type' => 'string']],
        ];
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('textProvider')]
    public function shouldGuessTheSchemaOfATextWithTheRulesThatProcessIt(string $value, array $expected): void
    {
        $this->assertSame($expected, (new SchemaGuesser())->guess($value));
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[Test]
    #[DataProvider('textProvider')]
    public function shouldGuessASchemaWhoseFormAcceptsTheSameText(string $value, array $expected): void
    {
        $form = (new FormFactory())->create([
            'data' => ['field' => $value],
            'options' => ['csrf_protection' => false],
        ]);

        $this->assertSame(['field' => $expected], $form->getSchema()->toArray()['properties']);
        $result = (new FormTestContainer())->getFormDataProcessor()->process($form, ['field' => $value]);

        $this->assertTrue($result->isValid(), (string) json_encode($result->getErrors()));
    }

    #[Test]
    public function shouldGuessATextWithTheFirstCandidateThatAcceptsIt(): void
    {
        $guesser = new SchemaGuesser(candidates: [
            ['type' => 'string', 'pattern' => '^[a-z]+$'],
            ['type' => 'string', 'pattern' => '^[A-Z]+$'],
            ['type' => 'string', 'pattern' => '^[A-Za-z]+$'],
        ]);

        $this->assertSame(['type' => 'string', 'pattern' => '^[A-Z]+$'], $guesser->guess('ABC'));
        $this->assertSame(['type' => 'string', 'pattern' => '^[a-z]+$'], $guesser->guess('abc'));
        $this->assertSame(['type' => 'string'], $guesser->guess('abc1'));
    }

    #[Test]
    public function shouldNotTakeACandidateWhoseRulesCanNotCastOrTransformTheText(): void
    {
        foreach ([['type' => 'integer'], ['type' => 'number'], ['type' => 'boolean'], ['type' => 'array'], ['type' => 'object']] as $candidate) {
            $guesser = new SchemaGuesser(candidates: [$candidate]);

            $this->assertSame(['type' => 'string'], $guesser->guess('abc'), (string) json_encode($candidate));
        }
    }

    #[Test]
    public function shouldGuessEveryTextAsATextWithoutCandidates(): void
    {
        $guesser = new SchemaGuesser(candidates: []);

        $this->assertSame(['type' => 'string'], $guesser->guess('user@example.com'));
        $this->assertSame(['type' => 'integer'], $guesser->guess('42'));
    }

    #[Test]
    public function shouldNotHideThatTheProcessorDoesNotHaveTheRulesOfACandidate(): void
    {
        $guesser = new SchemaGuesser(
            processor: new Processor(new RuleResolver(new RuleRegistry()), new RuleParser())
        );

        $this->expectException(RuleNotFoundException::class);

        $guesser->guess('user@example.com');
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function unguessableProvider(): array
    {
        return [
            'null' => [null, 'Cannot guess type for value of type null.'],
            'resource' => [STDIN, 'Cannot guess type for value of type resource (stream).'],
        ];
    }

    #[Test]
    #[DataProvider('unguessableProvider')]
    public function shouldFailWithAValueThatHasNoSchema(mixed $value, string $message): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new SchemaGuesser())->guess($value);
    }
}
