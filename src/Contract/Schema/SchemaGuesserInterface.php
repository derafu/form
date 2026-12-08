<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Contract\Schema;

use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;

/**
 * Guesses the schema of a property from a value: the one of the field of a
 * form that is created from its data only.
 */
interface SchemaGuesserInterface
{
    /**
     * Guesses the schema of the property of a value.
     *
     * A form that is created with the schema accepts the value.
     *
     * @param mixed $value The value.
     * @return array<string, mixed> The JSON Schema of the property.
     * @throws TranslatableInvalidArgumentException If no schema can be guessed
     * for the value (`null`, a resource).
     */
    public function guess(mixed $value): array;
}
