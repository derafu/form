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

use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\FormDefinition;
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The row of a field has the block of the help only when the field has a help
 * text, which is what the field says and not what the HTML of its help is (it
 * is never empty: it has line breaks even when there is nothing to show).
 */
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainElementRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainWidgetRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormExtensionProvider::class)]
#[CoversClass(FormRenderer::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\FormFactory::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\ElementRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\ControlRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Support\RequiredField::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Support\ControlId::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\CategorizationRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\VerticalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class FormRowHelpTest extends TestCase
{
    private function row(?string $description): string
    {
        $property = ['type' => 'string', 'title' => 'Your name'];
        if ($description !== null) {
            $property['description'] = $description;
        }

        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['name' => $property]],
        ]);

        $field = $form->getField('name');
        $this->assertNotNull($field);

        return (new FormTestContainer())->getFormRenderer()->renderRow($field);
    }

    #[Test]
    public function aFieldWithoutDescriptionHasNoBlockOfHelp(): void
    {
        $this->assertStringNotContainsString('form-text', $this->row(null));
    }

    #[Test]
    public function aFieldWithAnEmptyDescriptionHasNoBlockOfHelp(): void
    {
        $this->assertStringNotContainsString('form-text', $this->row(''));
    }

    #[Test]
    public function aFieldWithDescriptionHasTheBlockWithTheHelp(): void
    {
        $row = $this->row('The name that is shown to others.');

        $this->assertStringContainsString('form-text', $row);
        $this->assertMatchesRegularExpression(
            '#<div class="form-text">\s*<small id="name_help"[^>]*>The name that is shown to others.</small>#',
            $row
        );
    }
}
