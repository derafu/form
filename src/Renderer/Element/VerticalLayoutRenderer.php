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

use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\UiSchemaRuleEvaluatorInterface;
use Derafu\Form\Contract\Renderer\ElementRendererInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Contract\UiSchema\VerticalLayoutInterface;
use Derafu\Form\Renderer\Support\RuleOptions;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;

/**
 * Renderer for vertical layout elements.
 */
final class VerticalLayoutRenderer implements ElementRendererInterface
{
    /**
     * @param UiSchemaRuleEvaluatorInterface|null $ruleEvaluator The evaluator
     * of the rules, to draw the layout as its rule says (and the controls that it
     * contains). Without it the rule is not drawn.
     */
    public function __construct(
        private readonly ?UiSchemaRuleEvaluatorInterface $ruleEvaluator = null,
    ) {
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
        // Check if the element is a VerticalLayoutInterface.
        if (!$element instanceof VerticalLayoutInterface) {
            throw new InvalidArgumentException([
                'Element must be an instance of {expected} in VerticalLayoutRenderer, {given} given.',
                'expected' => VerticalLayoutInterface::class,
                'given' => get_class($element),
            ]);
        }

        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in VerticalLayoutRenderer must be an instance of FormRendererInterface.'
            );
        }

        // The rule of the layout: the layout carries it, and it disables (and
        // hides) the elements inside it while it is not active.
        $ruleOptions = RuleOptions::of($element, $form, $this->ruleEvaluator);

        // Prepare context for template.
        $context = [
            'element' => $element,
            'form' => $form,
            'options' => array_merge($options, $element->getOptions(), $ruleOptions),
            // Render child elements.
            'elements_html' => $formRenderer->renderElements(
                $element->getElements(),
                $form,
                $options
            ),
        ];

        // Render the template.
        return $formRenderer->getRenderer()->render(
            'form/element/vertical_layout',
            $context
        );
    }
}
