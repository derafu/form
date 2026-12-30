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

use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Data\FormData;
use Derafu\Form\Form;
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The parts of a form that the renderer draws: the start tag with the options of
 * the form, the label, the errors, the help and the row of a field, and the body.
 */
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[CoversClass(FormRenderer::class)]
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
#[UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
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
final class FormRendererPartsTest extends TestCase
{
    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     * @param array<string, mixed> $options
     */
    private function form(array $property = [], array $control = [], array $options = []): Form
    {
        return Form::fromArray([
            'options' => $options + ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['name' => $property + ['type' => 'string']]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/name'] + $control],
            ],
        ]);
    }

    private function fieldOf(Form $form): FormFieldInterface
    {
        $field = $form->getField('name');
        $this->assertNotNull($field);

        return $field;
    }

    private function renderer(): \Derafu\Form\Contract\Renderer\FormRendererInterface
    {
        return (new FormTestContainer())->getFormRenderer();
    }

    /**
     * @param array<string, mixed> $options
     */
    private function row(FormFieldInterface $field, array $options = []): string
    {
        return html_entity_decode($this->renderer()->renderRow($field, $options));
    }

    #[Test]
    public function shouldOpenTheFormWithTheOptionsOfTheForm(): void
    {
        $html = $this->renderer()->renderStart($this->form([], [], ['method' => 'put', 'action' => '/save']));

        $this->assertStringContainsString('method="put"', $html);
        $this->assertStringContainsString('action="/save"', $html);
        $this->assertStringContainsString('<input type="hidden" name="_method" value="PUT">', $html);
    }

    #[Test]
    public function shouldOpenAFormWithoutOptions(): void
    {
        $definition = $this->form();
        $form = new Form($definition->getSchema(), $definition->getUiSchema());

        $html = $this->renderer()->renderStart($form);

        $this->assertMatchesRegularExpression('#^\s*<form method="POST" action="" enctype="application/x-www-form-urlencoded">\s*$#', $html);
    }

    #[Test]
    public function shouldOpenTheFormWithTheOptionsThatAreGivenBeforeTheOnesOfTheForm(): void
    {
        $html = $this->renderer()->renderStart(
            $this->form([], [], ['action' => '/save']),
            ['action' => '/other']
        );

        $this->assertStringContainsString('action="/other"', $html);
        $this->assertStringNotContainsString('action="/save"', $html);
    }

    #[Test]
    public function shouldSendTheFormAsMultipartOnlyWhenItHasAFile(): void
    {
        $withFile = $this->form([], ['options' => ['type' => 'file']]);
        $this->assertSame('multipart/form-data', $this->renderer()->renderEnctype($withFile));

        $withoutFile = $this->form();
        $this->assertSame('application/x-www-form-urlencoded', $this->renderer()->renderEnctype($withoutFile));
    }

    #[Test]
    public function shouldGiveTheLabelTheTextThatIsGivenBeforeTheOthers(): void
    {
        $renderer = $this->renderer();

        $field = $this->fieldOf($this->form(['title' => 'Property title'], ['label' => 'Control label']));
        $this->assertStringContainsString('>Given</label>', $renderer->renderLabel($field, 'Given'));
        $this->assertStringContainsString('>Control label</label>', $renderer->renderLabel($field));

        $field = $this->fieldOf($this->form(['title' => 'Property title']));
        $this->assertStringContainsString('>Property title</label>', $renderer->renderLabel($field));

        $field = $this->fieldOf($this->form());
        $this->assertStringContainsString('>name</label>', $renderer->renderLabel($field));
        $this->assertStringContainsString('for="name_field"', $renderer->renderLabel($field));
    }

    #[Test]
    public function shouldDrawTheErrorsOfAField(): void
    {
        $form = $this->form()->withData(FormData::fromArray(['name' => 'x']), ['name' => ['Too short', 'Not a name']]);

        $html = $this->renderer()->renderErrors($this->fieldOf($form));

        $this->assertStringContainsString('Too short', $html);
        $this->assertStringContainsString('Not a name', $html);
    }

    #[Test]
    public function shouldDrawTheHelpOfAFieldWithTheDescriptionOfItsProperty(): void
    {
        $field = $this->fieldOf($this->form(['description' => 'Say who you are']));

        $this->assertStringContainsString(
            '<small id="name_help" class="">Say who you are</small>',
            $this->renderer()->renderHelp($field)
        );
        $this->assertStringContainsString(
            '<small id="name_help" class="muted">Say who you are</small>',
            $this->renderer()->renderHelp($field, ['help_attr' => ['class' => 'muted']])
        );
        $this->assertSame('', trim($this->renderer()->renderHelp($this->fieldOf($this->form()))));
    }

    #[Test]
    public function shouldDrawASingleCheckboxInsideTheStructureOfACheck(): void
    {
        $row = $this->row($this->fieldOf($this->form(['type' => 'boolean'])));

        $this->assertStringContainsString('<div class="form-check">', $row);
        $this->assertStringNotContainsString('form-floating', $row);
    }

    #[Test]
    public function shouldMarkTheRowOfAFieldWithItsRule(): void
    {
        $row = $this->row($this->fieldOf($this->form()), ['rule' => ['effect' => 'HIDE']]);

        $this->assertStringContainsString('data-field="name"', $row);
        $this->assertStringContainsString('data-rule=', $row);
    }

    #[Test]
    public function shouldDrawTheLabelInsideTheFieldWhenTheLabelsFloat(): void
    {
        $row = $this->row($this->fieldOf($this->form([], ['label' => 'Your name'])));

        $this->assertStringContainsString('<div class="form-floating">', $row);
        $this->assertMatchesRegularExpression('~<input[^>]*placeholder="Your name"~', $row);
    }

    #[Test]
    public function shouldKeepThePlaceholderThatIsGivenWhenTheLabelsFloat(): void
    {
        $row = $this->row(
            $this->fieldOf($this->form([], ['label' => 'Your name'])),
            ['attr' => ['placeholder' => 'Type it']]
        );

        $this->assertMatchesRegularExpression('~<input[^>]*placeholder="Type it"~', $row);
        $this->assertStringNotContainsString('placeholder="Your name"', $row);
    }

    #[Test]
    public function shouldNotFloatTheLabelsWhenTheOptionSaysSo(): void
    {
        $row = $this->row(
            $this->fieldOf($this->form([], ['label' => 'Your name'])),
            ['floating_labels' => false]
        );

        $this->assertStringNotContainsString('form-floating', $row);
        $this->assertStringNotContainsString('placeholder=', $row);
    }

    #[Test]
    public function shouldNotInventAPlaceholderForAFieldWithoutLabelWhenTheLabelsFloat(): void
    {
        $row = $this->row($this->fieldOf($this->form()));

        $this->assertStringContainsString('<div class="form-floating">', $row);
        $this->assertStringNotContainsString('placeholder=', $row);
    }

    #[Test]
    public function shouldDrawTheErrorsOfTheFormBeforeItsElements(): void
    {
        $form = $this->form()->withData(FormData::fromArray([]), null, ['The form is not valid.']);

        $html = $this->renderer()->renderBody($form);

        $this->assertStringContainsString('The form is not valid.', $html);
        $this->assertStringContainsString('name="name"', $html);
        $this->assertLessThan(strpos($html, 'name="name"'), strpos($html, 'The form is not valid.'));
    }
}
