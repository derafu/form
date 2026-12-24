<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Testing;

use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\RuleSet;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\FormDataProcessorInterface;
use Derafu\Form\Contract\Processor\ProcessResultInterface;
use Derafu\Form\Contract\Rules\FormRulesInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Form\Data\FieldPath;
use Throwable;

/**
 * The processor of the forms for the tests of a project: it decorates the real
 * one, processes as it does, and records in FormSubmissions that the form was
 * sent, the rules of each of its fields, whether the data was valid and which
 * rules the data broke.
 *
 * The rules are the ones that the processor applied: the ones of the schema,
 * the control and the `rules` section of the definition, of each field and of
 * the items of a field (`roles.*`). The rule that a field broke is the one that
 * rejected its value: the first one that fails in the order in which the data
 * processor of the form validates.
 *
 * Only the forms that RecordingFormLoader loaded are recorded: they are the
 * ones that have a name.
 */
final class RecordingFormDataProcessor implements FormDataProcessorInterface
{
    /**
     * @param FormDataProcessorInterface $inner The processor that it decorates.
     * @param ProcessorInterface $processor The data processor that checks each
     * rule of a field.
     */
    public function __construct(
        private readonly FormDataProcessorInterface $inner,
        private readonly ProcessorInterface $processor,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function withContext(ProcessorContext $context): static
    {
        return new self($this->inner->withContext($context), $this->processor->withContext($context));
    }

    /**
     * {@inheritDoc}
     */
    public function process(FormInterface $form, array $data = []): ProcessResultInterface
    {
        $result = $this->inner->process($form, $data);
        $name = FormSubmissions::nameOf($form);
        if ($name === null) {
            return $result;
        }

        FormSubmissions::sent($name);
        $rules = self::rulesOf($form);
        foreach ($rules as $field => $set) {
            foreach ($set['validate'] ?? [] as $rule) {
                FormSubmissions::rule($name, $field, self::ruleName($rule));
            }
        }

        if ($result->isValid()) {
            FormSubmissions::valid($name);

            return $result;
        }

        // Without data, the processor processes the data of the request.
        if (empty($data)) {
            $data = array_merge($_POST, $_FILES);
        }

        foreach (array_keys($result->getErrors()) as $path) {
            $field = (string) preg_replace('/\.\d+(?=\.|$)/', '.*', $path);
            $rule = $this->brokenRule(FieldPath::get($data, $path), $rules[$field] ?? []);
            if ($rule !== null) {
                FormSubmissions::broken($name, $field, self::ruleName($rule));
            }
        }

        return $result;
    }

    /**
     * The rule that rejected a value: the first one that fails in the order in
     * which the processor validates, as the processor does (it stops at the
     * first rule that fails).
     *
     * When the cast rejects the value (a text where a number goes), the value
     * is not of the type of the field, and the rule is the first one that the
     * value fails as it came: the one of the type (`int`).
     *
     * @param array{cast?: string, transform?: list<string>, sanitize?: list<string>, validate?: list<string>} $set
     */
    private function brokenRule(mixed $value, array $set): ?string
    {
        $prepare = new RuleSet($set['cast'] ?? null, $set['transform'] ?? [], $set['sanitize'] ?? [], []);
        $prepared = $this->rejects($value, $prepare, []) === null;
        $rule = $this->rejects($value, $prepared ? $prepare : new RuleSet(null, [], [], []), $set['validate'] ?? []);

        return $rule === '' ? null : $rule;
    }

    /**
     * The first of the validations that rejects the value, after the cast, the
     * transformers and the sanitizers of $prepare; null if none rejects it.
     *
     * With no validations, it says whether $prepare itself rejects the value
     * (an empty text, as the rule).
     *
     * @param list<string> $validate
     */
    private function rejects(mixed $value, RuleSet $prepare, array $validate): ?string
    {
        for ($count = 0; $count <= count($validate); $count++) {
            try {
                $this->processor->process($value, new RuleSet(
                    $prepare->cast,
                    $prepare->transform,
                    $prepare->sanitize,
                    array_slice($validate, 0, $count),
                ));
            } catch (Throwable) {
                return $validate[$count - 1] ?? '';
            }
        }

        return null;
    }

    /**
     * The rules that the processor applied, by the pattern of what they apply
     * to: a field (`name`), the items of a list (`roles.*`) and the properties
     * of the objects of a list (`contacts.*.email`), as the processor walks
     * them.
     *
     * @return array<string, array{cast?: string, transform?: list<string>, sanitize?: list<string>, validate?: list<string>}>
     */
    private static function rulesOf(FormInterface $form): array
    {
        $rules = [];
        foreach ($form->getFields() as $name => $field) {
            self::collectRules($field->getProperty(), (string) $name, $form->getRules(), $rules);
        }

        return $rules;
    }

    /**
     * Collects the rules of a pattern and of what is inside it.
     *
     * @param array<string, array{cast?: string, transform?: list<string>, sanitize?: list<string>, validate?: list<string>}> $rules
     */
    private static function collectRules(?PropertySchemaInterface $schema, string $pattern, FormRulesInterface $formRules, array &$rules): void
    {
        if (isset($formRules[$pattern])) {
            /** @var array{cast?: string, transform?: list<string>, sanitize?: list<string>, validate?: list<string>} $set */
            $set = $formRules[$pattern];
            $rules[$pattern] = $set;
        }

        if ($schema instanceof ArraySchemaInterface) {
            self::collectRules($schema->getItems(), $pattern . '.*', $formRules, $rules);
        } elseif ($schema instanceof ObjectSchemaInterface && str_contains($pattern, '*')) {
            foreach ($schema->getProperties() as $name => $property) {
                self::collectRules($property, $pattern . '.' . $name, $formRules, $rules);
            }
        }
    }

    /**
     * The name of a rule, without its arguments (`in:a,b` is `in`).
     */
    private static function ruleName(string $rule): string
    {
        return explode(':', $rule, 2)[0];
    }
}
