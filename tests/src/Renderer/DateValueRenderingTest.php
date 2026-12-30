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

use DateTimeImmutable;
use DateTimeZone;
use Derafu\Date\ValueObject\Day;
use Derafu\Date\ValueObject\DayTime;
use Derafu\Date\ValueObject\Month;
use Derafu\Date\ValueObject\Time;
use Derafu\Date\ValueObject\Week;
use Derafu\Form\Data\FormData;
use Derafu\Form\Form;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The value that a field of a date shows: the text that was sent as it is, a date
 * that was read as the field writes it, and nothing for what the field cannot show.
 */
#[CoversClass(InputWidgetRenderer::class)]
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
final class DateValueRenderingTest extends TestCase
{
    /**
     * Draws a form of one field and gives the attribute `value` of its input, or
     * `null` if the input has none.
     *
     * @param array<string, mixed> $property
     */
    private function valueOf(array $property, mixed $value): ?string
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => ['type' => 'object', 'properties' => ['field' => $property]],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => [['type' => 'Control', 'scope' => '#/properties/field']]],
        ])->withData(new FormData(['field' => $value]));

        $html = (new FormTestContainer())->getFormRenderer()->render($form);

        $this->assertSame(1, preg_match('/<input\b[^>]*\bname="field"[^>]*>/', $html, $input), 'The input of the field must be drawn.');
        $tag = $input[0] ?? '';

        return preg_match('/\bvalue="([^"]*)"/', $tag, $attribute) === 1 ? html_entity_decode($attribute[1]) : null;
    }

    /**
     * @return array<string, array{array<string, mixed>, mixed, string|null}>
     */
    public static function provideValues(): array
    {
        $datetime = ['type' => 'string', 'format' => 'date-time'];
        $date = ['type' => 'string', 'format' => 'date'];
        $tokyo = new DateTimeZone('Asia/Tokyo');

        return [
            'a text of a datetime-local, as it is' => [$datetime, '2026-09-06T10:30', '2026-09-06T10:30'],
            'a text with seconds, as it is' => [$datetime, '2026-09-06T10:30:15', '2026-09-06T10:30:15'],
            'a text of a time that a zone skips, as it is' => [$datetime, '2026-09-06T00:30', '2026-09-06T00:30'],
            'a text of a year of five digits, as it is' => [$datetime, '12026-09-06T10:30', '12026-09-06T10:30'],
            'a date read, in its own zone' => [$datetime, new DateTimeImmutable('2026-09-06 10:30', $tokyo), '2026-09-06T10:30'],
            'a date read with seconds' => [$datetime, new DateTimeImmutable('2026-09-06 10:30:15', $tokyo), '2026-09-06T10:30:15'],
            'a date read with milliseconds' => [$datetime, new DateTimeImmutable('2026-09-06 10:30:15.5', $tokyo), '2026-09-06T10:30:15.5'],
            'a date read at the start of the day, in a zone that has no midnight' => [$datetime, new DateTimeImmutable('2026-09-06 01:00', new DateTimeZone('America/Santiago')), '2026-09-06T01:00'],
            'a date read that has more than milliseconds' => [$datetime, new DateTimeImmutable('2026-09-06 10:30:15.123456', $tokyo), null],
            'a date read before the year 1' => [$datetime, (new DateTimeImmutable('2026-09-06', $tokyo))->setDate(0, 1, 1), null],
            'an array' => [$datetime, ['2026-09-06T10:30'], null],
            'a text of digits that are not ASCII' => [$datetime, '٢٠٢٦-٠٩-٠٦T10:30', '٢٠٢٦-٠٩-٠٦T10:30'],
            'a text that is not a date' => [$datetime, 'tomorrow', 'tomorrow'],
            'a text of 10000 characters' => [$datetime, str_repeat('a', 10000), str_repeat('a', 10000)],
            'a day read, in its own zone' => [$date, new DateTimeImmutable('2026-09-06 01:00', $tokyo), '2026-09-06'],
            'a day read of a year of five digits' => [$date, (new DateTimeImmutable('2026-09-06', $tokyo))->setDate(12026, 9, 6), null],
            'a day read before the year 1' => [$date, (new DateTimeImmutable('2026-09-06', $tokyo))->setDate(-5, 1, 1), null],
            'a day as a text' => [$date, '2026-09-06', '2026-09-06'],
            'a day as an array' => [$date, ['2026-09-06'], null],
            'a Day' => [$date, Day::of(2026, 9, 6), '2026-09-06'],
            'a Day in a field of a date and a time' => [$datetime, Day::of(2026, 9, 6), null],
            'a DayTime' => [$datetime, DayTime::fromString('2026-09-06T10:30'), '2026-09-06T10:30'],
            'a DayTime of a time that a zone skips' => [$datetime, DayTime::fromString('2026-09-06T00:30'), '2026-09-06T00:30'],
            'a DayTime in a field of a date' => [$date, DayTime::fromString('2026-09-06T10:30'), null],
            'a Month' => [['type' => 'string', 'format' => 'month'], Month::of(2026, 9), '2026-09'],
            'a Week' => [['type' => 'string', 'format' => 'week'], Week::of(2026, 36), '2026-W36'],
            'a Time' => [['type' => 'string', 'format' => 'time'], Time::of(10, 30), '10:30'],
            'a Time with seconds' => [['type' => 'string', 'format' => 'time'], Time::of(10, 30, 15), '10:30:15'],
            'a date read in a field of a time' => [['type' => 'string', 'format' => 'time'], new DateTimeImmutable('2026-09-06 10:30', $tokyo), '10:30'],
            'a Day in a field of a time' => [['type' => 'string', 'format' => 'time'], Day::of(2026, 9, 6), null],
            'a Month in a field of a week' => [['type' => 'string', 'format' => 'week'], Month::of(2026, 9), null],
        ];
    }

    /**
     * @param array<string, mixed> $property
     */
    #[Test]
    #[DataProvider('provideValues')]
    public function shouldShowTheValueThatTheFieldCanShow(array $property, mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->valueOf($property, $value));
    }
}
