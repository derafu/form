<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Widget;

use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Form;
use Derafu\Form\FormField;
use Derafu\Form\Schema\NullSchema;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The type of widget of a field is the one that the control says, if it says
 * one: a "widget" option that is not a string is an error of the definition.
 */
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\NumberSchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[CoversClass(WidgetFactory::class)]
#[UsesClass(Widget::class)]
#[UsesClass(FormField::class)]
#[UsesClass(StringSchema::class)]
#[UsesClass(NullSchema::class)]
#[UsesClass(AbstractPropertySchema::class)]
#[UsesClass(Control::class)]
#[UsesClass(AbstractUiSchemaElement::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
final class WidgetFactoryTest extends TestCase
{
    private function field(mixed $widget): FormField
    {
        return new FormField(
            new StringSchema('name'),
            Control::fromArray(['scope' => '#/properties/name', 'options' => ['widget' => $widget]])
        );
    }

    #[Test]
    public function shouldUseTheWidgetThatTheControlSays(): void
    {
        $widget = (new WidgetFactory())->create($this->field('textarea'));

        $this->assertSame('textarea', $widget->getType());
    }

    #[Test]
    public function shouldRejectAWidgetOptionThatIsNotAString(): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The "widget" option of the control "#/properties/name" must be a string, int given.');

        (new WidgetFactory())->create($this->field(5));
    }

    #[Test]
    public function shouldFallBackToTheFormatOfTheControlForATypeWithoutWidget(): void
    {
        $control = fn (array $options) => Control::fromArray(['scope' => '#/properties/name', 'options' => $options]);
        $factory = new WidgetFactory();

        $this->assertSame(
            'checkboxes',
            $factory->create(new FormField(new NullSchema('name'), $control(['format' => 'checkbox'])))->getType()
        );
        $this->assertSame(
            'text',
            $factory->create(new FormField(new NullSchema('name'), $control([])))->getType()
        );
    }

    /**
     * Draws the widget that a field of the form gets.
     *
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    private function widgetOf(array $property, array $control = []): string
    {
        $form = Form::fromArray([
            'schema' => ['type' => 'object', 'properties' => ['field' => $property]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/field'] + $control],
            ],
        ]);
        $field = $form->getField('field');
        $this->assertNotNull($field);

        return (new WidgetFactory())->create($field)->getType();
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, string}>
     */
    public static function provideWidgets(): array
    {
        $text = ['type' => 'string'];
        $array = fn (array $items): array => ['type' => 'array', 'items' => $items];

        return [
            'an email' => [['type' => 'string', 'format' => 'email'], [], 'email'],
            'a date' => [['type' => 'string', 'format' => 'date'], [], 'date'],
            'a date and time' => [['type' => 'string', 'format' => 'date-time'], [], 'datetime'],
            'a week' => [['type' => 'string', 'format' => 'week'], [], 'week'],
            'a month' => [['type' => 'string', 'format' => 'month'], [], 'month'],
            'a password by its format' => [['type' => 'string', 'format' => 'password'], [], 'password'],
            'a password by the type of its options' => [$text, ['options' => ['type' => 'password']], 'password'],
            'a time' => [['type' => 'string', 'format' => 'time'], [], 'time'],
            'a color' => [['type' => 'string', 'format' => 'color'], [], 'color'],
            'a radio control' => [$text, ['options' => ['type' => 'radio']], 'radio'],
            'a choice control' => [$text, ['options' => ['type' => 'choice']], 'select'],
            'an uri' => [['type' => 'string', 'format' => 'uri'], [], 'url'],
            'a text with choices' => [['type' => 'string', 'enum' => ['a', 'b']], [], 'select'],
            'a text that is multiline in its options' => [$text, ['options' => ['multi' => true]], 'textarea'],
            'a text that can be longer than 255 characters' => [['type' => 'string', 'maxLength' => 256], [], 'textarea'],
            'a text of 255 characters at most' => [['type' => 'string', 'maxLength' => 255], [], 'text'],
            'a text with a maximum length that is short' => [['type' => 'string', 'maxLength' => 10], [], 'text'],
            'a textarea control' => [$text, ['options' => ['type' => 'textarea']], 'textarea'],
            'a text' => [$text, [], 'text'],
            'an integer' => [['type' => 'integer'], [], 'number'],
            'a number' => [['type' => 'number'], [], 'number'],
            'an integer as a slider' => [['type' => 'integer'], ['options' => ['type' => 'slider']], 'slider'],
            'a number as a range' => [['type' => 'number'], ['options' => ['type' => 'range']], 'range'],
            'a boolean' => [['type' => 'boolean'], [], 'checkbox'],
            'an array of choices' => [$array(['type' => 'string', 'enum' => ['a', 'b']]), [], 'checkboxes'],
            'an array of items without choices' => [$array(['type' => 'string']), [], 'collection'],
            'an array without items, a text with its JSON' => [['type' => 'array'], [], 'text'],
            'an object' => [['type' => 'object', 'properties' => ['x' => ['type' => 'string']]], [], 'compound'],
            'an array of texts as chips' => [$array(['type' => 'string']), ['options' => ['type' => 'chips']], 'chips'],
            'a text whose control has a format, that is for a type without widget' => [$text, ['options' => ['format' => 'checkbox']], 'text'],
            'a hidden text' => [$text, ['options' => ['type' => 'hidden']], 'hidden'],
            'a hidden integer' => [['type' => 'integer'], ['options' => ['type' => 'hidden']], 'hidden'],
            'a hidden array without items' => [['type' => 'array'], ['options' => ['type' => 'hidden']], 'hidden'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $control
     */
    #[Test]
    #[DataProvider('provideWidgets')]
    public function shouldChooseTheWidgetOfTheTypeAndTheFormatOfTheField(array $property, array $control, string $expected): void
    {
        $this->assertSame($expected, $this->widgetOf($property, $control));
    }

    #[Test]
    public function shouldDrawANumberForAControlOfAFloatWhateverTheSchemaIs(): void
    {
        $factory = new WidgetFactory();
        $field = new FormField(
            new NullSchema('name'),
            Control::fromArray(['scope' => '#/properties/name', 'options' => ['type' => 'float']])
        );

        $this->assertSame('number', $factory->create($field)->getType());
    }
}
