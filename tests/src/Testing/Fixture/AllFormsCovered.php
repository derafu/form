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
 * Tests that send every form with valid data and break every rule of its
 * fields.
 */
final class AllFormsCovered extends FormsTestCase
{
    #[DoesNotPerformAssertions]
    public function testSendsEveryForm(): void
    {
        $this->send('notes', ['note' => 'Anything.']);
        foreach ([' ab ', ' a ', 'ef', '12'] as $code) {
            $this->send('code', ['code' => $code]);
        }
        foreach ([['name' => 'Ana', 'email' => 'ana@example.com'], ['name' => 'A', 'email' => 'no'], []] as $data) {
            $this->send('profile', $data);
        }
        foreach ([['admin', 'member'], ['admin', 'owner'], ['admin'], [], ['admin', '']] as $roles) {
            $this->send('settings/roles', ['roles' => $roles]);
        }
        foreach ([[['email' => 'ana@example.com']], [['email' => 'no']], [['email' => '']], ['ana@example.com'], [null]] as $contacts) {
            $this->send('contacts', ['contacts' => $contacts]);
        }
        foreach (['3', 'three', '0', null] as $quantity) {
            $this->send('quantity', ['quantity' => $quantity]);
        }
        foreach (['1', null, 'maybe'] as $accept) {
            $this->send('terms', ['accept' => $accept, 'signature' => 'Ana']);
        }
    }
}
