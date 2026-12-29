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

use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\FormDataProcessorInterface;
use Derafu\Form\Contract\Processor\ProcessResultInterface;
use Derafu\Form\Contract\Rules\FormRulesInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;

/**
 * The processor of the forms for the tests of a project: it decorates the real
 * one, processes as it does, and records in FormSubmissions that the form was
 * sent, the rules of each of its fields, whether the data was valid and which
 * rules the data broke.
 *
 * The rules are the ones that the processor applied: the ones of the schema,
 * the control and the `rules` section of the definition, of each field and of
 * the items of a field (`roles.*`). They are the validators and the cast,
 * except the cast to a text: it only rejects an array, the same in every form,
 * and that is a test of the data processor, not of the form. The rule that a
 * field broke is the one that rejected its value, the one that the processor
 * says that failed (ProcessResultInterface::getFailedRules()).
 *
 * Only the forms that RecordingFormLoader loaded are recorded: they are the
 * ones that have a name.
 */
final class RecordingFormDataProcessor implements FormDataProcessorInterface
{
    /**
     * The names of the cast to a text, which is not a rule to break.
     */
    private const array TEXT_CASTS = ['string', 'str'];

    /**
     * @param FormDataProcessorInterface $inner The processor that it decorates.
     */
    public function __construct(
        private readonly FormDataProcessorInterface $inner,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function withContext(ProcessorContext $context): static
    {
        return new self($this->inner->withContext($context));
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
        foreach (self::rulesOf($form) as $field => $set) {
            $cast = $set['cast'] ?? null;
            if ($cast !== null && !in_array($cast, self::TEXT_CASTS, true)) {
                FormSubmissions::rule($name, $field, self::ruleName($cast));
            }
            foreach ($set['validate'] ?? [] as $rule) {
                FormSubmissions::rule($name, $field, self::ruleName($rule));
            }
        }

        if ($result->isValid()) {
            FormSubmissions::valid($name);

            return $result;
        }

        foreach ($result->getFailedRules() as $path => $rule) {
            $field = (string) preg_replace('/\.\d+(?=\.|$)/', '.*', $path);
            FormSubmissions::broken($name, $field, self::ruleName($rule));
        }

        return $result;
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
