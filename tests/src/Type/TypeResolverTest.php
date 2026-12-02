<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Type;

use DateTimeImmutable;
use Derafu\Form\Abstract\AbstractType;
use Derafu\Form\Contract\Type\TypeInterface;
use Derafu\Form\Type\ArrayType;
use Derafu\Form\Type\BooleanType;
use Derafu\Form\Type\DatetimeType;
use Derafu\Form\Type\EmailType;
use Derafu\Form\Type\FloatType;
use Derafu\Form\Type\IntegerType;
use Derafu\Form\Type\ObjectType;
use Derafu\Form\Type\TextType;
use Derafu\Form\Type\TypeRegistry;
use Derafu\Form\Type\TypeResolver;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The resolver guesses the type of a value.
 */
#[CoversClass(TypeResolver::class)]
#[UsesClass(TypeRegistry::class)]
#[UsesClass(AbstractType::class)]
#[UsesClass(ArrayType::class)]
#[UsesClass(BooleanType::class)]
#[UsesClass(DatetimeType::class)]
#[UsesClass(EmailType::class)]
#[UsesClass(FloatType::class)]
#[UsesClass(IntegerType::class)]
#[UsesClass(ObjectType::class)]
#[UsesClass(TextType::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\Pattern::class)]
final class TypeResolverTest extends TestCase
{
    private function resolver(): TypeResolver
    {
        return new TypeResolver(new TypeRegistry([
            new EmailType(),
            new BooleanType(),
            new IntegerType(),
            new FloatType(),
            new DatetimeType(),
            new ArrayType(),
            new ObjectType(),
            new TextType(),
        ]));
    }

    /**
     * @return array<string, array{mixed, class-string<TypeInterface>}>
     */
    public static function valuesProvider(): array
    {
        return [
            'integer' => [5, IntegerType::class],
            'float' => [1.5, FloatType::class],
            'boolean' => [true, BooleanType::class],
            'array' => [[1], ArrayType::class],
            'object' => [new stdClass(), ObjectType::class],
            'a date' => [new DateTimeImmutable(), DatetimeType::class],
            'an integer as string' => ['42', IntegerType::class],
            'a negative integer as string' => ['-42', IntegerType::class],
            'an integer above the range' => ['99999999999999999999', TextType::class],
            'an integer below the range' => ['-99999999999999999999', TextType::class],
            'the largest integer as string' => [(string) PHP_INT_MAX, IntegerType::class],
            'the integer above the largest as string' => ['9223372036854775808', TextType::class],
            'the smallest integer as string' => [(string) PHP_INT_MIN, IntegerType::class],
            'the integer below the smallest as string' => ['-9223372036854775809', TextType::class],
            'an integer as string with a space before' => [' 42', IntegerType::class],
            'an integer as string with a space after' => ['42 ', IntegerType::class],
            'a decimal as string' => ['1.5', FloatType::class],
            'a negative decimal as string' => ['-1.5', FloatType::class],
            'an email' => ['a@b.cl', EmailType::class],
            'a text' => ['hello', TextType::class],
        ];
    }

    /**
     * @param class-string<TypeInterface> $expected
     */
    #[Test]
    #[DataProvider('valuesProvider')]
    public function shouldGuessTheTypeOfAValue(mixed $value, string $expected): void
    {
        $this->assertInstanceOf($expected, $this->resolver()->guess($value));
    }

    #[Test]
    public function shouldGuessTheTypeOfATextThatIsGivenAsText(): void
    {
        $this->assertInstanceOf(EmailType::class, $this->resolver()->guessStringType('a@b.cl'));
        $this->assertInstanceOf(TextType::class, $this->resolver()->guessStringType('hello'));
    }

    #[Test]
    public function shouldGuessTheTypeOfAnIntegerTextWithALineBreakAtTheEndWithoutFailing(): void
    {
        // PHP reads "5\n" as a number, so it is an integer.
        $this->assertInstanceOf(IntegerType::class, $this->resolver()->guess("5\n"));
        $this->assertInstanceOf(IntegerType::class, $this->resolver()->guess("-5\n"));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function bigIntegersWithSpacesProvider(): array
    {
        return [
            'a space before' => [' 99999999999999999999'],
            'a line break after' => ["99999999999999999999\n"],
            'a form feed before and a space after' => ["\f-99999999999999999999 "],
            'the largest integer plus one and a space after' => ['9223372036854775808 '],
        ];
    }

    #[Test]
    #[DataProvider('bigIntegersWithSpacesProvider')]
    public function shouldGuessAnIntegerOutOfRangeAsTextWhateverSpacesItHas(string $value): void
    {
        $this->assertInstanceOf(TextType::class, $this->resolver()->guess($value));
    }

    #[Test]
    public function shouldGuessAnIntegerInRangeWithSpacesAsAnInteger(): void
    {
        foreach ([' 42', '42 ', "\t-42\n", ' 9223372036854775807 ', "-9223372036854775808\f"] as $value) {
            $this->assertInstanceOf(IntegerType::class, $this->resolver()->guess($value), (string) json_encode($value));
        }
    }

    #[Test]
    public function shouldFailWithAValueThatHasNoType(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);

        $this->resolver()->guess(null);
    }
}
