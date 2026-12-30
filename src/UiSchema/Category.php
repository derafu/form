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
use Derafu\Form\Contract\UiSchema\CategoryInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaRuleInterface;
use Derafu\Form\Factory\UiSchemaElementFactory;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Value\ValueType;

/**
 * Represents a category in a UI Schema.
 *
 * Categories are used to organize UI elements into a logical collection.
 */
final class Category extends AbstractUiSchemaElement implements CategoryInterface
{
    /**
     * The label text.
     *
     * @var string
     */
    private string $label;

    /**
     * The elements of the category.
     *
     * @var array<UiSchemaElementInterface>
     */
    private array $elements;

    /**
     * Constructor.
     *
     * @param string $label The label text.
     * @param array<UiSchemaElementInterface> $elements The elements of the category.
     * @param UiSchemaRuleInterface|null $rule The rule for the category.
     * @param array<string, mixed> $options The options of the category.
     */
    public function __construct(
        string $label,
        array $elements = [],
        ?UiSchemaRuleInterface $rule = null,
        array $options = [],
    ) {
        parent::__construct(new UiSchemaElementDefinition(rule: $rule, options: $options));

        $this->label = $label;
        $this->elements = $elements;
    }

    /**
     * {@inheritDoc}
     */
    public function getType(): string
    {
        return 'Category';
    }

    /**
     * {@inheritDoc}
     */
    public function getLabel(): string
    {
        return $this->label;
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
     */
    public function addElement(UiSchemaElementInterface $element): static
    {
        $this->elements[] = $element;

        return $this;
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
            'label' => $this->label,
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

        return new static($reader->require('label', ValueType::string()), $elements, $element->rule, $element->options);
    }
}
