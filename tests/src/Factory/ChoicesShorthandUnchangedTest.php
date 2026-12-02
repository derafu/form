<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Factory;

use Derafu\Form\Factory\ChoicesShorthand;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What the shorthand of the choices leaves as it is: the schemas and the UI
 * schemas that have nothing to promote, and the elements that are not controls.
 */
#[CoversClass(ChoicesShorthand::class)]
final class ChoicesShorthandUnchangedTest extends TestCase
{
    private const PROPERTIES = ['name' => ['type' => 'string'], 'lines' => ['type' => 'array', 'items' => ['type' => 'string']]];

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $uischema
     */
    private function assertUnchanged(array $schema, array $uischema): void
    {
        $this->assertSame([$schema, $uischema], (new ChoicesShorthand())->apply($schema, $uischema));
    }

    #[Test]
    public function shouldLeaveAUiSchemaWithoutElementsAsItIs(): void
    {
        $this->assertUnchanged(['type' => 'object', 'properties' => self::PROPERTIES], ['type' => 'VerticalLayout']);
    }

    #[Test]
    public function shouldLeaveASchemaWithoutPropertiesAsItIs(): void
    {
        $this->assertUnchanged(
            ['type' => 'object'],
            ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]]
        );
    }

    #[Test]
    public function shouldLeaveTheChoicesOfAnElementThatIsNotAControl(): void
    {
        $this->assertUnchanged(
            ['type' => 'object', 'properties' => self::PROPERTIES],
            [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Group', 'label' => 'G', 'options' => ['choices' => ['a' => 'A']], 'elements' => []]],
            ]
        );
    }

    #[Test]
    public function shouldLeaveAControlWithOptionsButWithoutChoices(): void
    {
        $this->assertUnchanged(
            ['type' => 'object', 'properties' => self::PROPERTIES],
            ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name', 'options' => ['placeholder' => 'x']]]]
        );
    }

    #[Test]
    public function shouldLeaveAControlWhoseDetailHasNoElements(): void
    {
        $this->assertUnchanged(
            ['type' => 'object', 'properties' => ['lines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['x' => ['type' => 'string']]]]]],
            [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/lines', 'options' => ['detail' => ['type' => 'VerticalLayout']]]],
            ]
        );
    }

    #[Test]
    public function shouldLeaveAControlWhoseItemsAreNotAnObject(): void
    {
        $this->assertUnchanged(
            ['type' => 'object', 'properties' => self::PROPERTIES],
            [
                'type' => 'VerticalLayout',
                'elements' => [[
                    'type' => 'Control',
                    'scope' => '#/properties/lines',
                    'options' => ['detail' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/x']]]],
                ]],
            ]
        );
    }

    #[Test]
    public function shouldWriteTheTitlesOfTheChoicesAsText(): void
    {
        [$schema] = (new ChoicesShorthand())->apply(
            ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]],
            ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name', 'options' => ['choices' => ['a' => 5, 'b' => true]]]]]
        );

        $this->assertSame(
            [
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string', 'oneOf' => [['const' => 'a', 'title' => '5'], ['const' => 'b', 'title' => '1']]],
                ],
            ],
            $schema
        );
    }
}
