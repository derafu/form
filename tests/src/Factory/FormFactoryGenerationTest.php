<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Factory;

use Derafu\Form\Factory\FormFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * What the factory makes of a definition that has no schema or no UI schema: the
 * schema is guessed from the data, and the UI schema has a control for each
 * property.
 */
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\ChoicesShorthand::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\Pattern::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[CoversClass(FormFactory::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Processor\FormRulesResolver::class)]
final class FormFactoryGenerationTest extends TestCase
{
    private function factory(): FormFactory
    {
        return new FormFactory();
    }

    #[Test]
    public function shouldGuessTheSchemaAndTheControlsFromTheData(): void
    {
        $form = $this->factory()->create(['data' => ['full_name' => 'Ana', 'age' => 5]]);

        $this->assertSame(
            ['type' => 'object', 'properties' => ['full_name' => ['type' => 'string'], 'age' => ['type' => 'integer']]],
            $form->getSchema()->toArray()
        );
        $this->assertSame(
            [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/full_name', 'label' => 'Full Name'],
                    ['type' => 'Control', 'scope' => '#/properties/age', 'label' => 'Age'],
                ],
            ],
            $form->getUiSchema()->toArray()
        );
    }

    #[Test]
    public function shouldGuessTheSchemaOfANumberWithSpacesAsItGuessesItWithoutThem(): void
    {
        $form = $this->factory()->create(['data' => [
            'small' => ' 42 ',
            'big' => ' 99999999999999999999 ',
            'big_without_spaces' => '99999999999999999999',
            'over_the_limit' => "9223372036854775808\n",
        ]]);

        $properties = $form->getSchema()->toArray()['properties'];
        $this->assertIsArray($properties);
        $types = array_map(
            static fn (mixed $property): mixed => is_array($property) ? ($property['type'] ?? null) : null,
            $properties
        );

        $this->assertSame(
            ['small' => 'integer', 'big' => 'string', 'big_without_spaces' => 'string', 'over_the_limit' => 'string'],
            $types
        );
    }

    #[Test]
    public function shouldLabelEachControlWithTheTitleOrWithTheWordsOfTheName(): void
    {
        $form = $this->factory()->create([
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'first_name' => ['type' => 'string'],
                    'nick' => ['type' => 'string', 'title' => 'Your nick'],
                ],
            ],
        ]);

        $this->assertSame(
            [
                ['type' => 'Control', 'scope' => '#/properties/first_name', 'label' => 'First Name'],
                ['type' => 'Control', 'scope' => '#/properties/nick', 'label' => 'Your nick'],
            ],
            $form->getUiSchema()->toArray()['elements']
        );
    }

    #[Test]
    public function shouldTurnTheNullOfATextIntoAnEmptyTextAndKeepTheOthers(): void
    {
        $form = $this->factory()->create([
            'schema' => ['type' => 'object', 'properties' => ['x' => ['type' => 'string'], 'n' => ['type' => 'integer']]],
            'data' => ['x' => null, 'n' => null],
        ]);

        $this->assertSame(['x' => '', 'n' => null], $form->getData()?->all());
    }
}
