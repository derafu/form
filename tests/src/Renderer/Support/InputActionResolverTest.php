<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Tests\Renderer\Support;

use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Form;
use Derafu\Form\Renderer\Support\InputActionResolver;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\Translation\TranslatorFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Translator;

/**
 * The labels and the message of the actions are translated with the translator
 * that the resolver is given, using the real translations of the package and the
 * real field of a form.
 */
#[CoversClass(InputActionResolver::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[UsesClass(FormTranslationResourceProvider::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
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
final class InputActionResolverTest extends TestCase
{
    /**
     * A field of a form, with the title that it is given (or without one).
     */
    private function fieldWithTitle(?string $title, string $name = 'email'): FormFieldInterface
    {
        $property = ['type' => 'string'];
        if ($title !== null) {
            $property['title'] = $title;
        }

        $form = Form::fromArray([
            'schema' => ['type' => 'object', 'properties' => [$name => $property]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/' . $name]]],
        ]);
        $field = $form->getField($name);
        $this->assertNotNull($field);

        return $field;
    }

    /**
     * The real translator, with the translations of the package. Its own
     * locale is English, so a resolver that translates to Spanish has to say it.
     */
    private function translator(): Translator
    {
        return TranslatorFactory::create('en', [], [new FormTranslationResourceProvider()]);
    }

    public function testWithoutTranslatorUsesEnglishLabels(): void
    {
        $resolver = new InputActionResolver();

        $actions = $resolver->resolve(['toggle-password'], $this->fieldWithTitle('Password'));

        $this->assertSame('Toggle password visibility', $actions[0]['label']);
    }

    public function testWithoutTranslatorStillSubstitutesTheCopyMessageParameter(): void
    {
        $resolver = new InputActionResolver();

        $actions = $resolver->resolve(['copy'], $this->fieldWithTitle('Email'));

        $this->assertStringContainsString('Value from field \"Email\" copied.', $actions[0]['onclick']);
    }

    public function testTranslatesBuiltInLabelsWhenTranslatorIsProvided(): void
    {
        $resolver = new InputActionResolver($this->translator(), 'es');

        $actions = $resolver->resolve(
            ['toggle-password', 'generate-password', 'copy'],
            $this->fieldWithTitle('Password')
        );

        $this->assertSame('Mostrar u ocultar la contraseña', $actions[0]['label']);
        $this->assertSame('Generar una contraseña aleatoria', $actions[1]['label']);
        $this->assertSame('Copiar valor', $actions[2]['label']);
    }

    public function testWithoutALocaleTranslatesToTheOneOfTheTranslator(): void
    {
        $translator = $this->translator();
        $resolver = new InputActionResolver($translator);
        $field = $this->fieldWithTitle('Password');

        $this->assertSame('Toggle password visibility', $resolver->resolve(['toggle-password'], $field)[0]['label']);

        $translator->setLocale('es');

        $this->assertSame('Mostrar u ocultar la contraseña', $resolver->resolve(['toggle-password'], $field)[0]['label']);
    }

    public function testTranslatesTheDefaultCopyMessageWithTheFieldTitleAsAnIcuParameter(): void
    {
        $resolver = new InputActionResolver($this->translator(), 'es');

        $actions = $resolver->resolve(['copy'], $this->fieldWithTitle('Correo'));

        $this->assertStringContainsString('Valor del campo \"Correo\" copiado.', $actions[0]['onclick']);
    }

    public function testTheCopyMessageUsesTheNameOfTheFieldWhenItHasNoTitle(): void
    {
        $resolver = new InputActionResolver($this->translator(), 'es');

        $actions = $resolver->resolve(['copy'], $this->fieldWithTitle(null, 'email'));

        $this->assertStringContainsString('Valor del campo \"email\" copiado.', $actions[0]['onclick']);
    }

    public function testExplicitLabelOverrideIsNeverTranslated(): void
    {
        // The label is the id of a translation that exists: the one that the
        // translator would change if the resolver gave it to it.
        $resolver = new InputActionResolver($this->translator(), 'es');

        $actions = $resolver->resolve(
            [['type' => 'toggle-password', 'label' => 'Copy value']],
            $this->fieldWithTitle('Password')
        );

        $this->assertSame('Copy value', $actions[0]['label']);
    }

    public function testExplicitMessageOverrideIsNeverTranslated(): void
    {
        // The message is the id of a translation that exists: it must be in the
        // handler as it was written. The label of "copy" is still translated: it
        // was not overridden.
        $resolver = new InputActionResolver($this->translator(), 'es');

        $actions = $resolver->resolve(
            [['type' => 'copy', 'message' => 'Value from field "{title}" copied.']],
            $this->fieldWithTitle('Email')
        );

        $this->assertStringContainsString('Value from field \"{title}\" copied.', $actions[0]['onclick']);
        $this->assertStringNotContainsString('Valor del campo', $actions[0]['onclick']);
        $this->assertSame('Copiar valor', $actions[0]['label']);
    }

    public function testAcceptsASingleActionAsAStringOrAsAnObject(): void
    {
        $resolver = new InputActionResolver();
        $field = $this->fieldWithTitle('Password');

        $this->assertSame(
            $resolver->resolve(['toggle-password'], $field),
            $resolver->resolve('toggle-password', $field)
        );
        $this->assertSame(
            $resolver->resolve(['toggle-password'], $field),
            $resolver->resolve(['type' => 'toggle-password'], $field)
        );
    }

    public function testGivesNothingForWhatIsNotAnAction(): void
    {
        $resolver = new InputActionResolver();
        $field = $this->fieldWithTitle('Password');

        $this->assertSame([], $resolver->resolve(null, $field));
        $this->assertSame([], $resolver->resolve(5, $field));
        $this->assertSame([], $resolver->resolve([5, 'unknown', ['type' => 'unknown']], $field));
    }
}
