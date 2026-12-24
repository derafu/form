<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Testing\Fixture;

/**
 * Tests that send one form and fail.
 */
final class OneFormSentAndFailed extends FormsTestCase
{
    public function testFails(): void
    {
        $this->assertFalse($this->send('notes', ['note' => 'Anything.']));
    }
}
