<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Renderer\Support;

use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Form;
use Derafu\Form\Renderer\Support\InputActionResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * What the resolver gives for each action: its icon, its label and its handler,
 * with the real field of a form.
 */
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
#[CoversClass(InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
final class InputActionResolverActionsTest extends TestCase
{
    private function field(): FormFieldInterface
    {
        $form = Form::fromArray([
            'schema' => ['type' => 'object', 'properties' => ['secret' => ['type' => 'string', 'title' => 'Secret']]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/secret']]],
        ]);
        $field = $form->getField('secret');
        $this->assertNotNull($field);

        return $field;
    }

    #[Test]
    public function shouldGiveNothingWithoutAnyWarningForAValueThatIsNotAnAction(): void
    {
        $resolver = new InputActionResolver();

        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $this->assertSame([], $resolver->resolve(5, $this->field()));
            $this->assertSame([], $resolver->resolve(true, $this->field()));
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
    }

    #[Test]
    public function shouldGiveEachKnownActionItsIconAndItsHandler(): void
    {
        $actions = (new InputActionResolver())->resolve(['toggle-password', 'generate-password', 'copy'], $this->field());

        $this->assertSame(
            ['fa-regular fa-eye fa-fw', 'fa-solid fa-arrows-rotate fa-fw', 'fa-regular fa-copy fa-fw'],
            array_column($actions, 'icon')
        );
        $this->assertSame(['icon', 'label', 'onclick'], array_keys($actions[0]));
        $this->assertSame('FormFields.showPassword(this)', $actions[0]['onclick']);
        $this->assertSame('FormFields.generatePassword(this, 16)', $actions[1]['onclick']);
    }

    #[Test]
    public function shouldGeneratePasswordsOfTheLengthThatIsGiven(): void
    {
        $actions = (new InputActionResolver())->resolve([['type' => 'generate-password', 'length' => 24]], $this->field());

        $this->assertSame('FormFields.generatePassword(this, 24)', $actions[0]['onclick']);
    }

    #[Test]
    public function shouldUseTheIconThatIsGivenInsteadOfTheOneOfTheType(): void
    {
        $actions = (new InputActionResolver())->resolve([['type' => 'copy', 'icon' => 'fa-solid fa-clone']], $this->field());

        $this->assertSame('fa-solid fa-clone', $actions[0]['icon']);
    }

    #[Test]
    public function shouldUseTheHandlerThatIsGivenInsteadOfTheOneOfTheType(): void
    {
        $actions = (new InputActionResolver())->resolve([['type' => 'copy', 'onclick' => 'mine()']], $this->field());

        $this->assertSame('mine()', $actions[0]['onclick']);
        $this->assertSame('fa-regular fa-copy fa-fw', $actions[0]['icon']);
    }

    #[Test]
    public function shouldGiveAnActionThatIsNotKnownNoIconAndNoLabel(): void
    {
        $actions = (new InputActionResolver())->resolve([['type' => 'mine', 'onclick' => 'mine()']], $this->field());

        $this->assertSame([['icon' => '', 'label' => '', 'onclick' => 'mine()']], $actions);
    }

    #[Test]
    public function shouldSkipAnActionThatIsNotKnownAndHasNoHandler(): void
    {
        $this->assertSame([], (new InputActionResolver())->resolve([['type' => 'mine']], $this->field()));
        $this->assertSame([], (new InputActionResolver())->resolve(['mine'], $this->field()));
    }
}
