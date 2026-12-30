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
use Derafu\Form\Renderer\Element\LabelRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\TestsForm\Fixture\FormTestContainer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The elements of the UI schema that are drawn by their own renderer: a label
 * (or a heading), the tabs of a categorization and a control with a rule.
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
#[CoversClass(LabelRenderer::class)]
#[CoversClass(CategorizationRenderer::class)]
#[CoversClass(ControlRenderer::class)]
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
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Renderer\Support\RuleOptions::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class ElementRenderersTest extends TestCase
{
    /**
     * Draws a form with these elements of the UI schema, and the field `name`.
     *
     * @param list<array<string, mixed>> $elements
     * @param array<string, mixed> $renderOptions
     */
    private function html(array $elements, array $renderOptions = [], string $schemaExtra = ''): string
    {
        $form = Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string', 'title' => 'Name'],
                    'flag' => ['type' => 'string'],
                    'secret' => ['type' => 'string', 'format' => 'password'],
                    'other' => ['type' => 'string'],
                ],
            ],
            'uischema' => ['type' => 'VerticalLayout', 'elements' => $elements],
        ]);

        return html_entity_decode((new FormTestContainer())->getFormRenderer()->render($form, $renderOptions));
    }

    /**
     * The `flag` field is empty: the condition of the rules is not met.
     *
     * @return array<string, mixed>
     */
    private function ruled(string $effect, string $scope = '#/properties/name'): array
    {
        return [
            'type' => 'Control',
            'scope' => $scope,
            'rule' => [
                'effect' => $effect,
                'condition' => ['scope' => '#/properties/flag', 'schema' => ['const' => 'yes']],
            ],
        ];
    }

    #[Test]
    public function shouldDrawALabelWithTheClassOfALabel(): void
    {
        $html = $this->html([['type' => 'Label', 'text' => 'Hello']]);

        $this->assertStringContainsString('<label class="form-label">Hello</label>', $html);
    }

    #[Test]
    public function shouldDrawALabelWithItsOwnOptions(): void
    {
        $html = $this->html([
            ['type' => 'Label', 'text' => 'Title', 'options' => ['heading' => true, 'heading_level' => 4]],
            ['type' => 'Label', 'text' => 'Text'],
        ]);

        $this->assertStringContainsString('<h4 class="form-label">Title</h4>', $html);
        $this->assertStringContainsString('<label class="form-label">Text</label>', $html);
    }

    #[Test]
    public function shouldDrawALabelWithItsOwnOptionsBeforeTheOnesThatAreGiven(): void
    {
        $html = $this->html(
            [['type' => 'Label', 'text' => 'Title', 'options' => ['label_attr' => ['class' => 'mine']]]],
            ['label_attr' => ['class' => 'given']]
        );

        $this->assertStringContainsString('<label class="mine">Title</label>', $html);
    }

    #[Test]
    public function shouldDrawALabelWithTheAttributesOfTheOptions(): void
    {
        $html = $this->html(
            [['type' => 'Label', 'text' => 'Hello']],
            ['label_attr' => ['data-x' => 'y', 'hidden' => true, 'title' => false]]
        );

        $this->assertStringContainsString('<label class="form-label" data-x="y" hidden>Hello</label>', $html);
    }

    #[Test]
    public function shouldDrawALabelWithTheClassOfTheOptions(): void
    {
        $html = $this->html([['type' => 'Label', 'text' => 'Hello']], ['label_attr' => ['class' => 'mine']]);

        $this->assertStringContainsString('<label class="mine">Hello</label>', $html);
    }

    #[Test]
    public function shouldDrawAHeadingOfLevelThreeUnlessTheLevelIsGiven(): void
    {
        $default = $this->html([['type' => 'Label', 'text' => 'Hello']], ['heading' => true]);
        $this->assertStringContainsString('<h3 class="form-label">Hello</h3>', $default);

        $level = $this->html([['type' => 'Label', 'text' => 'Hello']], ['heading' => true, 'heading_level' => 5]);
        $this->assertStringContainsString('<h5 class="form-label">Hello</h5>', $level);
    }

    #[Test]
    public function shouldDrawAHeadingWithAClassThatIsANumber(): void
    {
        $html = $this->html(
            [['type' => 'Label', 'text' => 'Hello']],
            ['heading' => true, 'label_attr' => ['class' => 5]]
        );

        $this->assertStringContainsString('<h3 class="5">Hello</h3>', $html);
    }

    #[Test]
    public function shouldDrawOnlyTheWidgetOfAControlWhenTheModeSaysSo(): void
    {
        $html = $this->html([['type' => 'Control', 'scope' => '#/properties/name']], ['render_mode' => 'widget']);

        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringNotContainsString('<label', $html);
        $this->assertStringNotContainsString('mb-3', $html);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tabs(string $categorizationOptions = ''): array
    {
        return [[
            'type' => 'Categorization',
            'options' => $categorizationOptions === '' ? [] : ['tab_style' => $categorizationOptions, 'categorization_attr' => ['class' => 'wide']],
            'elements' => [
                [
                    'type' => 'Category',
                    'label' => 'First tab',
                    'options' => ['category_attr' => ['class' => 'pane-one']],
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/name']],
                ],
                [
                    'type' => 'Category',
                    'label' => 'Second tab',
                    'elements' => [['type' => 'Control', 'scope' => '#/properties/other']],
                ],
            ],
        ]];
    }

    #[Test]
    public function shouldDrawEachCategoryAsATabWithItsElements(): void
    {
        $html = $this->html($this->tabs());

        $this->assertStringContainsString('class="mb-4"', $html);
        $this->assertStringContainsString('First tab', $html);
        $this->assertStringContainsString('Second tab', $html);
        $this->assertSame(1, preg_match('~<div class="[^"]*pane-one">(.*?)</div>\s*</div>~s', $html, $first));
        $pane = $first[1] ?? '';
        $this->assertStringContainsString('name="name"', $pane);
        $this->assertStringNotContainsString('name="other"', $pane);
        $this->assertStringContainsString('name="other"', $html);
        $this->assertSame(1, substr_count($html, 'nav-link active'));
    }

    #[Test]
    public function shouldDrawTheTabsWithTheOptionsOfTheCategorization(): void
    {
        $html = $this->html($this->tabs('vertical'));

        $this->assertStringContainsString('class="mb-4 wide"', $html);
        $this->assertStringContainsString('nav flex-column nav-pills', $html);
    }

    #[Test]
    public function shouldGiveTheElementsOfACategoryTheOptionsOfTheRender(): void
    {
        $html = $this->html($this->tabs(), ['attr' => ['data-from' => 'render']]);

        $this->assertMatchesRegularExpression('~<input[^>]*name="name"[^>]*data-from="render"~', $html);
        $this->assertMatchesRegularExpression('~<input[^>]*name="other"[^>]*data-from="render"~', $html);
    }

    #[Test]
    public function shouldGiveTheTabsTheOptionsOfTheRenderAndOfTheCategorization(): void
    {
        $html = $this->html($this->tabs('vertical'), ['categorization_attr' => ['class' => 'from-render'], 'vertical_col_width' => 4]);

        $this->assertStringContainsString('class="mb-4 wide"', $html);
        $this->assertStringContainsString('col-md-4', $html);
    }

    /**
     * @return array<string, array{string, bool, bool}>
     */
    public static function provideEffects(): array
    {
        return [
            'SHOW when the condition is not met' => ['SHOW', true, true],
            'HIDE when the condition is not met' => ['HIDE', false, false],
            'ENABLE when the condition is not met' => ['ENABLE', false, true],
            'DISABLE when the condition is not met' => ['DISABLE', false, false],
        ];
    }

    #[Test]
    #[DataProvider('provideEffects')]
    public function shouldHideAndDisableAFieldAccordingToItsRule(string $effect, bool $hidden, bool $disabled): void
    {
        $html = $this->html([$this->ruled($effect)]);

        // The row is a fieldset that carries the rule, and that disables the
        // field while its rule is not active.
        $this->assertSame(1, preg_match('~<fieldset class="mb-3[^"]*"[^>]*\bdata-rule="[^"]*"[^>]*>~', $html, $matches));
        $row = $matches[0] ?? '';
        $this->assertSame($hidden, str_contains($row, 'd-none'), 'The row is hidden.');
        $this->assertSame($disabled, (bool) preg_match('~\sdisabled[\s>]~', $row), 'The row is disabled.');
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*name="name"[^>]*\bdisabled\b~', $html);
    }

    #[Test]
    public function shouldDrawAPasswordWithTheButtonThatShowsIt(): void
    {
        $html = $this->html([['type' => 'Control', 'scope' => '#/properties/secret']]);
        $this->assertStringContainsString('FormFields.showPassword(this)', $html);

        $other = $this->html([['type' => 'Control', 'scope' => '#/properties/name']]);
        $this->assertStringNotContainsString('FormFields.showPassword', $other);
    }

    #[Test]
    public function shouldDrawAPasswordWithTheActionsThatTheControlSays(): void
    {
        $html = $this->html([['type' => 'Control', 'scope' => '#/properties/secret', 'options' => ['actions' => ['copy']]]]);

        $this->assertStringNotContainsString('FormFields.showPassword', $html);
        $this->assertStringContainsString('UI.copy(', $html);
    }

    #[Test]
    public function shouldDrawAGroupWithItsLabelAndTheIdOfItsElement(): void
    {
        $html = $this->html([[
            'type' => 'Group',
            'label' => 'Box',
            'elements' => [['type' => 'Control', 'scope' => '#/properties/name']],
        ]]);

        $this->assertMatchesRegularExpression('~<div class="card mb-4" id="[^"]+-card">~', $html);
        $this->assertStringContainsString('<h5 class="mb-0">Box</h5>', $html);
    }

    #[Test]
    public function shouldDrawAGroupWithTheAttributesOfTheRenderAndOfItsOptions(): void
    {
        $element = ['type' => 'Group', 'label' => 'Box', 'elements' => [['type' => 'Control', 'scope' => '#/properties/name']]];

        $fromRender = $this->html([$element], ['group_attr' => ['class' => 'from-render']]);
        $this->assertStringContainsString('card mb-4 from-render', $fromRender);

        $own = $this->html([$element + ['options' => ['group_attr' => ['class' => 'own']]]], ['group_attr' => ['class' => 'from-render']]);
        $this->assertStringContainsString('card mb-4 own', $own);
        $this->assertStringNotContainsString('card mb-4 from-render', $own);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function provideLayoutsWithElementsOptions(): array
    {
        $control = ['type' => 'Control', 'scope' => '#/properties/name'];
        $options = ['elements_options' => [['attr' => ['data-x' => 'y']]]];

        return [
            'a group' => [['type' => 'Group', 'label' => 'Box', 'options' => $options, 'elements' => [$control]]],
            'a horizontal layout' => [['type' => 'HorizontalLayout', 'options' => $options, 'elements' => [$control]]],
        ];
    }

    /**
     * @param array<string, mixed> $layout
     */
    #[Test]
    #[DataProvider('provideLayoutsWithElementsOptions')]
    public function shouldGiveEachElementTheOptionsOfTheRenderAndItsOwn(array $layout): void
    {
        $html = $this->html([$layout], ['widget_class' => 'from-render']);

        $this->assertMatchesRegularExpression('~<input[^>]*name="name"[^>]*class="form-control from-render"[^>]*data-x="y"~', $html);
    }

    #[Test]
    public function shouldDrawAVerticalLayoutWithTheAttributesOfTheRenderAndOfItsOptions(): void
    {
        $control = ['type' => 'Control', 'scope' => '#/properties/name'];

        $fromRender = $this->html([['type' => 'VerticalLayout', 'elements' => [$control]]], ['layout_attr' => ['class' => 'from-render']]);
        $this->assertStringContainsString('vstack gap-2 from-render', $fromRender);

        $own = $this->html(
            [['type' => 'VerticalLayout', 'options' => ['layout_attr' => ['class' => 'own']], 'elements' => [$control]]],
            ['layout_attr' => ['class' => 'from-render']]
        );
        $this->assertStringContainsString('vstack gap-2 own', $own);
        // Only the layout of the form, that has no options of its own, has it.
        $this->assertSame(1, substr_count($own, 'from-render'));
    }
}
