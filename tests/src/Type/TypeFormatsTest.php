<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Type;

use Derafu\Form\Abstract\AbstractType;
use Derafu\Form\Contract\Type\TypeInterface;
use Derafu\Form\Type\ColorType;
use Derafu\Form\Type\DatetimeType;
use Derafu\Form\Type\DateType;
use Derafu\Form\Type\DurationType;
use Derafu\Form\Type\EmailType;
use Derafu\Form\Type\FloatType;
use Derafu\Form\Type\IntegerType;
use Derafu\Form\Type\Ipv4Type;
use Derafu\Form\Type\Ipv6Type;
use Derafu\Form\Type\MonthType;
use Derafu\Form\Type\RegexType;
use Derafu\Form\Type\TelephoneType;
use Derafu\Form\Type\TimeType;
use Derafu\Form\Type\UriType;
use Derafu\Form\Type\UrlType;
use Derafu\Form\Type\UuidType;
use Derafu\Form\Type\WeekType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Twig\Markup;

/**
 * What the types of a value that has a format say about themselves: the JSON
 * schema that they write, the pattern that they use, the values that they accept
 * and if they can be guessed.
 */
#[CoversClass(AbstractType::class)]
#[CoversClass(ColorType::class)]
#[CoversClass(DateType::class)]
#[CoversClass(DatetimeType::class)]
#[CoversClass(DurationType::class)]
#[CoversClass(EmailType::class)]
#[CoversClass(FloatType::class)]
#[CoversClass(IntegerType::class)]
#[CoversClass(Ipv4Type::class)]
#[CoversClass(Ipv6Type::class)]
#[CoversClass(MonthType::class)]
#[CoversClass(RegexType::class)]
#[CoversClass(TelephoneType::class)]
#[CoversClass(TimeType::class)]
#[CoversClass(UriType::class)]
#[CoversClass(UrlType::class)]
#[CoversClass(UuidType::class)]
#[CoversClass(WeekType::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\Pattern::class)]
final class TypeFormatsTest extends TestCase
{
    /**
     * Name, schema (the lengths that are not here are not checked), if it is
     * guessable, the values that it accepts and the ones that it refuses.
     *
     * @return array<string, array{class-string<AbstractType>, string, array<string, mixed>, bool, list<mixed>, list<mixed>}>
     */
    public static function typesProvider(): array
    {
        return [
            'color' => [
                ColorType::class, 'color', ['type' => 'string', 'format' => 'color'], true,
                ['#fff', '#A1b2C3'], ['#ffff', 'fff', '#ggg', 5, null],
            ],
            'date' => [
                DateType::class, 'date', ['type' => 'string', 'format' => 'date', 'maxLength' => 10, 'minLength' => 10], true,
                ['2024-05-01', '2100-12-31'], ['2024-13-01', '1899-01-01', '2024-5-1', '2024-05-01T10:30', 5, null],
            ],
            'datetime' => [
                DatetimeType::class, 'datetime', ['type' => 'string', 'format' => 'date-time', 'maxLength' => 35, 'minLength' => 19], true,
                ['2024-05-01T10:30:00', '2024-05-01T10:30:00Z', '2024-05-01T10:30:00.123456789+03:00'],
                ['2024-05-01 10:30:00', '2024-05-01', '2024-05-01T25:00:00', 5, null],
            ],
            'duration' => [
                DurationType::class, 'duration', ['type' => 'string', 'format' => 'duration'], false,
                ['PT1H', 'PT1H30M'], ['abc', '1H', 5, null],
            ],
            'float' => [
                FloatType::class, 'float', ['type' => 'number'], true,
                ['1.5', 1.5, 3, '1e3'], ['abc', '', null, true],
            ],
            'integer' => [
                IntegerType::class, 'integer', ['type' => 'integer'], true,
                ['5', 5, '-5', ' 5', '1e3'], ['5.5', 5.5, 'abc', '', null, true],
            ],
            'month' => [
                MonthType::class, 'month', ['type' => 'string', 'format' => 'month', 'maxLength' => 7, 'minLength' => 7], true,
                ['2024-05', '9999-12'], ['2024-13', '0999-05', '2024-5', '2024', 5, null],
            ],
            'telephone' => [
                TelephoneType::class, 'telephone', ['type' => 'string', 'pattern' => TelephoneType::PATTERN], false,
                ['+56 9 1234 5678', '912345678', '(02) 2345-6789'], ['abc', '', '12', null],
            ],
            'time' => [
                TimeType::class, 'time', ['type' => 'string', 'format' => 'time', 'maxLength' => 8, 'minLength' => 4], true,
                ['10:30', '9:05', '23:59:59'], ['24:00', '10:60', '10', 5, null],
            ],
            'uri' => [
                UriType::class, 'uri', ['type' => 'string', 'format' => 'uri', 'maxLength' => 2048, 'minLength' => 2], true,
                ['https://example.com/a?b=1#c', 'mailto:me@example.com'], ['not a uri', '', 5, null],
            ],
            'url' => [
                UrlType::class, 'url', ['type' => 'string', 'format' => 'uri', 'maxLength' => 2048, 'minLength' => 2], true,
                ['https://example.com', 'http://localhost/path'], ['example.com', '', 'http//x', null],
            ],
            'uuid' => [
                UuidType::class, 'uuid', ['type' => 'string', 'format' => 'uuid', 'maxLength' => 36, 'minLength' => 36], true,
                ['123e4567-e89b-12d3-a456-426614174000'], ['x', '123e4567-e89b-62d3-a456-426614174000', 5, null],
            ],
            'week' => [
                WeekType::class, 'week', ['type' => 'string', 'format' => 'week', 'maxLength' => 8, 'minLength' => 8], true,
                ['2024-W05', '2024-W53'], ['2024-W54', '2024-05', '2024-W5', 5, null],
            ],
        ];
    }

    /**
     * @param class-string<AbstractType> $class
     * @param array<string, mixed> $schema
     * @param list<mixed> $valid
     * @param list<mixed> $invalid
     */
    #[Test]
    #[DataProvider('typesProvider')]
    public function shouldDescribeItselfAndJudgeValues(
        string $class,
        string $name,
        array $schema,
        bool $guessable,
        array $valid,
        array $invalid
    ): void {
        $type = new $class();
        $written = $type->getJsonSchema();

        $this->assertSame($name, $type->getName());
        $this->assertSame($guessable, $type->isGuessable());
        $this->assertSame($class::PATTERN === null ? [] : ['pattern' => $class::PATTERN], $type->getOptions());
        foreach ($schema as $key => $expected) {
            $this->assertSame($expected, $written[$key] ?? null, 'The key "' . $key . '" of the schema.');
        }
        foreach ($valid as $value) {
            $this->assertTrue($type->validateValue($value), $name . ' must accept ' . var_export($value, true));
        }
        foreach ($invalid as $value) {
            $this->assertFalse($type->validateValue($value), $name . ' must refuse ' . var_export($value, true));
        }
    }

    /**
     * @return array<string, array{class-string<TypeInterface>, string}>
     */
    public static function typesOfTextProvider(): array
    {
        return [
            'email' => [EmailType::class, 'a@b.cl'],
            'ipv4' => [Ipv4Type::class, '127.0.0.1'],
            'ipv6' => [Ipv6Type::class, '::1'],
        ];
    }

    /**
     * @param class-string<TypeInterface> $class
     */
    #[Test]
    #[DataProvider('typesOfTextProvider')]
    public function shouldRefuseAnObjectThatWritesAValidText(string $class, string $text): void
    {
        $type = new $class();
        $object = new Markup($text, 'UTF-8');

        $this->assertTrue($type->validateValue($text));
        $this->assertFalse($type->validateValue($object));
    }

    #[Test]
    public function shouldRefuseAPatternThatIsNotValidWithoutLeavingAWarningToPhp(): void
    {
        error_clear_last();

        $this->assertFalse((new RegexType())->validateValue('('));
        $this->assertNull(error_get_last());
    }
}
