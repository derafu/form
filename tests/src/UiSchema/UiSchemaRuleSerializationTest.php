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

use Derafu\Form\UiSchema\UiSchemaCompositeCondition;
use Derafu\Form\UiSchema\UiSchemaCondition;
use Derafu\Form\UiSchema\UiSchemaRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A rule gives back the definition that it was read from: a condition that was
 * written alone comes back alone, and a composite one comes back with its type and
 * its conditions, even if it has only one.
 */
#[CoversClass(UiSchemaRule::class)]
#[CoversClass(UiSchemaCompositeCondition::class)]
#[UsesClass(UiSchemaCondition::class)]
#[UsesClass(\Derafu\Form\UiSchema\ConditionSchema::class)]
final class UiSchemaRuleSerializationTest extends TestCase
{
    private const FIRST = ['scope' => '#/properties/a', 'schema' => ['const' => 'x']];

    private const SECOND = ['scope' => '#/properties/b', 'schema' => ['enum' => ['y', 'z']]];

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideDefinitions(): array
    {
        return [
            'a condition that is written alone' => [
                ['effect' => 'SHOW', 'condition' => self::FIRST],
            ],
            'an AND of two conditions' => [
                ['effect' => 'HIDE', 'condition' => ['type' => 'AND', 'conditions' => [self::FIRST, self::SECOND]]],
            ],
            'an OR of one condition' => [
                ['effect' => 'SHOW', 'condition' => ['type' => 'OR', 'conditions' => [self::FIRST]]],
            ],
            'an AND of one condition that is composite' => [
                [
                    'effect' => 'SHOW',
                    'condition' => ['type' => 'AND', 'conditions' => [
                        ['type' => 'OR', 'conditions' => [self::FIRST, self::SECOND]],
                    ]],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $definition
     */
    #[Test]
    #[DataProvider('provideDefinitions')]
    public function shouldGiveBackTheDefinitionThatWasRead(array $definition): void
    {
        $rule = UiSchemaRule::fromArray($definition);

        $this->assertSame($definition, $rule->toArray());
        $this->assertSame($definition, $rule->jsonSerialize());
        $this->assertSame($definition, json_decode($rule->toJson(), true));
    }
}
