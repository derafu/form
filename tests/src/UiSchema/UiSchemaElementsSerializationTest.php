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

use Derafu\Form\UiSchema\Categorization;
use Derafu\Form\UiSchema\Category;
use Derafu\Form\UiSchema\ConditionSchema;
use Derafu\Form\UiSchema\Group;
use Derafu\Form\UiSchema\HorizontalLayout;
use Derafu\Form\UiSchema\UiSchemaCondition;
use Derafu\Form\UiSchema\VerticalLayout;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The elements that hold other elements give back the definition that they were
 * read from, with their type, their label and their elements as arrays.
 */
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[CoversClass(Group::class)]
#[CoversClass(Category::class)]
#[CoversClass(Categorization::class)]
#[CoversClass(HorizontalLayout::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(UiSchemaCondition::class)]
#[CoversClass(ConditionSchema::class)]
final class UiSchemaElementsSerializationTest extends TestCase
{
    private const CONTROL = ['type' => 'Control', 'scope' => '#/properties/a'];

    /**
     * @return array<string, array{class-string, array<string, mixed>}>
     */
    public static function provideElements(): array
    {
        $category = ['type' => 'Category', 'label' => 'Tab', 'elements' => [self::CONTROL, self::CONTROL]];

        return [
            'a group' => [Group::class, ['type' => 'Group', 'label' => 'Group', 'elements' => [self::CONTROL, self::CONTROL]]],
            'a category' => [Category::class, $category],
            'a categorization' => [Categorization::class, ['type' => 'Categorization', 'elements' => [$category, $category]]],
            'a horizontal layout' => [HorizontalLayout::class, ['type' => 'HorizontalLayout', 'elements' => [self::CONTROL, self::CONTROL]]],
            'a vertical layout' => [VerticalLayout::class, ['type' => 'VerticalLayout', 'elements' => [self::CONTROL, self::CONTROL]]],
        ];
    }

    /**
     * @param class-string<Group|Category|Categorization|HorizontalLayout|VerticalLayout> $class
     * @param array<string, mixed> $definition
     */
    #[Test]
    #[DataProvider('provideElements')]
    public function shouldGiveBackTheDefinitionThatWasRead(string $class, array $definition): void
    {
        $element = $class::fromArray($definition);

        $this->assertSame($definition, $element->toArray());
        $this->assertSame($definition, $element->jsonSerialize());
    }

    #[Test]
    public function shouldKeepEveryElementOfACategory(): void
    {
        $category = Category::fromArray(['label' => 'Tab', 'elements' => [self::CONTROL, ['type' => 'Control', 'scope' => '#/properties/b']]]);

        $this->assertCount(2, $category->getElements());
    }

    #[Test]
    public function shouldGiveBackTheConditionThatWasRead(): void
    {
        $definition = ['scope' => '#/properties/a', 'schema' => ['const' => 'x']];

        $condition = UiSchemaCondition::fromArray($definition);

        $this->assertSame($definition, $condition->toArray());
        $this->assertSame($definition, $condition->jsonSerialize());
        $this->assertSame($definition, json_decode($condition->toJson(), true));
    }
}
