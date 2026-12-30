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
use Derafu\Form\Renderer\FormTwigExtension;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * The functions of the extension, called from a template of Twig with the real
 * renderer of the forms.
 */
#[CoversClass(FormTwigExtension::class)]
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
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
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
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class FormTwigExtensionFunctionsTest extends TestCase
{
    private Form $form;

    protected function setUp(): void
    {
        $this->form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => ['name' => ['type' => 'string', 'title' => 'Your name', 'description' => 'As in your ID']],
            ],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]],
        ])->withData(new FormData(['name' => 'Ana']), ['name' => ['Too short']], ['The form is wrong']);
    }

    /**
     * Renders a template of Twig that has the form, its field and its elements.
     */
    private function render(string $template): string
    {
        $twig = new Environment(new ArrayLoader(['t' => $template]), ['autoescape' => false]);
        $twig->addExtension(new FormTwigExtension((new FormTestContainer())->getFormRenderer()));

        $field = $this->form->getField('name');
        $this->assertNotNull($field);

        return html_entity_decode($twig->render('t', [
            'form' => $this->form,
            'field' => $field,
            'element' => $field->getControl(),
            'elements' => [$field->getControl()],
        ]));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function functionsProvider(): array
    {
        return [
            'form' => ['{{ form(form) }}', '<form'],
            'form_body' => ['{{ form_body(form) }}', 'name="name"'],
            'form_start' => ['{{ form_start(form) }}', '<form'],
            'form_end' => ['{{ form_end(form) }}', '</form>'],
            'form_label' => ['{{ form_label(field) }}', '>Your name</label>'],
            'form_errors' => ['{{ form_errors(field) }}', 'Too short'],
            'form_widget' => ['{{ form_widget(field) }}', 'value="Ana"'],
            'form_help' => ['{{ form_help(field) }}', 'As in your ID'],
            'form_row' => ['{{ form_row(field) }}', 'class="mb-3'],
            'form_rest' => ['{{ form_rest(form) }}', 'name="name"'],
            'form_enctype' => ['{{ form_enctype(form) }}', 'application/x-www-form-urlencoded'],
            'form_element' => ['{{ form_element(element, form) }}', 'name="name"'],
            'form_elements' => ["{{ form_elements(elements, form)|join('') }}", 'name="name"'],
            'form_global_errors' => ['{{ form_global_errors(form) }}', 'The form is wrong'],
        ];
    }

    #[Test]
    #[DataProvider('functionsProvider')]
    public function shouldCallEveryFunctionFromATemplate(string $template, string $expected): void
    {
        $this->assertStringContainsString($expected, $this->render($template));
    }

    #[Test]
    public function shouldCallTheFunctionsOfTheTokensThatAreOff(): void
    {
        $this->assertSame('', trim($this->render('{{ form_csrf(form) }}{{ form_captcha(form) }}')));
    }
}
