<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Element;

use Derafu\Array\ArrayReader;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\UiSchemaRuleEvaluatorInterface;
use Derafu\Form\Contract\Renderer\ElementRendererInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\UiSchema\ControlInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Renderer\Support\InputActionResolver;
use Derafu\Form\Renderer\Support\RuleOptions;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;

/**
 * Renderer for control elements.
 *
 * Controls are UI elements that render form fields (inputs, selects, etc).
 *
 * When a UiSchemaRuleEvaluator is provided, the renderer also evaluates the
 * control's rule against the form's current data to determine the initial
 * visibility and disabled state of the field:
 *
 *   - The row of a control with a rule is a fieldset, disabled while its rule
 *     is not active, so that no control of the field is checked nor sent; a
 *     SHOW / HIDE rule also hides the row (Bootstrap's "d-none" class).
 *   - The field is disabled too when it is inside an element (a layout, a
 *     group, a category...) whose rule is not active: that element is a
 *     fieldset that is disabled.
 *
 * The rule is serialised as a "data-rule" attribute so that client-side JS
 * can react to field changes without a full page reload.
 */
final class ControlRenderer implements ElementRendererInterface
{
    private readonly InputActionResolver $actionResolver;

    /**
     * @param UiSchemaRuleEvaluatorInterface|null $ruleEvaluator Optional
     * evaluator for computing initial render state from UI schema rules.
     * When null the renderer skips rule evaluation entirely (backwards
     * compatible with code that instantiates ControlRenderer directly).
     * @param InputActionResolver|null $actionResolver Optional resolver for
     * the `options.actions` input-group buttons (e.g. toggle password,
     * copy). When null a default instance is created.
     */
    public function __construct(
        private readonly ?UiSchemaRuleEvaluatorInterface $ruleEvaluator = null,
        ?InputActionResolver $actionResolver = null,
    ) {
        $this->actionResolver = $actionResolver ?? new InputActionResolver();
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(
        UiSchemaElementInterface $element,
        FormInterface $form,
        array $options = []
    ): string {
        // Check if the element is a control.
        if (!$element instanceof ControlInterface) {
            throw new InvalidArgumentException([
                'Element must be an instance of {expected} in ControlRenderer, {given} given.',
                'expected' => ControlInterface::class,
                'given' => get_class($element),
            ]);
        }

        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in ControlRenderer must be an instance of FormRendererInterface.'
            );
        }

        // Find the field from the form using the property name.
        $propertyName = $element->getPropertyName();
        $field = $form->getField($propertyName);

        if (!$field) {
            throw new InvalidArgumentException([
                'Field with property name "{name}" not found in form.',
                'name' => $propertyName,
            ]);
        }

        // Merge the options that are passed with the ones of the control: the
        // control decides, as in every element.
        $fieldOptions = array_merge($options, $element->getOptions());

        // What the form says about the asterisk of the required fields
        // (`hide_required_asterisk`) and about the browser asking for them
        // (`native_required`) is in the field, and the options that are passed
        // or the ones of the control override it. They must be booleans.
        foreach (['hide_required_asterisk', 'native_required'] as $key) {
            ArrayReader::fromArray($fieldOptions)->getBool($key);
        }

        // The rule of the control: its row carries it, and it disables (and
        // hides) the controls of the field while it is not active.
        $fieldOptions = array_merge($fieldOptions, RuleOptions::of($element, $form, $this->ruleEvaluator));

        // A password widget gets a show/hide toggle by default, unless the
        // control already declares its own `actions`.
        if (
            !isset($fieldOptions['actions'])
            && $field->getWidget()->getType() === 'password'
        ) {
            $fieldOptions['actions'] = ['toggle-password'];
        }

        // Resolve `actions` (if any) into ready-to-render button definitions
        // (icon, accessible label and onclick handler).
        $fieldOptions['actions'] = $this->actionResolver->resolve(
            $fieldOptions['actions'] ?? [],
            $field
        );

        // Determine if we need to render a full field or just the widget.
        $renderMode = $options['render_mode'] ?? 'row';

        // Render based on the mode.
        if ($renderMode === 'widget') {
            // Render just the widget.
            return $formRenderer->renderWidget($field, $fieldOptions);
        } else {
            // Render the complete field.
            return $formRenderer->renderRow($field, $fieldOptions);
        }
    }
}
