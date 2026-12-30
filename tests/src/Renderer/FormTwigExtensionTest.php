<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Renderer;

use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Data\FormData;
use Derafu\Form\Form;
use Derafu\Form\Renderer\FormTwigExtension;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Twig\Markup;

/**
 * The functions of Twig give back what the real renderer renders, marked as safe.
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
final class FormTwigExtensionTest extends TestCase
{
    private Form $form;

    private FormFieldInterface $field;

    private FormRendererInterface $renderer;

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

        $field = $this->form->getField('name');
        $this->assertNotNull($field);
        $this->field = $field;
        $this->renderer = (new FormTestContainer())->getFormRenderer();
    }

    /**
     * Each function of the extension, with what the renderer gives for the same
     * arguments.
     *
     * @return array<string, array{string, string}>
     */
    public static function functionsProvider(): array
    {
        return [
            'renderForm' => ['renderForm', 'render'],
            'renderFormBody' => ['renderFormBody', 'renderBody'],
            'renderFormStart' => ['renderFormStart', 'renderStart'],
            'renderFormEnd' => ['renderFormEnd', 'renderEnd'],
            'renderFormLabel' => ['renderFormLabel', 'renderLabel'],
            'renderFormErrors' => ['renderFormErrors', 'renderErrors'],
            'renderFormWidget' => ['renderFormWidget', 'renderWidget'],
            'renderFormHelp' => ['renderFormHelp', 'renderHelp'],
            'renderRow' => ['renderRow', 'renderRow'],
            'renderRest' => ['renderRest', 'renderRest'],
            'renderEnctype' => ['renderEnctype', 'renderEnctype'],
            'renderGlobalErrors' => ['renderGlobalErrors', 'renderGlobalErrors'],
        ];
    }

    /**
     * The first argument of each function: the field, or the form.
     */
    private function subject(string $method): FormFieldInterface|Form
    {
        return match ($method) {
            'renderFormLabel', 'renderFormErrors', 'renderFormWidget', 'renderFormHelp', 'renderRow' => $this->field,
            default => $this->form,
        };
    }

    #[Test]
    public function shouldRegisterEveryFunctionWithThePrefix(): void
    {
        $extension = new FormTwigExtension($this->renderer, 'UTF-8', 'x_');

        $names = array_map(fn ($function) => $function->getName(), $extension->getFunctions());

        $this->assertCount(16, $names);
        $this->assertContains('x_form', $names);
        $this->assertContains('x_form_elements', $names);
        $this->assertContains('x_form_global_errors', $names);
        foreach ($names as $name) {
            $this->assertStringStartsWith('x_form', $name);
        }
    }

    #[Test]
    public function shouldGiveBackWhatTheRendererRendersAsMarkup(): void
    {
        $extension = new FormTwigExtension($this->renderer, 'ISO-8859-1');

        foreach (self::functionsProvider() as $name => [$method, $rendererMethod]) {
            $subject = $this->subject($method);
            $expected = $this->renderer->$rendererMethod($subject);
            $result = $extension->$method($subject);

            $this->assertInstanceOf(Markup::class, $result, $name);
            $this->assertSame($expected, (string) $result, $name);
            $this->assertSame('ISO-8859-1', $result->getCharset(), $name);
        }

        $this->assertStringContainsString('Too short', (string) $extension->renderFormErrors($this->field));
        $this->assertStringContainsString('The form is wrong', (string) $extension->renderGlobalErrors($this->form));
    }

    #[Test]
    public function shouldGiveBackTheRenderedElementsAsTheyAre(): void
    {
        $elements = [$this->field->getControl()];

        $result = (new FormTwigExtension($this->renderer))->renderElements($elements, $this->form);

        $this->assertSame($this->renderer->renderElements($elements, $this->form), $result);
        $this->assertCount(1, $result);
        $this->assertStringContainsString('name="name"', html_entity_decode($result[0]));
    }

    #[Test]
    public function shouldGiveBackTheRenderedElementAsMarkup(): void
    {
        $element = $this->field->getControl();

        $result = (new FormTwigExtension($this->renderer))->renderElement($element, $this->form);

        $this->assertSame($this->renderer->renderElement($element, $this->form), (string) $result);
        $this->assertStringContainsString('name="name"', html_entity_decode((string) $result));
    }

    #[Test]
    public function shouldPassTheLabelAndTheOptionsToTheRenderer(): void
    {
        $options = ['label_attr' => ['class' => 'x']];

        $result = (new FormTwigExtension($this->renderer))->renderFormLabel($this->field, 'Another name', $options);
        $plain = (new FormTwigExtension($this->renderer))->renderFormLabel($this->field);

        $this->assertSame($this->renderer->renderLabel($this->field, 'Another name', $options), (string) $result);
        $this->assertStringContainsString('Another name', (string) $result);
        $this->assertStringContainsString('Your name', (string) $plain);
        $this->assertNotSame((string) $plain, (string) $result);
    }
}
