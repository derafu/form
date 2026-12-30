<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Support;

use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\UiSchemaRuleEvaluatorInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Data\FieldPath;
use Derafu\Form\UiSchema\UiSchemaRuleEffect;

/**
 * The options with which an element of the UI schema is drawn because of its
 * rule. The rule sees the value that each field shows, as the script of the
 * rules does.
 *
 * The element carries its rule (`rule`) so that the script of the rules follows
 * the changes. An element whose rule is not active is marked
 * (`rule_initially_inactive`), and it is hidden (`rule_initially_hidden`) if
 * its rule is about the visibility (SHOW, HIDE). The controls inside an element
 * whose rule is not active are disabled: the elements tell it to the ones that
 * they contain (`rule_container_inactive`).
 */
final class RuleOptions
{
    /**
     * The options of an element because of its rule. There are none when the
     * element has no rule or when there is no evaluator.
     *
     * @param UiSchemaElementInterface $element The element.
     * @param FormInterface $form The form, with the data that the rule sees.
     * @param UiSchemaRuleEvaluatorInterface|null $evaluator The evaluator of
     * the rules.
     * @return array{rule?: array<string, mixed>, rule_initially_inactive?: true, rule_initially_hidden?: true}
     */
    public static function of(
        UiSchemaElementInterface $element,
        FormInterface $form,
        ?UiSchemaRuleEvaluatorInterface $evaluator
    ): array {
        $rule = $element->getRule();
        if ($rule === null || $evaluator === null) {
            return [];
        }

        $options = ['rule' => $rule->toArray()];

        if (!$evaluator->isActive($rule, self::valuesOf($form))) {
            $options['rule_initially_inactive'] = true;

            $effect = $rule->getEffect();
            if ($effect === UiSchemaRuleEffect::SHOW || $effect === UiSchemaRuleEffect::HIDE) {
                $options['rule_initially_hidden'] = true;
            }
        }

        return $options;
    }

    /**
     * The values that the rules see when the form is drawn: the one that each
     * field shows (its data, or the default of its property), and `false` for
     * a boolean without a value (a checkbox that is not checked).
     *
     * @return array<array-key, mixed>
     */
    private static function valuesOf(FormInterface $form): array
    {
        $values = $form->getData()?->all() ?? [];
        foreach ($form->getFields() as $name => $field) {
            $value = $field->getData();
            if ($value === null && $field->getProperty()->getType() === 'boolean') {
                $value = false;
            }
            $values = FieldPath::set($values, $name, $value);
        }

        return $values;
    }

    /**
     * The options that an element passes to the elements that it contains: the
     * ones that it got, and that they are inside an element whose rule is not
     * active, when the rule of the element is not.
     *
     * @param array<string, mixed> $options The options that the element got.
     * @param array<string, mixed> $ruleOptions The options of the element
     * because of its rule.
     * @return array<string, mixed>
     */
    public static function forChildren(array $options, array $ruleOptions): array
    {
        if (($ruleOptions['rule_initially_inactive'] ?? false) === true) {
            $options['rule_container_inactive'] = true;
        }

        return $options;
    }

    /**
     * Whether the controls of an element are disabled because of a rule: its
     * own or the one of an element that contains it.
     *
     * @param array<string, mixed> $options The options of the element, with
     * the ones of its rule.
     */
    public static function disables(array $options): bool
    {
        return ($options['rule_initially_inactive'] ?? false) === true
            || ($options['rule_container_inactive'] ?? false) === true;
    }
}
