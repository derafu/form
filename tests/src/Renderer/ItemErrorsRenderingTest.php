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
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Renderer\Widget\ChipsWidgetRenderer;
use Derafu\Form\Renderer\Widget\CollectionWidgetRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The errors of the items of a field: the widgets that render them next to
 * each item (a field of chips in each chip, a collection in each row) show them
 * there, and the others show them with the errors of the field.
 */
#[CoversClass(Form::class)]
#[CoversClass(FormRenderer::class)]
#[CoversClass(ChipsWidgetRenderer::class)]
#[CoversClass(CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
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
#[UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\NumericLimits::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RequiredField::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\ControlId::class)]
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
final class ItemErrorsRenderingTest extends TestCase
{
    /**
     * Draws the row of the field `field` of a form with the data and the
     * errors (by path) given.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $options
     * @param array<string, array<string>> $errors
     */
    private function row(array $property, array $options, mixed $value, array $errors): string
    {
        $control = ['type' => 'Control', 'scope' => '#/properties/field'];
        if ($options !== []) {
            $control['options'] = $options;
        }

        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['field' => $property]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [$control]],
        ])->withData(new FormData(['field' => $value]), $errors);

        $field = $form->getField('field');
        $this->assertNotNull($field);

        return html_entity_decode((new FormTestContainer())->getFormRenderer()->renderRow($field));
    }

    /**
     * The blocks of errors below a widget, with what they show.
     *
     * @return array<int, string>
     */
    private function errorBlocks(string $html): array
    {
        preg_match_all('#<div class="invalid-feedback d-block">(.*?)</div>#s', $html, $matches);

        return array_map(
            fn (string $block) => trim((string) preg_replace('#\s+#', ' ', strip_tags($block))),
            $matches[1]
        );
    }

    #[Test]
    public function aFieldOfChipsShowsTheErrorsOfEachChipInTheChip(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string']],
            ['type' => 'chips'],
            ['php', 'x'],
            ['field.1' => ['Too short.', 'Not a word.']]
        );

        $this->assertMatchesRegularExpression('#text-bg-secondary">\s*<span class="derafu-form-chip-text">php</span>#', $html);
        $this->assertMatchesRegularExpression('#text-bg-danger" title="Too short. Not a word.">\s*<span class="derafu-form-chip-text">x</span>#', $html);
        $this->assertMatchesRegularExpression('#<li>[^<]*<i [^>]*></i> <strong>x</strong>: Too short.</li>\s*<li>[^<]*<i [^>]*></i> <strong>x</strong>: Not a word.</li>#', $html);
        $this->assertStringContainsString('gap-1 is-invalid"', $html);
        $this->assertSame([], $this->errorBlocks($html));
        $this->assertStringNotContainsString('has-error', $html);
    }

    #[Test]
    public function aFieldOfChipsWithoutErrorsHasNoMarksOfErrors(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string']],
            ['type' => 'chips'],
            ['php'],
            []
        );

        $this->assertStringNotContainsString('text-bg-danger', $html);
        $this->assertStringNotContainsString('derafu-form-chips-errors', $html);
        $this->assertStringNotContainsString('is-invalid', $html);
    }

    #[Test]
    public function aFieldOfChipsShowsItsOwnErrorsBelowTheWidget(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string']],
            ['type' => 'chips'],
            ['php', 'x'],
            ['field' => ['Too many tags.'], 'field.1' => ['Too short.']]
        );

        $this->assertSame(['Too many tags.'], $this->errorBlocks($html));
        $this->assertStringContainsString('has-error', $html);
        $this->assertStringContainsString('<strong>x</strong>: Too short.', $html);
    }

    #[Test]
    public function aWidgetThatDoesNotShowTheItemsShowsTheirErrorsWithTheErrorsOfTheField(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['a', 'b', 'c']]],
            [],
            ['a', 'z', 'y'],
            ['field' => ['Pick at most one.'], 'field.1' => ['Not an option.'], 'field.2' => ['Not an option.']]
        );

        $this->assertSame(['Pick at most one. Not an option.'], $this->errorBlocks($html));
        $this->assertStringContainsString('has-error', $html);
    }

    #[Test]
    public function aWidgetThatDoesNotShowTheItemsHasTheMarksOfErrorsWithOnlyErrorsOfItems(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['a', 'b']]],
            [],
            ['z'],
            ['field.0' => ['Not an option.']]
        );

        $this->assertSame(['Not an option.'], $this->errorBlocks($html));
        $this->assertStringContainsString('has-error', $html);
    }

    #[Test]
    public function aCollectionOfObjectsShowsTheErrorsOfEachValueBelowItsWidget(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'qty' => ['type' => 'integer']]]],
            [],
            [['name' => 'a', 'qty' => 1], ['name' => 'b', 'qty' => 2]],
            ['field.1.qty' => ['Too many.']]
        );

        $this->assertMatchesRegularExpression('#name="field\[1\]\[qty\]" class="form-control is-invalid"[^>]*>\s*<div class="invalid-feedback d-block">#', $html);
        $this->assertDoesNotMatchRegularExpression('#name="field\[0\]\[qty\]" class="form-control is-invalid"#', $html);
        $this->assertSame(['Too many.'], $this->errorBlocks($html));
        $this->assertStringNotContainsString('has-error', $html);
    }

    #[Test]
    public function aCollectionOfObjectsShowsTheErrorsOfARowInTheRow(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]]],
            [],
            [['name' => 'a'], ['name' => 'b']],
            ['field.1' => ['Value must be an array.']]
        );

        $this->assertMatchesRegularExpression('#data-index="1">\s*<div class="col-12">\s*<ul class="list-unstyled mb-3 text-danger">\s*<li>[^<]*<i [^>]*></i> Value must be an array.</li>#', $html);
        $this->assertSame([], $this->errorBlocks($html));
    }

    #[Test]
    public function aCollectionOfTextsShowsTheErrorsOfEachTextBelowIt(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'string']],
            [],
            ['a', 'b'],
            ['field.1' => ['Too short.']]
        );

        $this->assertMatchesRegularExpression('#name="field\[1\]" class="form-control is-invalid"[^>]*>\s*<div class="invalid-feedback d-block">#', $html);
        $this->assertSame(['Too short.'], $this->errorBlocks($html));
    }

    #[Test]
    public function aCollectionOfObjectsWithoutPropertiesShowsTheErrorsOfEachObjectBelowIt(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object']],
            [],
            [['a' => 1], '{"b":'],
            ['field.1' => ['Invalid JSON.']]
        );

        $this->assertMatchesRegularExpression('#name="field\[1\]" class="form-control is-invalid"[^>]*>\s*<div class="invalid-feedback d-block">#', $html);
        $this->assertSame(['Invalid JSON.'], $this->errorBlocks($html));
    }

    #[Test]
    public function aCollectionInARowShowsTheErrorsOfItsItemsOnlyInItsRows(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['words' => ['type' => 'array', 'items' => ['type' => 'string']]]]],
            [],
            [['words' => ['a', 'b']]],
            ['field.0.words.1' => ['Bad word.']]
        );

        $this->assertMatchesRegularExpression('#name="field\[0\]\[words\]\[1\]" class="form-control is-invalid"#', $html);
        $this->assertSame(['Bad word.'], $this->errorBlocks($html));
    }

    #[Test]
    public function aCollectionOfListsShowsTheErrorsOfTheItemsOfEachListInItsRow(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'array', 'items' => ['type' => 'string']]],
            [],
            [['a', 'b'], ['c']],
            ['field.0.1' => ['Bad word.']]
        );

        $this->assertMatchesRegularExpression('#name="field\[0\]\[1\]" class="form-control is-invalid"#', $html);
        $this->assertDoesNotMatchRegularExpression('#name="field\[0\]\[0\]" class="form-control is-invalid"#', $html);
        $this->assertSame(['Bad word.'], $this->errorBlocks($html));
    }

    #[Test]
    public function aCollectionOfBlocksShowsTheErrorsOfARowBeforeItsFields(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]]],
            ['detail' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]]],
            ]],
            [['name' => 'a'], ['name' => 'b']],
            ['field.1' => ['Value must be an array.']]
        );

        $this->assertSame(1, substr_count($html, 'Value must be an array.'));
        $this->assertMatchesRegularExpression('#data-index="1">.*?Value must be an array\..*?name="field\[1\]\[name\]"#s', $html);
    }

    #[Test]
    public function theErrorsOfAValueOfACollectionAreClosedInItsCell(): void
    {
        $html = $this->row(
            ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]]],
            [],
            [['name' => 'a']],
            ['field.0.name' => ['Too short.']]
        );

        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'));
    }

    #[Test]
    public function theErrorsOfAFieldWhoseNameStartsWithTheNameOfAnotherAreNotItsItemErrors(): void
    {
        $form = Form::fromArray([
            'schema' => ['type' => 'object', 'properties' => [
                'tag' => ['type' => 'array', 'items' => ['type' => 'string']],
                'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
            ]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [
                ['type' => 'Control', 'scope' => '#/properties/tag'],
                ['type' => 'Control', 'scope' => '#/properties/tags'],
            ]],
        ])->withData(new FormData(['tag' => ['a'], 'tags' => ['b']]), ['tag' => ['Bad.'], 'tags.0' => ['Bad tag.']]);

        $this->assertSame([], $form->getField('tag')?->getItemErrors());
        $this->assertSame(['0' => ['Bad tag.']], $form->getField('tags')?->getItemErrors());
    }
}
