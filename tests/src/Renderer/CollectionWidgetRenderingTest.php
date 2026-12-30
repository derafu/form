<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Renderer;

use Derafu\Form\Data\FormData;
use Derafu\Form\Form;
use Derafu\Form\Renderer\Widget\CollectionWidgetRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Translation\TranslatorFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Twig\Error\RuntimeError;

/**
 * A collection of rows: a table of widgets when the detail has only controls, and
 * a block with the sub-form of each row when it has layouts inside.
 */
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[CoversClass(CollectionWidgetRenderer::class)]
#[UsesClass(InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\ChainElementRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\ChainWidgetRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\ControlRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\VerticalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\FormExtensionProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\NumericLimits::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RequiredField::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\ControlId::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\CategorizationRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RuleOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Translation\FormTranslationResourceProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class CollectionWidgetRenderingTest extends TestCase
{
    private const ITEMS = [
        'type' => 'object',
        'properties' => [
            'name' => ['type' => 'string', 'title' => 'Item name'],
            'qty' => ['type' => 'integer'],
        ],
    ];

    /**
     * Draws a form of one field `lines`, a collection.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     * @param array<string, mixed> $data
     */
    private function html(array $property, array $control = [], array $data = []): string
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['lines' => ['type' => 'array'] + $property]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/lines'] + $control],
            ],
        ])->withData(new FormData($data));

        return html_entity_decode((new FormTestContainer())->getFormRenderer()->render($form));
    }

    #[Test]
    public function shouldDrawATableWithAColumnForEachPropertyOfTheItems(): void
    {
        $html = $this->html(
            ['items' => self::ITEMS],
            [],
            ['lines' => [['name' => 'Pen', 'qty' => 3], ['name' => 'Ink', 'qty' => 5]]]
        );

        $this->assertStringContainsString('data-collection="lines"', $html);
        $this->assertStringContainsString('data-count="2"', $html);
        $this->assertSame(1, preg_match('~<div class="row g-2 mb-1">(.*?)<div class="col-auto"~s', $html, $headers));
        $this->assertSame(
            ['Item name', 'Qty'],
            array_map('trim', array_map('strip_tags', preg_split('~(?<=</div>)~', trim($headers[1] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []))
        );
        $this->assertMatchesRegularExpression('~<input[^>]*name="lines\[0\]\[name\]"[^>]*value="Pen"~', $html);
        $this->assertMatchesRegularExpression('~<input[^>]*name="lines\[1\]\[qty\]"[^>]*value="5"~', $html);
        $this->assertMatchesRegularExpression('~data-index="0"~', $html);
        $this->assertMatchesRegularExpression('~data-index="1"~', $html);
    }

    #[Test]
    public function shouldDrawTheCellsOfATableAsWidgetsWithoutLabels(): void
    {
        $html = $this->html(['items' => self::ITEMS], [], ['lines' => [['name' => 'Pen', 'qty' => 3]]]);

        preg_match('~<div class="derafu-form-collection-rows".*?</template>~s', $html, $rows);
        $this->assertStringNotContainsString('<label', $rows[0] ?? '');
        $this->assertStringContainsString('<input', $rows[0] ?? '');
    }

    #[Test]
    public function shouldGiveTheTemplateOfARowAnIndexThatTheScriptReplaces(): void
    {
        $html = $this->html(['items' => self::ITEMS]);

        $this->assertStringContainsString('data-count="0"', $html);
        $this->assertSame(1, preg_match('~<template id="lines_template">(.*?)</template>~s', $html, $template));
        $row = $template[1] ?? '';
        $this->assertStringContainsString('data-index="__INDEX__"', $row);
        $this->assertStringContainsString('name="lines[__INDEX__][name]"', $row);
        $this->assertStringContainsString('name="lines[__INDEX__][qty]"', $row);
    }

    #[Test]
    public function shouldDrawTheLimitsOfTheRowsAndTheButtonsOnlyIfTheSizeIsNotFixed(): void
    {
        $html = $this->html(['items' => self::ITEMS, 'minItems' => 1, 'maxItems' => 3]);
        $this->assertStringContainsString('data-min-items="1"', $html);
        $this->assertStringContainsString('data-max-items="3"', $html);
        $this->assertStringContainsString('derafu-form-collection-add', $html);
        $this->assertStringContainsString('derafu-form-collection-remove', $html);

        $fixed = $this->html(['items' => self::ITEMS, 'minItems' => 2, 'maxItems' => 2], [], ['lines' => [['name' => 'a'], ['name' => 'b']]]);
        $this->assertStringContainsString('data-min-items="2"', $fixed);
        $this->assertStringNotContainsString('derafu-form-collection-add', $fixed);
        $this->assertStringNotContainsString('derafu-form-collection-remove', $fixed);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideCollections(): array
    {
        return [
            'a table' => [[]],
            'blocks' => [['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]]],
            ]]]],
        ];
    }

    /**
     * The names of the buttons that add and remove rows, with their titles.
     *
     * @return array{add: list<string>, remove: list<string>}
     */
    private function buttonNames(string $html): array
    {
        $names = ['add' => [], 'remove' => []];
        preg_match_all('~<button[^>]*class="derafu-form-collection-(add|remove)[^"]*"[^>]*>~', $html, $buttons, PREG_SET_ORDER);
        foreach ($buttons as $button) {
            preg_match('~ aria-label="([^"]*)"~', $button[0], $label);
            preg_match('~ title="([^"]*)"~', $button[0], $title);
            $names[$button[1] === 'add' ? 'add' : 'remove'][] = ($label[1] ?? '') . '|' . ($title[1] ?? '');
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideCollections')]
    public function shouldNameTheButtonsThatAddAndRemoveRows(array $control): void
    {
        $html = $this->html(['items' => self::ITEMS], $control, ['lines' => [['name' => 'Pen'], ['name' => 'Ink']]]);

        $this->assertSame(
            ['add' => ['Add row|Add row'], 'remove' => array_fill(0, 3, 'Remove row|Remove row')],
            $this->buttonNames($html)
        );
    }

    #[Test]
    public function shouldNameTheButtonsOfTheRowsInTheLanguageOfTheTranslator(): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['lines' => ['type' => 'array', 'items' => self::ITEMS]]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/lines']]],
        ]);
        $field = $form->getField('lines');
        $this->assertNotNull($field);
        $renderer = new CollectionWidgetRenderer(
            TranslatorFactory::create('en', [], [new FormTranslationResourceProvider()]),
            'es'
        );

        $html = $renderer->render($field, ['renderer' => (new FormTestContainer())->getFormRenderer()]);

        $this->assertSame(['add' => ['Agregar fila|Agregar fila'], 'remove' => ['Quitar fila|Quitar fila']], $this->buttonNames($html));
    }

    #[Test]
    public function shouldDrawTheColumnsThatTheDetailSaysInItsOrder(): void
    {
        $html = $this->html(
            ['items' => self::ITEMS],
            ['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/qty']],
            ]]],
            ['lines' => [['name' => 'Pen', 'qty' => 3]]]
        );

        $this->assertStringContainsString('name="lines[0][qty]"', $html);
        $this->assertStringNotContainsString('name="lines[0][name]"', $html);
        $this->assertStringContainsString('>Qty</div>', $html);
        $this->assertStringNotContainsString('Item name', $html);
    }

    #[Test]
    public function shouldRefuseAColumnOfAPropertyThatTheSchemaDoesNotHave(): void
    {
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('Field with property name "note" not found in form.');

        $this->html(
            ['items' => self::ITEMS],
            ['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/note']],
            ]]]
        );
    }

    #[Test]
    public function shouldRefuseAColumnWhenTheItemsAreNotAnObject(): void
    {
        $this->expectException(RuntimeError::class);
        $this->expectExceptionMessage('Field with property name "name" not found in form.');

        $this->html(
            ['items' => ['type' => 'string']],
            ['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/name']],
            ]]]
        );
    }

    #[Test]
    public function shouldDrawATableWithoutColumnsForItemsThatAreNotAnObject(): void
    {
        $html = $this->html(['items' => ['type' => 'string']]);

        $this->assertStringContainsString('data-collection="lines"', $html);
        $this->assertStringContainsString('derafu-form-collection-rows', $html);
        $this->assertStringNotContainsString('<div class="row g-2 mb-1">', $html);
    }

    /**
     * A collection draws each item with the schema of the items: an array
     * without items has none, so it can not be drawn as a collection (it is
     * drawn as a text with its JSON when the control does not ask for one).
     */
    #[Test]
    public function shouldRefuseACollectionOfAnArrayWithoutItems(): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['lines' => ['type' => 'array']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/lines', 'options' => ['widget' => 'collection']]],
            ],
        ]);
        $field = $form->getField('lines');
        $this->assertNotNull($field);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The collection "lines" needs the schema of its items: the array has no "items".');

        (new FormTestContainer())->getFormRenderer()->renderWidget($field);
    }

    #[Test]
    public function shouldDrawEachItemThatIsNotAnObjectWithTheWidgetOfItsSchema(): void
    {
        $html = $this->html(['items' => ['type' => 'integer', 'minimum' => 1]], [], ['lines' => [3]]);

        $this->assertMatchesRegularExpression('~<input type="number"[^>]*name="lines\[0\]"[^>]*value="3"[^>]*min="1"~', $html);
    }

    #[Test]
    public function shouldDrawTheTitleOfTheItemsThatAreNotAnObjectAsTheHeaderOfTheRows(): void
    {
        $html = $this->html(['items' => ['type' => 'integer', 'title' => 'Amount']], [], ['lines' => [3]]);

        $this->assertMatchesRegularExpression('~<div class="row g-2 mb-1">\s*<div class="col fw-semibold small text-muted">Amount</div>~', $html);
    }

    #[Test]
    public function shouldDrawAnItemThatIsAnObjectWithoutPropertiesAsATextWithItsJson(): void
    {
        $html = $this->html(['items' => ['type' => 'object']], [], ['lines' => [['a' => 1], ['b' => [2]]]]);

        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[0\]"[^>]*value="\{"a":1\}"~', $html);
        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[1\]"[^>]*value="\{"b":\[2\]\}"~', $html);
        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[__INDEX__\]"~', $html);
    }

    #[Test]
    public function shouldKeepTheTextOfAnItemThatIsAnObjectWithoutPropertiesThatIsNotJson(): void
    {
        $html = $this->html(['items' => ['type' => 'object']], [], ['lines' => ['{"a":']]);

        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[0\]"[^>]*value="\{"a":"~', $html);
    }

    #[Test]
    public function shouldDrawAPropertyOfARowThatIsAnArrayWithoutItemsAsATextWithItsJson(): void
    {
        $html = $this->html(
            ['items' => ['type' => 'object', 'properties' => ['list' => ['type' => 'array']]]],
            [],
            ['lines' => [['list' => ['x', ['a' => 1]]]]]
        );

        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[0\]\[list\]"[^>]*value="\["x",\{"a":1\}\]"~', $html);
        $this->assertSame(1, substr_count($html, 'data-collection='));
    }

    #[Test]
    public function shouldDrawAnItemThatIsAnArrayWithoutItemsAsATextWithItsJson(): void
    {
        $html = $this->html(['items' => ['type' => 'array']], [], ['lines' => [['x'], [1, 2]]]);

        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[0\]"[^>]*value="\["x"\]"~', $html);
        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[1\]"[^>]*value="\[1,2\]"~', $html);
        $this->assertMatchesRegularExpression('~<input type="text"[^>]*name="lines\[__INDEX__\]"~', $html);
    }

    #[Test]
    public function shouldDrawABlockWithTheSubFormOfEachRowWhenTheDetailHasLayouts(): void
    {
        $html = $this->html(
            ['items' => self::ITEMS],
            ['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [[
                    'type' => 'VerticalLayout',
                    'elements' => [
                        ['type' => 'Control', 'scope' => '#/properties/name'],
                        ['type' => 'Control', 'scope' => '#/properties/qty'],
                    ],
                ]],
            ]]],
            ['lines' => [['name' => 'Pen', 'qty' => 3]]]
        );

        $this->assertStringContainsString('border rounded p-3', $html);
        $this->assertStringNotContainsString('<div class="row g-2 mb-1">', $html);
        $this->assertMatchesRegularExpression('~<input[^>]*name="lines\[0\]\[name\]"[^>]*value="Pen"~', $html);
        $this->assertMatchesRegularExpression('~<input[^>]*name="lines\[0\]\[qty\]"[^>]*value="3"~', $html);
        $this->assertStringContainsString('name="lines[__INDEX__][name]"', $html);
        $this->assertStringNotContainsString('form-floating', $html);
        $this->assertStringContainsString('<label', $html);
    }

    #[Test]
    public function shouldReadTheRowOfABlockThatComesAsJson(): void
    {
        $html = $this->html(
            ['items' => self::ITEMS],
            ['options' => ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]]],
            ]]],
            ['lines' => ['{"name":"Pen"}', 'not json', 5]]
        );

        $this->assertMatchesRegularExpression('~<input[^>]*name="lines\[0\]\[name\]"[^>]*value="Pen"~', $html);
        // Three rows, and the template.
        $this->assertSame(4, substr_count($html, 'data-index="'));
    }
}
