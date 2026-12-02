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

use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Schema\ArraySchema;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\ObjectSchemaTrait;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\Widget\Widget;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * How a schema finds a property by a pointer or by a path, where the names of
 * the definitions come from, what the setters do when they get no argument, and
 * which widgets can have a floating label.
 */
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[CoversClass(FormSchema::class)]
#[CoversClass(StringSchema::class)]
#[CoversClass(ArraySchema::class)]
#[CoversClass(AbstractPropertySchema::class)]
#[CoversTrait(ObjectSchemaTrait::class)]
#[CoversClass(Control::class)]
#[CoversClass(Widget::class)]
final class SchemaNavigationTest extends TestCase
{
    private function schema(): FormSchema
    {
        return FormSchema::fromArray([
            'type' => 'object',
            'properties' => [
                'a' => [
                    'type' => 'object',
                    'properties' => ['b' => ['type' => 'string', 'title' => 'Deep']],
                ],
                'c' => ['type' => 'string', 'title' => 'Top'],
            ],
        ]);
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideNames(): array
    {
        return [
            'a pointer to a property' => ['#/properties/c', 'Top'],
            'a pointer to a property inside another' => ['#/properties/a/properties/b', 'Deep'],
            'a name' => ['c', 'Top'],
            'a path' => ['a.b', 'Deep'],
            'a path through a property that is not an object' => ['c.b', null],
            'a property that is not there' => ['x', null],
            'a path to a property that is not there' => ['a.x', null],
            'a pointer after something else' => ['x#/properties/c', null],
            'a pointer before another line' => ["#/properties/c\nmore", null],
        ];
    }

    #[Test]
    #[DataProvider('provideNames')]
    public function shouldFindThePropertyThatTheNameSays(string $name, ?string $title): void
    {
        $property = $this->schema()->getProperty($name);

        $this->assertSame($title, $property?->getTitle());
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideScopes(): array
    {
        return [
            'a pointer' => ['#/properties/c', 'c'],
            'a pointer inside another' => ['#/properties/a/properties/b', 'a/properties/b'],
            'something before the pointer' => ['x#/properties/c', null],
            'a line after the pointer' => ["#/properties/c\nmore", null],
        ];
    }

    #[Test]
    #[DataProvider('provideScopes')]
    public function shouldGiveThePathOfTheScopeOfAControl(string $scope, ?string $path): void
    {
        $control = Control::fromArray(['scope' => $scope]);

        if ($path === null) {
            $this->expectException(TranslatableInvalidArgumentException::class);
            $this->expectExceptionMessage('Invalid scope format');
        }

        $this->assertSame($path, $control->getPropertyPath());
    }

    #[Test]
    public function shouldNameTheDefinitionsAfterTheirKeys(): void
    {
        $schema = FormSchema::fromArray([
            'type' => 'object',
            '$defs' => ['item' => ['type' => 'integer']],
            'definitions' => ['legacy' => ['type' => 'boolean']],
        ]);

        $definitions = $schema->getDefinitions();

        $this->assertSame(['item', 'legacy'], array_keys($definitions));
        $this->assertSame('item', $definitions['item']->getName());
        $this->assertSame('legacy', $definitions['legacy']->getName());
        $this->assertSame('integer', $definitions['item']->getType());
        $this->assertSame('boolean', $definitions['legacy']->getType());
    }

    #[Test]
    public function shouldTurnOnWhatTheSettersTurnOnWhenTheyGetNoArgument(): void
    {
        $text = (new StringSchema('a'))->setReadOnly()->setWriteOnly()->setDeprecated();
        $this->assertTrue($text->isReadOnly());
        $this->assertTrue($text->isWriteOnly());
        $this->assertTrue($text->isDeprecated());

        $this->assertTrue((new ArraySchema('a'))->setUniqueItems()->needUniqueItems());
        $this->assertTrue($this->schema()->setAdditionalProperties()->getAdditionalProperties());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideWidgets(): array
    {
        return [
            'text' => ['text', true],
            'select' => ['select', true],
            'collection' => ['collection', false],
            'checkboxes' => ['checkboxes', false],
            'radio' => ['radio', false],
            'checkbox' => ['checkbox', false],
        ];
    }

    #[Test]
    #[DataProvider('provideWidgets')]
    public function shouldSayWhichWidgetsCanHaveAFloatingLabel(string $type, bool $floats): void
    {
        $this->assertSame($floats, (new Widget($type))->supportsFloatingLabel());
    }
}
