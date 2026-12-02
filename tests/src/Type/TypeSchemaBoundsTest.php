<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Type;

use Derafu\Form\Type\DatetimeType;
use Derafu\Form\Type\TimeType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The length that the schema of a type says is the one of the shortest text
 * that its pattern accepts, so the schema and the pattern do not contradict.
 */
#[CoversClass(TimeType::class)]
#[CoversClass(DatetimeType::class)]
#[UsesClass(\Derafu\Form\Schema\Pattern::class)]
final class TypeSchemaBoundsTest extends TestCase
{
    #[Test]
    public function shouldSayTheLengthOfTheShortestAndTheLongestTime(): void
    {
        $type = new TimeType();
        $schema = $type->getJsonSchema();

        $this->assertTrue($type->validateValue('1:30'));
        $this->assertSame(strlen('1:30'), $schema['minLength']);
        $this->assertFalse($type->validateValue('1:3'));
        $this->assertTrue($type->validateValue('23:59:59'));
        $this->assertSame(strlen('23:59:59'), $schema['maxLength']);
    }

    #[Test]
    public function shouldSayTheLengthOfTheShortestDatetime(): void
    {
        $type = new DatetimeType();

        $this->assertTrue($type->validateValue('2026-01-01T00:00:00'));
        $this->assertSame(strlen('2026-01-01T00:00:00'), $type->getJsonSchema()['minLength']);
        $this->assertFalse($type->validateValue('2026-01-01T00:00'));
    }
}
