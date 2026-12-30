<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\UiSchema;

use Derafu\Array\ArrayReader;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaRuleInterface;
use Derafu\Form\Contract\UiSchema\VerticalLayoutInterface;
use Derafu\Form\Factory\UiSchemaElementFactory;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Represents a vertical layout in a UI Schema.
 *
 * VerticalLayout elements are used to arrange UI elements in a vertical column.
 */
final class VerticalLayout extends AbstractUiSchemaElement implements VerticalLayoutInterface
{
    /**
     * Elements of the vertical layout.
     *
     * @var array<UiSchemaElementInterface>
     */
    private array $elements;

    /**
     * Constructor.
     *
     * @param array<UiSchemaElementInterface> $elements
     * @param UiSchemaRuleInterface|null $rule The rule of the layout.
     * @param array<string, mixed> $options The options of the layout.
     */
    public function __construct(array $elements = [], ?UiSchemaRuleInterface $rule = null, array $options = [])
    {
        parent::__construct(new UiSchemaElementDefinition(rule: $rule, options: $options));

        $this->elements = $elements;
    }

    /**
     * {@inheritDoc}
     */
    public function getType(): string
    {
        return 'VerticalLayout';
    }

    /**
     * {@inheritDoc}
     */
    public function addElement(UiSchemaElementInterface $element): static
    {
        $this->elements[] = $element;

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function getElements(): array
    {
        return $this->elements;
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = [
            'type' => $this->getType(),
            'elements' => array_map(
                fn (UiSchemaElementInterface $element) => $element->toArray(),
                $this->elements
            ),
        ];

        // The rule and the options, after what is specific to the element.
        return $array + $this->definition->toArray();
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $definition
     * @throws InvalidArgumentException If a key is missing or has a wrong type.
     */
    public static function fromArray(array $definition): static
    {
        $reader = ArrayReader::fromArray($definition);

        $elements = [];
        foreach ($reader->require('elements', ValueType::listOf(ValueType::map())) as $element) {
            $elements[] = UiSchemaElementFactory::create($element);
        }

        $element = UiSchemaElementDefinition::fromArray($definition);

        return new static($elements, $element->rule, $element->options);
    }
}
