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

use Derafu\Array\ArrayReader;
use Derafu\Form\Contract\Schema\IntegerSchemaInterface;
use Derafu\Form\Contract\Schema\NumberSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * The limits of a numeric field as the browser has to see them, so that the
 * browser accepts the values that the schema accepts.
 *
 * HTML and JSON Schema count in different ways: an input has a step that is 1
 * when it is not given, counted from its `min`, and its `min` and `max` are
 * inclusive; a schema accepts any number for a `number`, counts `multipleOf`
 * from 0, and has exclusive limits too. The limits of the schema are moved to
 * the values of its grid (the multiples of `multipleOf`, or the integers of an
 * `integer`) that are inside them.
 *
 * The arithmetic is exact in decimals, as the validation of the server: 0.3 is
 * a multiple of 0.1.
 */
final class NumericLimits
{
    /**
     * The most decimals that are considered in a number.
     */
    private const MAX_DECIMALS = 14;

    /**
     * The attributes `min`, `max` and `step` of an input of a field.
     *
     * A `number` without `multipleOf` has the step `any`. An exclusive limit
     * of a number without a grid can not be said in HTML: its `min` or `max`
     * is the limit itself.
     *
     * @param NumberSchemaInterface|IntegerSchemaInterface $property The
     * property of the field.
     * @param string $name The name of the field, for the errors.
     * @return array{min?: string, max?: string, step: string}
     */
    public static function forInput(
        NumberSchemaInterface|IntegerSchemaInterface $property,
        string $name
    ): array {
        $multipleOf = self::positive($property->getMultipleOf(), 'multipleOf', $name);
        $isInteger = $property instanceof IntegerSchemaInterface;
        $scale = self::scale([
            $property->getMinimum(),
            $property->getExclusiveMinimum(),
            $property->getMaximum(),
            $property->getExclusiveMaximum(),
            $multipleOf,
        ]);
        $grid = self::grid($multipleOf, $isInteger, $scale);

        $attrs = [];
        $lower = self::lowest($property->getMinimum(), $property->getExclusiveMinimum(), $grid, null, $scale);
        if ($lower !== null) {
            $attrs['min'] = self::format($lower, $scale);
        }
        $upper = self::uppermost($property->getMaximum(), $property->getExclusiveMaximum(), $grid, $scale);
        if ($upper !== null) {
            $attrs['max'] = self::format($upper, $scale);
        }
        $attrs['step'] = $grid !== null ? self::format($grid, $scale) : 'any';

        return $attrs;
    }

    /**
     * The attributes `min`, `max` and `step` of a range of a field (the
     * widgets `slider` and `range`: the slider is how the browser draws a
     * range), and the value that the browser will have, so that what is shown
     * is what is sent.
     *
     * The limits and the step of the control are over the ones of the schema;
     * without limits the range goes from 0 to 100, and without a step it goes
     * by 1. The max is the last step that is inside the upper limit. The value
     * is moved inside the limits and then to the nearest step, the greater one
     * on a tie, as the HTML standard moves it; without a value, or with one
     * that is not a number, it is the middle of the limits, moved the same
     * way. It is the min when no value is inside the limits.
     *
     * @param PropertySchemaInterface $property The property of the field.
     * @param string $name The name of the field, for the errors.
     * @param array<string, mixed> $options The options of the control, with
     * its `min`, `max` and `step`.
     * @param mixed $value The value of the field, or null.
     * @return array{min: string, max: string, step: string, value: string}
     */
    public static function forRange(
        PropertySchemaInterface $property,
        string $name,
        array $options,
        mixed $value = null
    ): array {
        $value = is_numeric($value) ? $value + 0 : null;

        $reader = ArrayReader::fromArray($options);
        $min = self::option($reader, 'min');
        $max = self::option($reader, 'max');
        $step = self::option($reader, 'step');

        $isNumber = $property instanceof NumberSchemaInterface || $property instanceof IntegerSchemaInterface;
        $multipleOf = $isNumber ? self::positive($property->getMultipleOf(), 'multipleOf', $name) : null;
        $step = self::positive($step, 'step', $name) ?? $multipleOf ?? 1;

        // The limits of the control, else the ones of the schema, else 0 and
        // 100. A limit of the control is inclusive.
        $minimum = $exclusiveMinimum = $maximum = $exclusiveMaximum = null;
        if ($min !== null) {
            $minimum = $min;
        } elseif ($isNumber) {
            $minimum = $property->getMinimum();
            $exclusiveMinimum = $property->getExclusiveMinimum();
        }
        if ($minimum === null && $exclusiveMinimum === null) {
            $minimum = 0;
        }
        if ($max !== null) {
            $maximum = $max;
        } elseif ($isNumber) {
            $maximum = $property->getMaximum();
            $exclusiveMaximum = $property->getExclusiveMaximum();
        }
        if ($maximum === null && $exclusiveMaximum === null) {
            $maximum = 100;
        }

        $scale = self::scale([$minimum, $exclusiveMinimum, $maximum, $exclusiveMaximum, $multipleOf, $step, $value]);
        $grid = self::grid($multipleOf, $property instanceof IntegerSchemaInterface, $scale);
        $step = self::scaled($step, $scale);

        // There is always a lower limit (0 when there is none).
        $lower = self::lowest($minimum, $exclusiveMinimum, $grid, $step, $scale) ?? 0;

        // The last step of the slider that is inside each upper limit.
        $uppers = [];
        if ($maximum !== null) {
            $uppers[] = $lower + self::floorDiv(self::scaled($maximum, $scale) - $lower, $step) * $step;
        }
        if ($exclusiveMaximum !== null) {
            $uppers[] = $lower + (self::ceilDiv(self::scaled($exclusiveMaximum, $scale) - $lower, $step) - 1) * $step;
        }
        $upper = min($uppers);

        // The value inside the limits, else the middle of them, both counted
        // twice to keep the middle an integer; then the nearest step, the
        // greater on a tie.
        if ($upper < $lower) {
            $fitted = $lower;
        } else {
            $twice = $value !== null
                ? 2 * max($lower, min($upper, self::scaled($value, $scale)))
                : $lower + $upper;
            $fitted = $lower + self::floorDiv($twice - 2 * $lower + $step, 2 * $step) * $step;
        }

        return [
            'min' => self::format($lower, $scale),
            'max' => self::format($upper, $scale),
            'step' => self::format($step, $scale),
            'value' => self::format($fitted, $scale),
        ];
    }

    /**
     * A number of the options of the control, when it is given.
     *
     * @param ArrayReader $reader The options of the control.
     * @param string $key The key of the option.
     * @return int|float|null
     */
    private static function option(ArrayReader $reader, string $key): int|float|null
    {
        $value = $reader->get($key, ValueType::mixed());

        return $value !== null ? ValueType::toNumber()->parse($value) : null;
    }

    /**
     * Checks that a step or a multiple, when it is given, is greater than 0.
     *
     * @param int|float|null $value The step or the multiple.
     * @param string $key The key that gives it.
     * @param string $name The name of the field.
     * @return int|float|null The value.
     */
    private static function positive(int|float|null $value, string $key, string $name): int|float|null
    {
        if ($value !== null && $value <= 0) {
            throw new InvalidArgumentException([
                'The "{key}" of the field "{name}" must be greater than 0, {value} given.',
                'key' => $key,
                'name' => $name,
                'value' => (string) $value,
            ]);
        }

        return $value;
    }

    /**
     * The grid of the schema, scaled: the multiples of `multipleOf`, the
     * integers of an `integer`, or none (any number).
     *
     * @param int|float|null $multipleOf The multiple of the schema.
     * @param bool $isInteger Whether the property is an integer.
     * @param int $scale The decimals of the numbers.
     * @return int|null
     */
    private static function grid(int|float|null $multipleOf, bool $isInteger, int $scale): ?int
    {
        if ($multipleOf !== null) {
            return self::scaled($multipleOf, $scale);
        }

        return $isInteger ? self::scaled(1, $scale) : null;
    }

    /**
     * The lowest value that is inside the lower limits, scaled.
     *
     * With a grid, the first value of the grid that is not under the minimum
     * and that is over the exclusive minimum. Without a grid, the greatest of
     * the limits, where an exclusive one is moved up by the step when there
     * is one.
     *
     * @param int|float|null $minimum The inclusive limit.
     * @param int|float|null $exclusiveMinimum The exclusive limit.
     * @param int|null $grid The grid of the schema, scaled.
     * @param int|null $step The step that moves an exclusive limit without a
     * grid, scaled.
     * @param int $scale The decimals of the numbers.
     * @return int|null Null when there is no limit.
     */
    private static function lowest(
        int|float|null $minimum,
        int|float|null $exclusiveMinimum,
        ?int $grid,
        ?int $step,
        int $scale
    ): ?int {
        $candidates = [];
        if ($minimum !== null) {
            $value = self::scaled($minimum, $scale);
            $candidates[] = $grid !== null ? self::ceilDiv($value, $grid) * $grid : $value;
        }
        if ($exclusiveMinimum !== null) {
            $value = self::scaled($exclusiveMinimum, $scale);
            $candidates[] = $grid !== null
                ? (self::floorDiv($value, $grid) + 1) * $grid
                : $value + ($step ?? 0);
        }

        return $candidates !== [] ? max($candidates) : null;
    }

    /**
     * The greatest value that is inside the upper limits of an input, scaled.
     *
     * With a grid, the last value of the grid that is not over the maximum and
     * that is under the exclusive maximum. Without a grid, the smallest of the
     * limits.
     *
     * @param int|float|null $maximum The inclusive limit.
     * @param int|float|null $exclusiveMaximum The exclusive limit.
     * @param int|null $grid The grid of the schema, scaled.
     * @param int $scale The decimals of the numbers.
     * @return int|null Null when there is no limit.
     */
    private static function uppermost(
        int|float|null $maximum,
        int|float|null $exclusiveMaximum,
        ?int $grid,
        int $scale
    ): ?int {
        $candidates = [];
        if ($maximum !== null) {
            $value = self::scaled($maximum, $scale);
            $candidates[] = $grid !== null ? self::floorDiv($value, $grid) * $grid : $value;
        }
        if ($exclusiveMaximum !== null) {
            $value = self::scaled($exclusiveMaximum, $scale);
            $candidates[] = $grid !== null ? (self::ceilDiv($value, $grid) - 1) * $grid : $value;
        }

        return $candidates !== [] ? min($candidates) : null;
    }

    /**
     * The most decimals of some numbers.
     *
     * @param list<int|float|null> $numbers The numbers.
     * @return int
     */
    private static function scale(array $numbers): int
    {
        $scale = 0;
        foreach ($numbers as $number) {
            if (is_float($number)) {
                $text = rtrim(sprintf('%.' . self::MAX_DECIMALS . 'F', $number), '0');
                $scale = max($scale, strlen($text) - (int) strpos($text, '.') - 1);
            }
        }

        return $scale;
    }

    /**
     * A number as an integer of its decimals: 0.25 with 2 decimals is 25.
     *
     * @param int|float $number The number.
     * @param int $scale The decimals.
     * @return int
     */
    private static function scaled(int|float $number, int $scale): int
    {
        return (int) round($number * 10 ** $scale);
    }

    /**
     * A scaled number as the text of the number: 25 with 2 decimals is 0.25.
     *
     * @param int $number The scaled number.
     * @param int $scale The decimals.
     * @return string
     */
    private static function format(int $number, int $scale): string
    {
        if ($scale === 0) {
            return (string) $number;
        }

        $digits = str_pad((string) abs($number), $scale + 1, '0', STR_PAD_LEFT);
        $text = substr($digits, 0, -$scale) . '.' . substr($digits, -$scale);

        return ($number < 0 ? '-' : '') . rtrim(rtrim($text, '0'), '.');
    }

    /**
     * The division rounded down, for a positive divisor.
     *
     * @param int $dividend The dividend.
     * @param int $divisor The divisor, greater than 0.
     * @return int
     */
    private static function floorDiv(int $dividend, int $divisor): int
    {
        $quotient = intdiv($dividend, $divisor);

        return $dividend % $divisor !== 0 && $dividend < 0 ? $quotient - 1 : $quotient;
    }

    /**
     * The division rounded up, for a positive divisor.
     *
     * @param int $dividend The dividend.
     * @param int $divisor The divisor, greater than 0.
     * @return int
     */
    private static function ceilDiv(int $dividend, int $divisor): int
    {
        return -self::floorDiv(-$dividend, $divisor);
    }
}
