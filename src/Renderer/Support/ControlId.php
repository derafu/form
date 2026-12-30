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
use Derafu\Form\Contract\FormFieldInterface;

/**
 * The id of the control of a field: the one of the attributes of the options
 * (`attr.id`), or `{name}_field`.
 *
 * The label of the field points to it (its `for`), so the widget and the label
 * take it from here.
 */
final class ControlId
{
    /**
     * @param FormFieldInterface $field The field.
     * @param array<string, mixed> $options The options of the render.
     * @return string The id.
     */
    public static function of(FormFieldInterface $field, array $options): string
    {
        return ArrayReader::fromArray($options)->getReader('attr')?->getString('id')
            ?? $field->getName() . '_field';
    }
}
