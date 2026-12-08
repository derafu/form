<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Schema;

use DateTimeInterface;
use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Exception\CastingException;
use Derafu\DataProcessor\Exception\SanitizationException;
use Derafu\DataProcessor\Exception\TransformationException;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\Date\ValueObject\Day;
use Derafu\Date\ValueObject\DayTime;
use Derafu\Date\ValueObject\Month;
use Derafu\Date\ValueObject\Time;
use Derafu\Date\ValueObject\Week;
use Derafu\Form\Contract\Processor\FormRulesResolverInterface;
use Derafu\Form\Contract\Schema\SchemaGuesserInterface;
use Derafu\Form\Factory\PropertySchemaFactory;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueParser;

/**
 * Guesses the schema of a property from a value.
 *
 * A value that is not a text has the schema of its type: a boolean, a number,
 * a date of `derafu/date` (or a `DateTimeInterface`) with the format of its
 * field, an array or an object. A text that is a number is a number (see
 * `ValueParser` of `derafu/value`), and another text has the first schema of the
 * candidates whose rules accept it: the rules that the form derives from the
 * schema (see FormRulesResolverInterface::mapSchemaToRules()), the same that
 * process the field when the form is sent. An empty text, or one that no
 * candidate accepts, is a text.
 */
final class SchemaGuesser implements SchemaGuesserInterface
{
    /**
     * The schemas of the texts, in the order in which they are tried.
     *
     * @var list<array<string, mixed>>
     */
    public const CANDIDATES = [
        ['type' => 'string', 'format' => 'email'],
        ['type' => 'string', 'format' => 'date-time'],
        ['type' => 'string', 'format' => 'date'],
        ['type' => 'string', 'format' => 'time'],
        ['type' => 'string', 'format' => 'week'],
        ['type' => 'string', 'format' => 'month'],
        ['type' => 'string', 'format' => 'uuid'],
        ['type' => 'string', 'format' => 'ipv4'],
        ['type' => 'string', 'format' => 'ipv6'],
        ['type' => 'string', 'format' => 'uri'],
        ['type' => 'string', 'format' => 'color'],
    ];

    /**
     * Constructor.
     *
     * @param FormRulesResolverInterface $resolver Derives the rules of a
     * candidate.
     * @param ProcessorInterface|null $processor Applies the rules of a
     * candidate. Without one, the processor with the default rules of
     * `derafu/data-processor`.
     * @param list<array<string, mixed>> $candidates The schemas of the texts,
     * in the order in which they are tried.
     */
    public function __construct(
        private readonly FormRulesResolverInterface $resolver = new FormRulesResolver(),
        private ?ProcessorInterface $processor = null,
        private readonly array $candidates = self::CANDIDATES
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    public function guess(mixed $value): array
    {
        return match (true) {
            is_bool($value) => ['type' => 'boolean'],
            is_int($value) => ['type' => 'integer'],
            is_float($value) => ['type' => 'number'],
            is_string($value) => $this->guessText($value),
            $value instanceof Day => ['type' => 'string', 'format' => 'date'],
            $value instanceof DayTime, $value instanceof DateTimeInterface => ['type' => 'string', 'format' => 'date-time'],
            $value instanceof Time => ['type' => 'string', 'format' => 'time'],
            $value instanceof Week => ['type' => 'string', 'format' => 'week'],
            $value instanceof Month => ['type' => 'string', 'format' => 'month'],
            is_array($value) => ['type' => 'array'],
            is_object($value) => ['type' => 'object'],
            default => throw new InvalidArgumentException([
                'Cannot guess type for value of type {type}.',
                'type' => get_debug_type($value),
            ]),
        };
    }

    /**
     * Guesses the schema of a text.
     *
     * @return array<string, mixed>
     */
    private function guessText(string $value): array
    {
        // A text that is a number. A whole number that does not fit in an
        // integer stays a text, because a float would lose its digits.
        $number = ValueParser::parse($value, preserveNumericPrecision: true);
        if (is_int($number)) {
            return ['type' => 'integer'];
        }
        if (is_float($number)) {
            return ['type' => 'number'];
        }

        // The rules let an empty text pass (that is what `required` decides),
        // so every candidate would accept it: it says nothing of its format.
        if (trim($value) === '') {
            return ['type' => 'string'];
        }

        foreach ($this->candidates as $candidate) {
            if ($this->accepts($candidate, $value)) {
                return $candidate;
            }
        }

        return ['type' => 'string'];
    }

    /**
     * Whether the rules of a candidate accept a text.
     *
     * @param array<string, mixed> $candidate The schema of the candidate.
     */
    private function accepts(array $candidate, string $value): bool
    {
        $rules = $this->resolver->mapSchemaToRules(
            PropertySchemaFactory::create($candidate)
        );

        // The processor with the default rules is created the first time
        // that a candidate is tried.
        $this->processor ??= $this->createProcessor();

        try {
            $this->processor->process($value, $rules);
        } catch (CastingException|TransformationException|SanitizationException|ValidationException) {
            return false;
        }

        return true;
    }

    /**
     * Creates the processor with the default rules of `derafu/data-processor`.
     */
    private function createProcessor(): ProcessorInterface
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($registry);

        return new Processor(new RuleResolver($registry), new RuleParser());
    }
}
