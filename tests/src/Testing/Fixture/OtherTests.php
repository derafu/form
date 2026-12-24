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
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests of another test suite of the project, one of them in the group
 * "slow", that send no form.
 */
final class OtherTests extends FormsTestCase
{
    #[DoesNotPerformAssertions]
    public function testSendsNothing(): void
    {
    }

    #[Group('slow')]
    #[DoesNotPerformAssertions]
    public function testIsSlow(): void
    {
    }
}
