<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm;

use Derafu\Form\Data\FormData;
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\Form\Renderer\WidgetRendererProvider;
use Derafu\Form\Schema\BooleanSchema;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\Translation\FormTexts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Small pieces with their own contract: setting a value by a path, the boolean
 * that must be checked, the renderers that the package provides and the texts
 * of the cascades.
 */
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[CoversClass(FormData::class)]
#[CoversClass(RequiredField::class)]
#[CoversClass(WidgetRendererProvider::class)]
#[CoversClass(FormTexts::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class SmallPiecesTest extends TestCase
{
    #[Test]
    public function shouldSetAValueByItsPathKeepingWhatIsAlreadyThere(): void
    {
        $data = new FormData(['a' => ['b' => 1]]);

        $data->set('a.c', 2);
        $data->set('x.y.z', 3);

        $this->assertSame(['a' => ['b' => 1, 'c' => 2], 'x' => ['y' => ['z' => 3]]], $data->toArray());
    }

    /**
     * @return array<string, array{class-string<BooleanSchema|StringSchema>, array<string, mixed>, bool}>
     */
    public static function provideSchemas(): array
    {
        return [
            'a boolean that is true' => [BooleanSchema::class, ['const' => true], true],
            'a boolean that can only be true' => [BooleanSchema::class, ['enum' => [true]], true],
            'a boolean that is false' => [BooleanSchema::class, ['const' => false], false],
            'a boolean that can be both' => [BooleanSchema::class, ['enum' => [true, false]], false],
            'a boolean without limits' => [BooleanSchema::class, [], false],
            'a text' => [StringSchema::class, ['const' => true], false],
        ];
    }

    /**
     * @param class-string<BooleanSchema|StringSchema> $class
     * @param array<string, mixed> $definition
     */
    #[Test]
    #[DataProvider('provideSchemas')]
    public function shouldTellWhichBooleansMustBeChecked(string $class, array $definition, bool $expected): void
    {
        $property = $class::fromArray(['name' => 'a'] + $definition);

        $this->assertSame($expected, RequiredField::mustBeChecked($property));
    }

    #[Test]
    public function shouldProvideTheRendererOfTheTextAndOfTheOtherInputs(): void
    {
        $renderers = (new WidgetRendererProvider())->getRenderers();

        $this->assertInstanceOf(InputWidgetRenderer::class, $renderers['text']);
        $this->assertSame(
            ['text', 'button', 'color', 'checkbox', 'date', 'datetime', 'email', 'file', 'hidden', 'image', 'month', 'number', 'password', 'range', 'reset', 'search', 'submit', 'tel', 'time', 'url', 'week', 'textarea', 'checkboxes', 'collection', 'select', 'radio', 'slider', 'chips'],
            array_keys($renderers)
        );
    }

    #[Test]
    public function shouldMapACascadeThatHasAUrlWithoutAnyWarning(): void
    {
        $definition = [
            'schema' => ['type' => 'object'],
            'uischema' => ['type' => 'Control', 'scope' => '#/properties/a', 'options' => ['cascade' => ['url' => '/cities']]],
        ];

        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $mapped = (new FormTexts())->map($definition, static fn (string $text): string => strtoupper($text));
        } finally {
            restore_error_handler();
        }

        $this->assertSame($definition, $mapped);
        $this->assertSame([], $warnings);
    }
}
