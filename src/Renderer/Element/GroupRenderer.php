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
use Derafu\Form\Contract\UiSchema\GroupInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Renderer\FormRenderer;
use Derafu\Form\Renderer\Support\RuleOptions;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for group elements.
 */
final class GroupRenderer implements ElementRendererInterface
{
    /**
     * @param UiSchemaRuleEvaluatorInterface|null $ruleEvaluator The evaluator
     * of the rules, to draw the group as its rule says (and the controls that it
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
        // Check if the element is a GroupInterface.
        if (!$element instanceof GroupInterface) {
            throw new InvalidArgumentException([
                'Element must be an instance of {expected} in GroupRenderer, {given} given.',
                'expected' => GroupInterface::class,
                'given' => get_class($element),
            ]);
        }

        // Get the main form renderer from options.
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRenderer) {
            throw new InvalidArgumentException(
                'The "renderer" in GroupRenderer must be an instance of FormRenderer.'
            );
        }

        // Get the child elements.
        $childElements = $element->getElements();
        $elementsHTML = [];

        // Render each child element
        $groupOptions = array_merge($options, $element->getOptions());
        $elementsOptions = ArrayReader::fromArray($groupOptions)->getListOf('elements_options', ValueType::map()) ?? [];

        // The rule of the group, that applies to the elements inside it.
        $ruleOptions = RuleOptions::of($element, $form, $this->ruleEvaluator);
        $childOptions = RuleOptions::forChildren($options, $ruleOptions);

        foreach ($childElements as $elementIndex => $childElement) {
            // Check if there are element-specific options.
            $elementOptions = $childOptions;

            // Get options for this element if available (using its index).
            if (isset($elementsOptions[$elementIndex])) {
                $elementOptions = array_merge($childOptions, $elementsOptions[$elementIndex]);
            }

            $elementsHTML[] = $formRenderer->renderElement(
                $childElement,
                $form,
                $elementOptions
            );
        }

        // Prepare context for template.
        $context = [
            'element' => $element,
            'form' => $form,
            'options' => array_merge($groupOptions, $ruleOptions),
            'elements_html' => $elementsHTML,
        ];

        // Render the template.
        return $formRenderer->getRenderer()->render(
            'form/element/group',
            $context
        );
    }
}
