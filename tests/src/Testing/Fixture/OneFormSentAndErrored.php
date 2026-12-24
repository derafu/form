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

use RuntimeException;

/**
 * Tests that send one form and end with an error.
 */
final class OneFormSentAndErrored extends FormsTestCase
{
    public function testErrors(): void
    {
        $this->send('notes', ['note' => 'Anything.']);

        throw new RuntimeException('The test ends with an error.');
    }
}
