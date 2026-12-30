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

use Derafu\Form\Form;
use Derafu\Form\Renderer\Element\CategorizationRenderer;
use Derafu\Form\Renderer\Element\ControlRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * An element with a rule that has controls (the row of a control, a layout, a
 * group, a categorization, a category) is a fieldset that carries its rule for
 * the script: it is disabled while its rule is not active, so that the browser
 * neither checks nor sends any control inside it (as the server skips them),
 * and it is hidden when its rule hides it. A label with a rule is hidden when
 * its rule hides it.
 */
#[UsesClass(\Derafu\Form\UiSchema\Label::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[UsesClass(\Derafu\Form\Processor\UiSchemaRuleEvaluator::class)]
#[UsesClass(\Derafu\Form\UiSchema\Categorization::class)]
#[UsesClass(\Derafu\Form\UiSchema\Category::class)]
#[UsesClass(\Derafu\Form\UiSchema\ConditionSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaCompositeCondition::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaCondition::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaRule::class)]
#[UsesClass(\Derafu\Form\UiSchema\Group::class)]
#[UsesClass(\Derafu\Form\UiSchema\HorizontalLayout::class)]
#[CoversClass(CategorizationRenderer::class)]
#[CoversClass(ControlRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Support\RuleOptions::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[CoversClass(\Derafu\Form\Renderer\Element\VerticalLayoutRenderer::class)]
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
#[UsesClass(\Derafu\Form\Renderer\FormExtensionProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTemplatePathProvider::class)]
#[UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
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
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class ElementRulesRenderingTest extends TestCase
{
    /**
     * A rule that is active when `flag` is `yes`.
     *
     * @return array<string, mixed>
     */
    private static function rule(string $effect = 'SHOW'): array
    {
        return ['effect' => $effect, 'condition' => ['scope' => '#/properties/flag', 'schema' => ['const' => 'yes']]];
    }

    /**
     * Draws a form with the field `flag` and these elements.
     *
     * @param list<array<string, mixed>> $elements
     * @param array<string, mixed> $renderOptions
     * @param array<string, mixed> $data The data of the other fields.
     */
    private function document(array $elements, string $flag = '', array $renderOptions = [], array $data = []): HTMLDocument
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'flag' => ['type' => 'string'],
                    'name' => ['type' => 'string'],
                    'other' => ['type' => 'string'],
                    'check' => ['type' => 'boolean'],
                    'preset' => ['type' => 'string', 'default' => 'yes'],
                    'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'items' => ['type' => 'array', 'items' => [
                        'type' => 'object',
                        'properties' => ['title' => ['type' => 'string']],
                    ]],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/flag'], ...$elements],
            ],
            'data' => ['flag' => $flag] + $data,
        ]);

        $html = (new FormTestContainer())->getFormRenderer()->render($form, $renderOptions);

        return HTMLDocument::createFromString('<!DOCTYPE html><html><body>' . $html . '</body></html>', LIBXML_NOERROR);
    }

    private function input(HTMLDocument $document, string $name): Element
    {
        $input = $document->querySelector('[name="' . $name . '"]');
        $this->assertNotNull($input);

        return $input;
    }

    /**
     * The element with a rule that contains the input of the field.
     */
    private function ruled(HTMLDocument $document, string $name): Element
    {
        $element = $this->input($document, $name)->parentElement;
        while ($element !== null && !$element->hasAttribute('data-rule')) {
            $element = $element->parentElement;
        }
        $this->assertNotNull($element, 'No element with a rule contains the field.');

        return $element;
    }

    /**
     * Whether the browser sees a control as disabled (HTML): it has its own
     * `disabled`, or a fieldset that is disabled contains it. The elements that
     * are drawn have no legend with controls, the only part of a fieldset that
     * it does not disable.
     */
    private function disabled(Element $control): bool
    {
        return $control->hasAttribute('disabled') || $control->closest('fieldset[disabled]') !== null;
    }

    private function isFieldset(Element $element): bool
    {
        return $element->localName === 'fieldset';
    }

    private function hidden(Element $element): bool
    {
        return in_array('d-none', explode(' ', $element->getAttribute('class') ?? ''), true);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideContainers(): array
    {
        $name = ['type' => 'Control', 'scope' => '#/properties/name'];

        return [
            'a vertical layout' => [['type' => 'VerticalLayout', 'elements' => [$name]]],
            'a horizontal layout' => [['type' => 'HorizontalLayout', 'elements' => [$name]]],
            'a group' => [['type' => 'Group', 'label' => 'G', 'elements' => [$name]]],
            'a categorization' => [['type' => 'Categorization', 'elements' => [['type' => 'Category', 'label' => 'A', 'elements' => [$name]]]]],
        ];
    }

    /**
     * @param array<string, mixed> $container
     */
    #[Test]
    #[DataProvider('provideContainers')]
    public function shouldHideAndDisableWhatIsInsideAnElementThatItsRuleHides(array $container): void
    {
        $document = $this->document([$container + ['rule' => self::rule()]]);
        $element = $this->ruled($document, 'name');

        $this->assertSame(self::rule(), json_decode((string) $element->getAttribute('data-rule'), true));
        $this->assertTrue($this->isFieldset($element));
        $this->assertTrue($this->hidden($element));
        $this->assertTrue($element->hasAttribute('disabled'));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
    }

    /**
     * @param array<string, mixed> $container
     */
    #[Test]
    #[DataProvider('provideContainers')]
    public function shouldShowWhatIsInsideAnElementThatItsRuleShows(array $container): void
    {
        $document = $this->document([$container + ['rule' => self::rule()]], 'yes');
        $element = $this->ruled($document, 'name');

        $this->assertTrue($this->isFieldset($element));
        $this->assertFalse($this->hidden($element));
        $this->assertFalse($element->hasAttribute('disabled'));
        $this->assertFalse($this->disabled($this->input($document, 'name')));
    }

    /**
     * @param array<string, mixed> $container
     */
    #[Test]
    #[DataProvider('provideContainers')]
    public function shouldDisableWithoutHidingWhatIsInsideAnElementThatItsRuleDoesNotEnable(array $container): void
    {
        $document = $this->document([$container + ['rule' => self::rule('ENABLE')]]);
        $element = $this->ruled($document, 'name');

        $this->assertTrue($this->isFieldset($element));
        $this->assertFalse($this->hidden($element));
        $this->assertTrue($element->hasAttribute('disabled'));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
    }

    /**
     * The controls that a widget draws besides its input: the chips of a field
     * of chips, and the rows and the buttons of a collection.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideWidgetsWithMoreControls(): array
    {
        return [
            'a field of chips' => [
                ['type' => 'Control', 'scope' => '#/properties/tags', 'options' => ['type' => 'chips']],
                ['tags' => ['a', 'b']],
            ],
            'a collection' => [
                ['type' => 'Control', 'scope' => '#/properties/items'],
                ['items' => [['title' => 'a']]],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $control
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('provideWidgetsWithMoreControls')]
    public function shouldDisableEveryControlOfAWidgetInsideAnElementWhoseRuleIsNotActive(array $control, array $data): void
    {
        $document = $this->document([['type' => 'Group', 'label' => 'G', 'rule' => self::rule('ENABLE'), 'elements' => [$control]]], '', [], $data);
        $group = $this->element($document, '[data-rule]');

        $controls = $group->querySelectorAll('input, select, textarea, button');
        $this->assertGreaterThan(2, count($controls));
        foreach ($controls as $element) {
            $this->assertTrue($this->disabled($element), (string) $element->getAttribute('name') . (string) $element->getAttribute('class'));
        }
    }

    #[Test]
    public function shouldDisableAControlWhoseRuleIsActiveInsideAnElementWhoseRuleIsNot(): void
    {
        $document = $this->document([[
            'type' => 'Group',
            'label' => 'G',
            'rule' => self::rule(),
            'elements' => [[
                'type' => 'HorizontalLayout',
                'elements' => [['type' => 'Control', 'scope' => '#/properties/name', 'rule' => self::rule('HIDE')]],
            ]],
        ]]);

        $row = $this->ruled($document, 'name');
        $this->assertFalse($row->hasAttribute('disabled'));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function provideLabels(): array
    {
        return [
            'a label' => [['type' => 'Label', 'text' => 'Note'], 'label'],
            'a heading' => [['type' => 'Label', 'text' => 'Note'], 'h3'],
        ];
    }

    /**
     * @param array<string, mixed> $label
     */
    #[Test]
    #[DataProvider('provideLabels')]
    public function shouldHideALabelThatItsRuleHides(array $label, string $tag): void
    {
        $document = $this->document([$label + ['rule' => self::rule()]], '', ['heading' => $tag !== 'label']);
        $element = $this->element($document, $tag . '[data-rule]');

        $this->assertSame('Note', $element->textContent);
        $this->assertSame(self::rule(), json_decode((string) $element->getAttribute('data-rule'), true));
        $this->assertTrue($this->hidden($element));
    }

    /**
     * @param array<string, mixed> $label
     */
    #[Test]
    #[DataProvider('provideLabels')]
    public function shouldShowALabelThatItsRuleShows(array $label, string $tag): void
    {
        $document = $this->document([$label + ['rule' => self::rule()]], 'yes', ['heading' => $tag !== 'label']);
        $element = $this->element($document, $tag . '[data-rule]');

        $this->assertFalse($this->hidden($element));
    }

    /**
     * The trigger has no data: the rule sees what its field shows.
     *
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideTriggersWithoutData(): array
    {
        return [
            'a checkbox that is not checked is false' => [
                ['type' => 'Control', 'scope' => '#/properties/check'],
                ['scope' => '#/properties/check', 'schema' => ['const' => false]],
            ],
            'a field shows the default of its property' => [
                ['type' => 'Control', 'scope' => '#/properties/preset'],
                ['scope' => '#/properties/preset', 'schema' => ['const' => 'yes']],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $trigger
     * @param array<string, mixed> $condition
     */
    #[Test]
    #[DataProvider('provideTriggersWithoutData')]
    public function shouldSeeTheValueThatTheTriggerShows(array $trigger, array $condition): void
    {
        $document = $this->document([
            $trigger,
            ['type' => 'Group', 'label' => 'G', 'rule' => ['effect' => 'SHOW', 'condition' => $condition], 'elements' => [
                ['type' => 'Control', 'scope' => '#/properties/name'],
            ]],
        ]);
        $element = $this->ruled($document, 'name');

        $this->assertFalse($this->hidden($element));
        $this->assertFalse($this->disabled($this->input($document, 'name')));
    }

    #[Test]
    public function shouldDisableTheRowOfAControlWhoseRuleIsNotActive(): void
    {
        $document = $this->document([['type' => 'Control', 'scope' => '#/properties/name', 'rule' => self::rule('ENABLE')]]);
        $row = $this->ruled($document, 'name');

        $this->assertTrue($this->isFieldset($row));
        $this->assertTrue($row->hasAttribute('disabled'));
        $this->assertFalse($this->hidden($row));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
    }

    /**
     * Draws a form with the fields `name` (a text) and `shown`, whose control
     * has the rule, and the property `mode`, that has no control.
     *
     * @param array<string, mixed> $condition The condition of the rule.
     * @param array<string, mixed>|null $data The data of the form.
     */
    private function shownField(array $condition, ?array $data): Element
    {
        $definition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'mode' => ['type' => 'string'],
                    'name' => ['type' => 'string'],
                    'shown' => ['type' => 'string'],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/name'],
                    ['type' => 'Control', 'scope' => '#/properties/shown', 'rule' => ['effect' => 'SHOW', 'condition' => $condition]],
                ],
            ],
        ];
        if ($data !== null) {
            $definition['data'] = $data;
        }

        $html = (new FormTestContainer())->getFormRenderer()->render(Form::fromArray($definition));
        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>' . $html . '</body></html>', LIBXML_NOERROR);
        $row = $this->input($document, 'shown')->closest('[data-rule]');
        $this->assertNotNull($row);

        return $row;
    }

    #[Test]
    public function shouldEvaluateARuleOnAPropertyWithoutAControlWithTheDataOfTheForm(): void
    {
        $row = $this->shownField(['scope' => '#/properties/mode', 'schema' => ['const' => 'yes']], ['mode' => 'yes']);

        $this->assertFalse($this->hidden($row));
        $this->assertFalse($this->disabled($row));
    }

    #[Test]
    public function shouldEvaluateTheRulesOfAFormWithoutData(): void
    {
        $row = $this->shownField(['scope' => '#/properties/mode', 'schema' => ['const' => 'yes']], null);

        $this->assertTrue($this->hidden($row));
        $this->assertTrue($this->disabled($row));
    }

    #[Test]
    public function shouldNotEvaluateATextWithoutAValueAsAnUncheckedCheckbox(): void
    {
        $row = $this->shownField(['scope' => '#/properties/name', 'schema' => ['const' => false]], null);

        $this->assertTrue($this->hidden($row));
        $this->assertTrue($this->disabled($row));
    }

    #[Test]
    public function shouldNotDrawAFieldsetForAnElementWithoutARule(): void
    {
        $document = $this->document([['type' => 'Group', 'label' => 'G', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]]]);

        $this->assertNull($this->input($document, 'name')->closest('fieldset'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideTabStyles(): array
    {
        return ['horizontal tabs' => ['horizontal'], 'vertical tabs' => ['vertical']];
    }

    /**
     * The tabs of a categorization whose first category is hidden by its rule.
     */
    private function tabs(string $style, string $effect = 'SHOW'): HTMLDocument
    {
        return $this->document([[
            'type' => 'Categorization',
            'options' => ['tab_style' => $style],
            'elements' => [
                [
                    'type' => 'Category',
                    'label' => 'First',
                    'options' => ['id' => 'first'],
                    'rule' => self::rule($effect),
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/name']],
                ],
                [
                    'type' => 'Category',
                    'label' => 'Second',
                    'options' => ['id' => 'second'],
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/other']],
                ],
            ],
        ]]);
    }

    private function element(HTMLDocument $document, string $selector): Element
    {
        $element = $document->querySelector($selector);
        $this->assertNotNull($element, $selector);

        return $element;
    }

    #[Test]
    #[DataProvider('provideTabStyles')]
    public function shouldHideTheTabOfACategoryThatItsRuleHides(string $style): void
    {
        $document = $this->tabs($style);
        $pane = $this->element($document, '#first');
        $button = $this->element($document, '#first-tab');
        $tab = $style === 'horizontal' ? $button->parentElement : $button;

        $this->assertSame(self::rule(), json_decode((string) $pane->getAttribute('data-rule'), true));
        $this->assertTrue($this->isFieldset($pane));
        $this->assertTrue($this->hidden($pane));
        $this->assertTrue($pane->hasAttribute('disabled'));
        $this->assertNotNull($tab);
        $this->assertTrue($this->hidden($tab));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
        $this->assertFalse($this->disabled($this->input($document, 'other')));
    }

    #[Test]
    #[DataProvider('provideTabStyles')]
    public function shouldOpenTheFirstTabThatIsShown(string $style): void
    {
        $document = $this->tabs($style);

        $this->assertStringNotContainsString('active', (string) $this->element($document, '#first-tab')->getAttribute('class'));
        $this->assertSame('false', $this->element($document, '#first-tab')->getAttribute('aria-selected'));
        $this->assertStringNotContainsString('active', (string) $this->element($document, '#first')->getAttribute('class'));
        $this->assertStringContainsString('active', (string) $this->element($document, '#second-tab')->getAttribute('class'));
        $this->assertSame('true', $this->element($document, '#second-tab')->getAttribute('aria-selected'));
        $this->assertStringContainsString('show active', (string) $this->element($document, '#second')->getAttribute('class'));
    }

    #[Test]
    #[DataProvider('provideTabStyles')]
    public function shouldShowTheTabOfACategoryThatItsRuleDoesNotEnable(string $style): void
    {
        $document = $this->tabs($style, 'ENABLE');
        $button = $this->element($document, '#first-tab');
        $tab = $style === 'horizontal' ? $button->parentElement : $button;

        $this->assertNotNull($tab);
        $this->assertFalse($this->hidden($tab));
        $this->assertStringContainsString('active', (string) $button->getAttribute('class'));
        $this->assertTrue($this->element($document, '#first')->hasAttribute('disabled'));
        $this->assertTrue($this->disabled($this->input($document, 'name')));
    }
}
