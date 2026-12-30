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
use Derafu\Form\Contract\UiSchema\LabelInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Renderer\Support\RuleOptions;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Renderer for label elements.
 *
 * Label elements are used to display static text in a form.
 */
final class LabelRenderer implements ElementRendererInterface
{
    /**
     * @param UiSchemaRuleEvaluatorInterface|null $ruleEvaluator The evaluator
     * of the rules, to draw the label as its rule says. Without it the rule is
     * not drawn.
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
        // Check if the element is a LabelInterface.
        if (!$element instanceof LabelInterface) {
            throw new InvalidArgumentException([
                'Element must be an instance of {expected} in LabelRenderer, {given} given.',
                'expected' => LabelInterface::class,
                'given' => get_class($element),
            ]);
        }

        // Merge options.
        $finalOptions = array_merge($options, $element->getOptions());

        // Get label attributes.
        $reader = ArrayReader::fromArray($finalOptions);
        $labelAttr = $reader->getMapOf('label_attr', ValueType::scalar()) ?? [];
        $labelClass = isset($labelAttr['class']) ? (string) $labelAttr['class'] : 'form-label';

        // The rule of the label: the label carries it for the script, and it
        // is marked and, if its rule hides it, hidden when it is not active.
        $ruleOptions = RuleOptions::of($element, $form, $this->ruleEvaluator);
        $ruleAttrs = [];
        if (isset($ruleOptions['rule'])) {
            $ruleAttrs['data-rule'] = (string) json_encode($ruleOptions['rule']);
            $ruleAttrs['data-rule-inactive'] = isset($ruleOptions['rule_initially_inactive']);
        }
        $hidden = isset($ruleOptions['rule_initially_hidden']) ? ' d-none' : '';

        // Determine if this is a heading.
        $isHeading = $reader->getBool('heading') ?? false;
        $headingLevel = $reader->getInt('heading_level') ?? 3; // Default to h3

        // Generate HTML.
        if ($isHeading) {
            $ruleAttrString = '';
            foreach ($ruleAttrs as $name => $value) {
                if ($value === true) {
                    $ruleAttrString .= ' ' . $name;
                } elseif ($value !== false) {
                    $ruleAttrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES) . '"';
                }
            }

            $html = sprintf(
                '<h%d class="%s"%s>%s</h%d>',
                $headingLevel,
                htmlspecialchars($labelClass . $hidden),
                $ruleAttrString,
                $element->getText(),
                $headingLevel
            );
        } else {
            // Build HTML attributes string.
            $attrString = '';
            $attrs = array_merge(['class' => $labelClass], $labelAttr, $ruleAttrs);
            $attrs['class'] = $attrs['class'] . $hidden;

            foreach ($attrs as $name => $value) {
                if ($value === true) {
                    $attrString .= ' ' . $name;
                } elseif ($value !== false) {
                    $attrString .= ' ' . $name . '="' . htmlspecialchars((string)$value, ENT_QUOTES) . '"';
                }
            }

            $html = sprintf(
                '<label%s>%s</label>',
                $attrString,
                $element->getText()
            );
        }

        return $html;
    }
}
