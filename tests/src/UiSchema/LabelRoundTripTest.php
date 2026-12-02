<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\UiSchema;

use Derafu\Form\UiSchema\Label;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A label written as an array is read back as the same label.
 */
#[CoversClass(Label::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
final class LabelRoundTripTest extends TestCase
{
    #[Test]
    public function shouldWriteTheLabelAsItIsRead(): void
    {
        $label = new Label('A label');

        $this->assertSame(['type' => 'Label', 'text' => 'A label'], $label->toArray());
        $this->assertSame('A label', Label::fromArray($label->toArray())->getText());
    }
}
