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

use Derafu\Array\Exception\ArrayException;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Form;
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Translation\TranslatorFactory;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * A field of checkboxes: its search, which filters the options, its box that
 * checks all of them, and its options in groups.
 */
#[UsesClass(Form::class)]
#[UsesClass(FormRenderer::class)]
#[CoversClass(CheckboxWidgetRenderer::class)]
#[UsesClass(FormFactory::class)]
#[UsesClass(\Derafu\Form\Factory\ChoicesShorthand::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\SelectWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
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
#[UsesClass(\Derafu\Form\Renderer\Element\CategorizationRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\FormExtensionProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RequiredField::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\ControlId::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RuleOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\WidgetRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Translation\FormTranslationResourceProvider::class)]
final class CheckboxesWidgetRenderingTest extends TestCase
{
    /**
     * Three choices, in one list.
     */
    private const CHOICES = ['php' => 'PHP', 'js' => 'JavaScript', 'go' => 'Go'];

    /**
     * The same choices, in two groups.
     */
    private const GROUPS = [
        ['label' => 'Server', 'choices' => ['php' => 'PHP', 'go' => 'Go']],
        ['label' => 'Browser', 'choices' => ['js' => 'JavaScript']],
    ];

    /**
     * The form of one field `langs`, an array of texts drawn as checkboxes,
     * with these options in its control.
     *
     * @param array<string, mixed> $options
     * @param list<string>|null $value The checked values.
     * @param array<string, mixed> $property What is added to the property.
     */
    private function form(array $options, ?array $value = null, array $property = []): Form
    {
        $definition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => ['langs' => ['type' => 'array', 'items' => ['type' => 'string'], 'title' => 'Languages'] + $property],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/langs', 'options' => $options]],
            ],
        ];
        if ($value !== null) {
            $definition['data'] = ['langs' => $value];
        }

        $form = (new FormFactory())->create($definition);
        $this->assertInstanceOf(Form::class, $form);

        return $form;
    }

    /**
     * Draws the widget of the field `langs`.
     *
     * @param array<string, mixed> $options
     * @param list<string>|null $value
     */
    private function widget(array $options, ?array $value = null, ?CheckboxWidgetRenderer $renderer = null): Element
    {
        $form = $this->form($options, $value);
        $field = $form->getField('langs');
        $this->assertNotNull($field);
        $formRenderer = (new FormTestContainer())->getFormRenderer();
        $html = $renderer === null
            ? $formRenderer->render($form)
            : $renderer->render($field, ['renderer' => $formRenderer] + $field->getControl()->getOptions());

        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>' . $html . '</body></html>', LIBXML_NOERROR);
        $widget = $document->querySelector('.derafu-form-checkboxes-widget');
        $this->assertNotNull($widget, 'The field has no widget of checkboxes.');

        return $widget;
    }

    /**
     * The texts of the labels of the options, in their order.
     *
     * @return list<string>
     */
    private function labels(Element $root): array
    {
        $labels = [];
        foreach ($root->querySelectorAll('input[type="checkbox"][name]') as $option) {
            $label = $root->querySelector('label[for="' . $option->getAttribute('id') . '"]');
            $labels[] = trim($label->textContent ?? '');
        }

        return $labels;
    }

    private function element(Element $root, string $selector): Element
    {
        $element = $root->querySelector($selector);
        $this->assertNotNull($element, 'There is no ' . $selector . '.');

        return $element;
    }

    #[Test]
    public function aFieldWithoutOptionsHasOnlyItsCheckboxes(): void
    {
        $widget = $this->widget(['choices' => self::CHOICES]);

        $this->assertNull($widget->querySelector('.derafu-form-checkboxes-tools'));
        $this->assertNull($widget->querySelector('fieldset'));
        $this->assertSame(['PHP', 'JavaScript', 'Go'], $this->labels($widget));
        $this->assertSame(
            ['langs_0_field', 'langs_1_field', 'langs_2_field'],
            array_map(fn (Element $option) => $option->getAttribute('id'), iterator_to_array($widget->querySelectorAll('input[name="langs[]"]')))
        );
    }

    #[Test]
    public function theSearchIsAnInputWithoutNameThatSaysWhatItFilters(): void
    {
        $widget = $this->widget(['choices' => self::CHOICES, 'search' => true]);

        $search = $this->element($widget, '.derafu-form-checkboxes-tools input[type="search"]');
        $this->assertFalse($search->hasAttribute('name'));
        $this->assertSame('Search', $search->getAttribute('aria-label'));
        $this->assertSame('Search', $search->getAttribute('placeholder'));
        $options = $this->element($widget, '#' . $search->getAttribute('aria-controls'));
        $this->assertSame(['PHP', 'JavaScript', 'Go'], $this->labels($options));
        $empty = $this->element($widget, '.derafu-form-checkboxes-empty');
        $this->assertTrue($empty->hasAttribute('hidden'));
        $this->assertSame('No option matches the search.', trim($empty->textContent ?? ''));
        $this->assertNull($widget->querySelector('.derafu-form-checkboxes-all'));
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function provideThresholdsOfTheSearch(): array
    {
        return [
            'fewer options than the threshold' => [4, false],
            'as many options as the threshold' => [3, true],
            'more options than the threshold' => [1, true],
        ];
    }

    #[Test]
    #[DataProvider('provideThresholdsOfTheSearch')]
    public function theSearchWithAThresholdIsDrawnOnlyForThatManyOptions(int $threshold, bool $drawn): void
    {
        $widget = $this->widget(['choices' => self::CHOICES, 'search' => $threshold]);

        $this->assertSame($drawn, $widget->querySelector('input[type="search"]') !== null);
        $this->assertSame($drawn, $widget->querySelector('.derafu-form-checkboxes-tools') !== null);
    }

    #[Test]
    public function aSearchThatIsOffDrawsNothing(): void
    {
        $widget = $this->widget(['choices' => self::CHOICES, 'search' => false, 'select_all' => false]);

        $this->assertNull($widget->querySelector('.derafu-form-checkboxes-tools'));
        $this->assertNull($widget->querySelector('.derafu-form-checkboxes-empty'));
    }

    /**
     * @return array<string, array{list<string>, bool, string}>
     */
    public static function provideCheckedValues(): array
    {
        return [
            'none' => [[], false, '0/3'],
            'some' => [['js'], false, '1/3'],
            'all' => [['php', 'js', 'go'], true, '3/3'],
        ];
    }

    /**
     * @param list<string> $value
     */
    #[Test]
    #[DataProvider('provideCheckedValues')]
    public function theBoxThatChecksAllIsCheckedWhenAllAreAndTheCountSaysHowMany(array $value, bool $checked, string $count): void
    {
        $widget = $this->widget(['choices' => self::CHOICES, 'select_all' => true], $value);

        $all = $this->element($widget, '.derafu-form-checkboxes-tools input.derafu-form-checkboxes-all[type="checkbox"]');
        $this->assertFalse($all->hasAttribute('name'));
        $this->assertSame($checked, $all->hasAttribute('checked'));
        $this->assertSame('Select all', trim($this->element($widget, 'label[for="' . $all->getAttribute('id') . '"]')->textContent ?? ''));
        $counter = $this->element($widget, '.derafu-form-checkboxes-count');
        $this->assertSame($count, trim($counter->textContent ?? ''));
        $this->assertSame('polite', $counter->getAttribute('aria-live'));
        $this->assertNull($widget->querySelector('input[type="search"]'));
    }

    #[Test]
    public function theOptionsInGroupsAreAFieldsetForEachGroupInTheirOrder(): void
    {
        $widget = $this->widget(['choices' => self::GROUPS], ['js']);

        $groups = iterator_to_array($widget->querySelectorAll('fieldset.derafu-form-checkboxes-group'));
        $this->assertCount(2, $groups);
        $this->assertSame(['Server', 'Browser'], array_map(fn (Element $group) => trim($this->element($group, 'legend')->textContent ?? ''), $groups));
        $this->assertSame(['PHP', 'Go'], $this->labels($groups[0]));
        $this->assertSame(['JavaScript'], $this->labels($groups[1]));
        $this->assertSame(
            ['langs_0_field', 'langs_1_field', 'langs_2_field'],
            array_map(fn (Element $option) => $option->getAttribute('id'), iterator_to_array($widget->querySelectorAll('input[name="langs[]"]')))
        );
        $this->assertTrue($this->element($widget, '#langs_2_field')->hasAttribute('checked'));
        $this->assertFalse($this->element($widget, '#langs_0_field')->hasAttribute('checked'));
        $this->assertNull($widget->querySelector('.derafu-form-checkboxes-group-all'));
    }

    #[Test]
    public function eachGroupHasItsBoxThatChecksAllOfItsOptions(): void
    {
        $widget = $this->widget(['choices' => self::GROUPS, 'select_all' => true], ['js']);

        $boxes = iterator_to_array($widget->querySelectorAll('fieldset.derafu-form-checkboxes-group legend input.derafu-form-checkboxes-group-all[type="checkbox"]'));
        $this->assertCount(2, $boxes);
        $this->assertSame(['Select all in Server', 'Select all in Browser'], array_map(fn (Element $box) => $box->getAttribute('aria-label'), $boxes));
        $this->assertSame([false, true], array_map(fn (Element $box) => $box->hasAttribute('checked'), $boxes));
        $this->assertSame([false, false], array_map(fn (Element $box) => $box->hasAttribute('name'), $boxes));
        $this->assertSame('1/3', trim($this->element($widget, '.derafu-form-checkboxes-count')->textContent ?? ''));
    }

    #[Test]
    public function theSearchOfOptionsInGroupsFiltersAllTheGroups(): void
    {
        $widget = $this->widget(['choices' => self::GROUPS, 'search' => 3]);

        $search = $this->element($widget, 'input[type="search"]');
        $this->assertSame(['PHP', 'Go', 'JavaScript'], $this->labels($this->element($widget, '#' . $search->getAttribute('aria-controls'))));
    }

    #[Test]
    public function theTextsOfTheWidgetAreInTheLanguageOfTheTranslator(): void
    {
        $renderer = new CheckboxWidgetRenderer(TranslatorFactory::create('en', [], [new FormTranslationResourceProvider()]), 'es');

        $widget = $this->widget(['choices' => self::GROUPS, 'search' => true, 'select_all' => true], null, $renderer);

        $search = $this->element($widget, 'input[type="search"]');
        $this->assertSame('Buscar', $search->getAttribute('aria-label'));
        $this->assertSame('Buscar', $search->getAttribute('placeholder'));
        $all = $this->element($widget, '.derafu-form-checkboxes-all');
        $this->assertSame('Seleccionar todo', trim($this->element($widget, 'label[for="' . $all->getAttribute('id') . '"]')->textContent ?? ''));
        $this->assertSame('Seleccionar todo en Server', $this->element($widget, '.derafu-form-checkboxes-group-all')->getAttribute('aria-label'));
        $this->assertSame('Ninguna opción coincide con la búsqueda.', trim($this->element($widget, '.derafu-form-checkboxes-empty')->textContent ?? ''));
    }

    /**
     * @return array<string, array{array<string, mixed>, string, class-string<\Throwable>}>
     */
    public static function provideWrongOptions(): array
    {
        $groups = fn (mixed $groups) => ['choices' => self::CHOICES, 'choice_groups' => $groups];

        return [
            'a search that is a text' => [
                ['choices' => self::CHOICES, 'search' => '10'],
                'The option "search" of the control "#/properties/langs" must be a boolean or an integer greater than 0, string given.',
                TranslatableInvalidArgumentException::class,
            ],
            'a search of zero options' => [
                ['choices' => self::CHOICES, 'search' => 0],
                'The option "search" of the control "#/properties/langs" must be a boolean or an integer greater than 0, int given.',
                TranslatableInvalidArgumentException::class,
            ],
            'a search that is a list' => [
                ['choices' => self::CHOICES, 'search' => [3]],
                'The option "search" of the control "#/properties/langs" must be a boolean or an integer greater than 0, array given.',
                TranslatableInvalidArgumentException::class,
            ],
            'a box that checks all that is a text' => [
                ['choices' => self::CHOICES, 'select_all' => 'yes'],
                'The key "select_all" must be of type bool, string given.',
                ArrayException::class,
            ],
            'groups that are not a list' => [
                $groups('Server'),
                'The key "choice_groups" must be of type list<map>, string given.',
                ArrayException::class,
            ],
            'a group without label' => [
                $groups([['values' => ['php', 'js', 'go']]]),
                'The key "choice_groups.0.label" is required.',
                ArrayException::class,
            ],
            'a group with another key' => [
                $groups([['label' => 'All', 'values' => ['php', 'js', 'go'], 'icon' => 'x']]),
                'The key "choice_groups.0.icon" is not allowed; the allowed keys are: label, values.',
                ArrayException::class,
            ],
            'a group without values' => [
                $groups([['label' => 'All', 'values' => []], ['label' => 'Rest', 'values' => ['php', 'js', 'go']]]),
                'The group "All" of the control "#/properties/langs" has no choices.',
                TranslatableInvalidArgumentException::class,
            ],
            'a value that is not a choice' => [
                $groups([['label' => 'All', 'values' => ['php', 'js', 'go', 'rust']]]),
                'The group "All" of the control "#/properties/langs" has the value "rust", which is not one of its choices.',
                TranslatableInvalidArgumentException::class,
            ],
            'a value that is not a text nor a number' => [
                $groups([['label' => 'All', 'values' => ['php', 'js', 'go', true]]]),
                'The group "All" of the control "#/properties/langs" has the value "1", which is not one of its choices.',
                TranslatableInvalidArgumentException::class,
            ],
            'a value that is a boolean among choices that are a list' => [
                ['choices' => ['No', 'Yes'], 'choice_groups' => [['label' => 'All', 'values' => [0, true]]]],
                'The group "All" of the control "#/properties/langs" has the value "1", which is not one of its choices.',
                TranslatableInvalidArgumentException::class,
            ],
            'a choice in two groups' => [
                $groups([['label' => 'One', 'values' => ['php', 'js']], ['label' => 'Two', 'values' => ['js', 'go']]]),
                'The choice "js" of the control "#/properties/langs" is in more than one group.',
                TranslatableInvalidArgumentException::class,
            ],
            'a choice in no group' => [
                $groups([['label' => 'One', 'values' => ['php', 'js']]]),
                'The choice "go" of the control "#/properties/langs" is in no group.',
                TranslatableInvalidArgumentException::class,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @param class-string<\Throwable> $exception
     */
    #[Test]
    #[DataProvider('provideWrongOptions')]
    public function aWrongOptionOfTheWidgetIsAnError(array $options, string $message, string $exception): void
    {
        $field = $this->form($options)->getField('langs');
        $this->assertNotNull($field);

        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        (new FormTestContainer())->getFormRenderer()->renderWidget($field, $field->getControl()->getOptions());
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideWidgetsOfOneChoice(): array
    {
        return [
            'a select' => [['type' => 'string'], []],
            'radios' => [['type' => 'string'], ['type' => 'radio']],
            'a multiple select' => [['type' => 'array', 'items' => ['type' => 'string']], ['widget' => 'select']],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $options
     */
    #[Test]
    #[DataProvider('provideWidgetsOfOneChoice')]
    public function onlyTheCheckboxesDrawChoicesInGroups(array $property, array $options): void
    {
        $form = (new FormFactory())->create([
            'schema' => ['type' => 'object', 'properties' => ['lang' => $property]],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/lang', 'options' => ['choices' => self::GROUPS] + $options]],
            ],
        ]);
        $field = $form->getField('lang');
        $this->assertNotNull($field);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The control "#/properties/lang" has its choices in groups, which only the widget of checkboxes draws.');

        (new FormTestContainer())->getFormRenderer()->renderWidget($field, $field->getControl()->getOptions());
    }
}
