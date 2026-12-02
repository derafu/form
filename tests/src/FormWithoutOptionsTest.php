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

use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Form;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * A form that is built without options has the defaults: the browser validates
 * its fields, the token of the CSRF has the id and the name of the form, and its
 * array has no options.
 */
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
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
#[CoversClass(Form::class)]
final class FormWithoutOptionsTest extends TestCase
{
    private function form(): Form
    {
        $definition = Form::fromArray([
            'schema' => [
                'type' => 'object',
                'required' => ['name'],
                'properties' => ['name' => ['type' => 'string']],
            ],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]],
        ]);

        return new Form($definition->getSchema(), $definition->getUiSchema());
    }

    #[Test]
    public function shouldLetTheBrowserValidateTheFieldsByDefault(): void
    {
        $this->assertTrue($this->form()->getField('name')?->isNativeRequired());
    }

    #[Test]
    public function shouldGiveTheTokenTheIdAndTheNameThatAFormHasByDefault(): void
    {
        $form = $this->form();

        $this->assertSame($form->getId(), $form->getCsrfTokenId());
        $this->assertSame(FormInterface::DEFAULT_CSRF_FIELD_NAME, $form->getCsrfFieldName());
    }

    #[Test]
    public function shouldHaveNoOptionsInItsArray(): void
    {
        $array = $this->form()->toArray();

        $this->assertArrayHasKey('options', $array);
        $this->assertNull($array['options']);
    }
}
