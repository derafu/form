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

use Derafu\Form\Contract\FormInterface;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use WeakMap;

/**
 * What the tests of a project did with its forms: which forms were sent with
 * valid data, which rules each field has and which of them a test broke.
 *
 * RecordingFormLoader and RecordingFormDataProcessor record it while the tests
 * run, and FormSubmissionsExtension reads it when the whole suite ends: every
 * form is sent with valid data at least once, and every rule of every field is
 * broken by some test.
 *
 * The record lives in the process that runs the tests. A test that runs in a
 * separate process records in its own process, and the extension joins that
 * record to the one of the main process (export() and merge()).
 */
final class FormSubmissions
{
    /**
     * The name with which each form was loaded.
     *
     * @var WeakMap<FormInterface, string>|null
     */
    private static ?WeakMap $names = null;

    /**
     * The forms that were sent.
     *
     * @var array<string, true>
     */
    private static array $sent = [];

    /**
     * The rules of each field of each form that was sent.
     *
     * @var array<string, array<string, array<string, true>>>
     */
    private static array $rules = [];

    /**
     * The rules that a test broke, by form and field.
     *
     * @var array<string, array<string, array<string, true>>>
     */
    private static array $broken = [];

    /**
     * The forms that were sent with valid data.
     *
     * @var array<string, true>
     */
    private static array $valid = [];

    /**
     * Whether the run failed or stopped before the end.
     */
    private static bool $failed = false;

    /**
     * Keeps the name with which a form was loaded.
     */
    public static function named(FormInterface $form, string $name): void
    {
        self::$names ??= new WeakMap();
        self::$names[$form] = $name;
    }

    /**
     * The name with which a form was loaded, or null if it was not loaded by
     * RecordingFormLoader.
     */
    public static function nameOf(FormInterface $form): ?string
    {
        return self::$names[$form] ?? null;
    }

    /**
     * Records that a form was sent.
     */
    public static function sent(string $form): void
    {
        self::$sent[$form] = true;
    }

    /**
     * Records that a field of a form has a rule.
     */
    public static function rule(string $form, string $field, string $rule): void
    {
        self::$rules[$form][$field][$rule] = true;
    }

    /**
     * Records that a test broke a rule of a field of a form.
     */
    public static function broken(string $form, string $field, string $rule): void
    {
        self::$broken[$form][$field][$rule] = true;
    }

    /**
     * Records that a form was sent with valid data.
     */
    public static function valid(string $form): void
    {
        self::$valid[$form] = true;
    }

    /**
     * Records that the run failed or stopped before the end.
     */
    public static function failed(): void
    {
        self::$failed = true;
    }

    /**
     * Whether the run failed or stopped before the end.
     */
    public static function hasFailures(): bool
    {
        return self::$failed;
    }

    /**
     * Forgets everything that was recorded.
     */
    public static function reset(): void
    {
        self::$names = null;
        self::$sent = [];
        self::$rules = [];
        self::$broken = [];
        self::$valid = [];
        self::$failed = false;
    }

    /**
     * What was recorded about the forms, as data that can be stored and given
     * to merge() in another process. The names of the forms and whether the
     * run failed are not part of it: they are of the process.
     *
     * @return array{sent: list<string>, valid: list<string>, rules: list<array{string, string, string}>, broken: list<array{string, string, string}>}
     */
    public static function export(): array
    {
        return [
            'sent' => array_map('strval', array_keys(self::$sent)),
            'valid' => array_map('strval', array_keys(self::$valid)),
            'rules' => self::triples(self::$rules),
            'broken' => self::triples(self::$broken),
        ];
    }

    /**
     * Adds to the record what export() gave in another process.
     *
     * @param mixed $record What export() gave.
     * @throws InvalidArgumentException If the record is not one that export()
     * gives.
     */
    public static function merge(mixed $record): void
    {
        if (!is_array($record)) {
            throw new InvalidArgumentException(['The record of forms must be an array, {type} given.', 'type' => get_debug_type($record)]);
        }

        foreach (self::textsOf($record, 'sent') as $form) {
            self::sent($form);
        }
        foreach (self::textsOf($record, 'valid') as $form) {
            self::valid($form);
        }
        foreach (self::triplesOf($record, 'rules') as [$form, $field, $rule]) {
            self::rule($form, $field, $rule);
        }
        foreach (self::triplesOf($record, 'broken') as [$form, $field, $rule]) {
            self::broken($form, $field, $rule);
        }
    }

    /**
     * What the tests did not do: the forms that no test sent, the ones that
     * no test sent with valid data and the rules that no test broke.
     *
     * @param list<string> $forms The names of the forms to check.
     * @return list<string>
     */
    public static function gaps(array $forms): array
    {
        $gaps = [];
        foreach ($forms as $form) {
            if (!isset(self::$sent[$form])) {
                $gaps[] = $form . ': no test sends it.';
                continue;
            }

            if (!isset(self::$valid[$form])) {
                $gaps[] = $form . ': no test sends it with valid data.';
            }

            foreach (self::$rules[$form] ?? [] as $field => $rules) {
                foreach (array_keys($rules) as $rule) {
                    if (!isset(self::$broken[$form][$field][$rule])) {
                        $gaps[] = $form . ': no test breaks the rule "' . $rule . '" of the field "' . $field . '".';
                    }
                }
            }
        }

        return $gaps;
    }

    /**
     * The rules of a map of form, field and rule, as a list of the three.
     *
     * @param array<string, array<string, array<string, true>>> $map
     * @return list<array{string, string, string}>
     */
    private static function triples(array $map): array
    {
        $triples = [];
        foreach ($map as $form => $fields) {
            foreach ($fields as $field => $rules) {
                foreach (array_keys($rules) as $rule) {
                    $triples[] = [(string) $form, (string) $field, (string) $rule];
                }
            }
        }

        return $triples;
    }

    /**
     * The texts of a key of a record.
     *
     * @param array<mixed> $record
     * @return list<string>
     * @throws InvalidArgumentException If the key is not a list of texts.
     */
    private static function textsOf(array $record, string $key): array
    {
        $texts = [];
        foreach (self::listOf($record, $key) as $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentException(['The key "{key}" of the record of forms has a value that is not valid.', 'key' => $key]);
            }

            $texts[] = $value;
        }

        return $texts;
    }

    /**
     * The form, field and rule of each value of a key of a record.
     *
     * @param array<mixed> $record
     * @return list<array{string, string, string}>
     * @throws InvalidArgumentException If the key is not a list of three
     * texts each.
     */
    private static function triplesOf(array $record, string $key): array
    {
        $triples = [];
        foreach (self::listOf($record, $key) as $value) {
            if (
                !is_array($value)
                || array_keys($value) !== [0, 1, 2]
                || !is_string($value[0])
                || !is_string($value[1])
                || !is_string($value[2])
            ) {
                throw new InvalidArgumentException(['The key "{key}" of the record of forms has a value that is not valid.', 'key' => $key]);
            }

            $triples[] = [$value[0], $value[1], $value[2]];
        }

        return $triples;
    }

    /**
     * The values of a key of a record, which is a list.
     *
     * @param array<mixed> $record
     * @return list<mixed>
     * @throws InvalidArgumentException If the key is not a list.
     */
    private static function listOf(array $record, string $key): array
    {
        $values = $record[$key] ?? null;
        if (!is_array($values) || !array_is_list($values)) {
            throw new InvalidArgumentException(['The key "{key}" of the record of forms must be a list.', 'key' => $key]);
        }

        return $values;
    }
}
