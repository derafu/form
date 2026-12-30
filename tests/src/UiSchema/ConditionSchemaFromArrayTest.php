<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\UiSchema;

use Derafu\Array\Exception\ArrayException;
use Derafu\Form\UiSchema\ConditionSchema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The schema of a condition of a rule is a JSON Schema: each keyword has the
 * type that the standard gives it, and a keyword of another type is an error
 * of the definition that names the keyword, not a value that is converted.
 */
#[CoversClass(ConditionSchema::class)]
final class ConditionSchemaFromArrayTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function provideKeywordsOfAnotherType(): array
    {
        return [
            'an enum that is a text' => [['enum' => 'a'], 'enum'],
            'an enum that is null' => [['enum' => null], 'enum'],
            'an enum that is not a list' => [['enum' => ['x' => 'a']], 'enum'],
            'a contains that is a text' => [['contains' => 'a'], 'contains'],
            'a not that is a number' => [['not' => 1], 'not'],
            'a minimum that is a text' => [['minimum' => '5'], 'minimum'],
            'a maximum that is a boolean' => [['maximum' => true], 'maximum'],
            'an exclusive minimum that is an array' => [['exclusiveMinimum' => [1]], 'exclusiveMinimum'],
            'an exclusive maximum that is a text' => [['exclusiveMaximum' => '9'], 'exclusiveMaximum'],
            'a pattern that is an array' => [['pattern' => ['^a']], 'pattern'],
            'a pattern that is a number' => [['pattern' => 1], 'pattern'],
            'a keyword of a nested schema' => [['not' => ['enum' => 'a']], 'enum'],
        ];
    }

    /**
     * @param array<string, mixed> $definition
     */
    #[Test]
    #[DataProvider('provideKeywordsOfAnotherType')]
    public function shouldRejectAKeywordOfAnotherType(array $definition, string $keyword): void
    {
        $this->expectException(ArrayException::class);
        $this->expectExceptionMessageMatches('/"' . $keyword . '(\.[^"]*)?"/');

        ConditionSchema::fromArray($definition);
    }

    #[Test]
    public function shouldReadEveryKeywordOfItsType(): void
    {
        $definition = [
            'const' => null,
            'enum' => ['a', 1],
            'contains' => [],
            'not' => ['const' => 'b'],
            'minimum' => 1,
            'maximum' => 9.5,
            'exclusiveMinimum' => 0,
            'exclusiveMaximum' => 10,
            'pattern' => '^a',
        ];

        $this->assertSame($definition, ConditionSchema::fromArray($definition)->toArray());
    }
}
