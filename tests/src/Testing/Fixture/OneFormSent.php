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

use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;

/**
 * Tests that send only one form, with valid data.
 */
final class OneFormSent extends FormsTestCase
{
    #[DoesNotPerformAssertions]
    public function testSendsTheNotes(): void
    {
        $this->send('notes', ['note' => 'Anything.']);
    }
}
