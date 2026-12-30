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

use Derafu\Form\Form;
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Renderer\Widget\ChipsWidgetRenderer;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Translation\TranslatorFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * A field of chips: the input where the texts are written, which asks for a
 * value only while there is no chip.
 */
#[UsesClass(Form::class)]
#[UsesClass(FormRenderer::class)]
#[CoversClass(ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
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
#[UsesClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Translation\FormTranslationResourceProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class ChipsWidgetRenderingTest extends TestCase
{
    /**
     * Draws the widget of the field `tags`, a field of chips.
     *
     * @param array<string, mixed> $form
     * @param array<string, mixed> $options
     */
    private function widget(bool $required, mixed $value, array $form = [], array $options = []): string
    {
        $field = $this->form($required, $form)->getField('tags');
        $this->assertNotNull($field);
        if ($value !== null) {
            $field->setData($value);
        }

        return (new FormTestContainer())->getFormRenderer()->renderWidget($field, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function form(bool $required, array $options = []): Form
    {
        return Form::fromArray([
            'options' => ['csrf_protection' => false] + $options,
            'schema' => [
                'type' => 'object',
                'properties' => ['tags' => ['type' => 'array', 'items' => ['type' => 'string']]],
                'required' => $required ? ['tags'] : [],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/tags', 'options' => ['type' => 'chips']]],
            ],
        ]);
    }

    /**
     * The tag of the input where the texts are written.
     */
    private function input(string $html): string
    {
        if (preg_match('#<input type="text"[^>]*>#', $html, $matches) !== 1) {
            $this->fail('The widget has no input where the texts are written.');
        }

        return html_entity_decode($matches[0]);
    }

    #[Test]
    public function aRequiredFieldWithoutChipsAsksTheBrowserForAChip(): void
    {
        $html = $this->widget(true, null);

        $this->assertStringContainsString(' required="required"', $this->input($html));
        $this->assertStringNotContainsString('aria-required', $this->input($html));
        $this->assertStringContainsString('data-required="1"', $html);
    }

    #[Test]
    public function aRequiredFieldWithChipsOnlyAnnouncesThatItIsRequired(): void
    {
        $html = $this->widget(true, ['php']);

        $this->assertStringNotContainsString(' required=', $this->input($html));
        $this->assertStringContainsString(' aria-required="true"', $this->input($html));
        $this->assertStringContainsString('data-required="1"', $html);
    }

    #[Test]
    public function aRequiredFieldThatTheBrowserDoesNotValidateOnlyAnnouncesThatItIsRequired(): void
    {
        $html = $this->widget(true, null, ['native_required' => false]);

        $this->assertStringNotContainsString(' required=', $this->input($html));
        $this->assertStringContainsString(' aria-required="true"', $this->input($html));
        $this->assertStringContainsString('data-required="0"', $html);
    }

    #[Test]
    public function aFieldThatIsNotRequiredDoesNotSayItIsRequired(): void
    {
        $html = $this->widget(false, null);

        $this->assertStringNotContainsString('required', $this->input($html));
        $this->assertStringContainsString('data-required="0"', $html);
    }

    #[Test]
    public function theButtonOfEachChipSaysWhichChipItRemoves(): void
    {
        $html = html_entity_decode($this->widget(false, ['php', 'json']));

        $this->assertSame(2, preg_match_all('#<button[^>]* aria-label="([^"]*)" title="([^"]*)"#', $html, $buttons));
        $this->assertSame(['Remove php', 'Remove json'], $buttons[1]);
        $this->assertSame(['Remove php', 'Remove json'], $buttons[2]);
        $this->assertStringContainsString(' data-remove-label="Remove {value}"', $html);
    }

    #[Test]
    public function theButtonsOfTheChipsAreInTheLanguageOfTheTranslator(): void
    {
        $field = $this->form(false)->getField('tags');
        $this->assertNotNull($field);
        $field->setData(['php']);
        $renderer = new ChipsWidgetRenderer(
            TranslatorFactory::create('en', [], [new FormTranslationResourceProvider()]),
            'es'
        );

        $html = html_entity_decode($renderer->render($field, ['renderer' => (new FormTestContainer())->getFormRenderer()]));

        $this->assertMatchesRegularExpression('#<button[^>]* aria-label="Quitar php" title="Quitar php"#', $html);
        $this->assertStringContainsString(' data-remove-label="Quitar {value}"', $html);
    }

    #[Test]
    public function theClassOfTheWidgetIsAddedToTheClassOfTheInput(): void
    {
        $html = $this->widget(false, null, [], ['widget_class' => 'my-tags']);

        $this->assertStringContainsString(' class="derafu-form-chips-input border-0 flex-grow-1 my-tags"', $this->input($html));
    }

    #[Test]
    public function theLabelOfTheFieldPointsToTheInputWhereTheTextsAreWritten(): void
    {
        $field = $this->form(false)->getField('tags');
        $this->assertNotNull($field);

        $html = (new FormTestContainer())->getFormRenderer()->renderRow($field);

        $this->assertSame(1, preg_match('#<label[^>]* for="([^"]+)"#', $html, $label));
        $this->assertMatchesRegularExpression('#id="' . preg_quote($label[1] ?? '', '#') . '"#', $this->input($html));
    }

    #[Test]
    public function thePlaceholderOfTheControlIsThePlaceholderOfTheInput(): void
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['tags' => ['type' => 'array', 'items' => ['type' => 'string']]]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [[
                    'type' => 'Control',
                    'scope' => '#/properties/tags',
                    'options' => ['type' => 'chips', 'placeholder' => 'Write a tag'],
                ]],
            ],
        ]);
        $field = $form->getField('tags');
        $this->assertNotNull($field);

        $html = (new FormTestContainer())->getFormRenderer()->renderWidget($field);

        $this->assertStringContainsString(' placeholder="Write a tag"', $this->input($html));
    }

    #[Test]
    public function theAttributesOfTheOptionsAreAttributesOfTheInput(): void
    {
        $html = $this->widget(false, null, [], ['attr' => ['data-x' => 'y', 'autocomplete' => 'on']]);

        $this->assertStringContainsString(' data-x="y"', $this->input($html));
        $this->assertStringContainsString(' autocomplete="on"', $this->input($html));
        $this->assertStringNotContainsString('autocomplete="off"', $this->input($html));
    }

    #[Test]
    public function aWidgetWithoutTheRendererIsATranslatableError(): void
    {
        $field = $this->form(false)->getField('tags');
        $this->assertNotNull($field);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The "renderer" option in ChipsWidgetRenderer must be an instance of FormRendererInterface.');

        (new ChipsWidgetRenderer())->render($field);
    }

    #[Test]
    public function aFieldThatIsNotAnArrayIsATranslatableError(): void
    {
        $field = Form::fromArray([
            'schema' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]],
        ])->getField('name');
        $this->assertNotNull($field);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('ChipsWidgetRenderer requires an ArraySchemaInterface property.');

        (new ChipsWidgetRenderer())->render($field, ['renderer' => (new FormTestContainer())->getFormRenderer()]);
    }
}
