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
 * Tests that never run: their class can not be set up.
 */
final class TheClassCanNotBeSetUp extends FormsTestCase
{
    public static function setUpBeforeClass(): void
    {
        throw new RuntimeException('The class can not be set up.');
    }

    public function testSendsTheProfile(): void
    {
        $this->assertTrue($this->send('profile', ['name' => 'Ada', 'email' => 'ada@example.com']));
    }
}
