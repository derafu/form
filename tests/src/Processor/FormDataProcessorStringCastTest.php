<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Tests\Processor;

use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\Form\Abstract\AbstractPropertySchema;
use Derafu\Form\Abstract\AbstractUiSchemaElement;
use Derafu\Form\Contract\Processor\FormDataProcessorInterface;
use Derafu\Form\Contract\Processor\ProcessResultInterface;
use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Factory\FormUiSchemaFactory;
use Derafu\Form\Factory\PropertySchemaFactory;
use Derafu\Form\Factory\UiSchemaElementFactory;
use Derafu\Form\Form;
use Derafu\Form\FormDefinition;
use Derafu\Form\FormField;
use Derafu\Form\Options\FormOptions;
use Derafu\Form\Processor\FormDataProcessor;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Form\Processor\ProcessResult;
use Derafu\Form\Rules\FormRules;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Schema\ObjectSchemaTrait;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Schema\StringSchema;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Form\Widget\Widget;
use Derafu\Form\Widget\WidgetFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Test to reproduce the "Caster rule 'string' not found" error.
 */
#[CoversClass(FormDataProcessor::class)]
#[CoversClass(PropertySchemaFactory::class)]
#[CoversClass(FormRulesResolver::class)]
#[CoversClass(FormRules::class)]
#[CoversClass(AbstractPropertySchema::class)]
#[CoversClass(AbstractUiSchemaElement::class)]
#[CoversClass(FormFactory::class)]
#[CoversClass(FormUiSchemaFactory::class)]
#[CoversClass(UiSchemaElementFactory::class)]
#[CoversClass(Form::class)]
#[CoversClass(FormField::class)]
#[CoversClass(FormOptions::class)]
#[CoversClass(ProcessResult::class)]
#[CoversClass(FormSchema::class)]
#[CoversTrait(ObjectSchemaTrait::class)]
#[CoversClass(StringSchema::class)]
#[CoversClass(Control::class)]
#[CoversClass(VerticalLayout::class)]
#[CoversClass(WidgetFactory::class)]
#[CoversClass(Widget::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
final class FormDataProcessorStringCastTest extends TestCase
{
    private FormDataProcessorInterface $processor;

    private ProcessorInterface $dataProcessor;

    private FormFactory $formFactory;

    protected function setUp(): void
    {
        $dataProcessorRegistry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($dataProcessorRegistry);
        $this->dataProcessor = new Processor(new RuleResolver($dataProcessorRegistry), new RuleParser());
        $this->processor = new FormDataProcessor(
            new FormRulesResolver(),
            $this->dataProcessor
        );
        $this->formFactory = new FormFactory();
    }

    public function testSimpleStringFieldShouldNotThrowCasterError(): void
    {
        // Create a simple form with one string field
        $formDefinition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                    ],
                ],
                'required' => ['name'],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/name',
                    ],
                ],
            ],
        ];

        $form = $this->formFactory->create($formDefinition);

        $data = ['name' => 'John Doe'];

        $result = $this->processor->process($form, $data);

        $this->assertTrue($result->isValid());
        $this->assertEmpty($result->getErrors());
        $this->assertSame('John Doe', $this->processedData($result)['name']);
    }

    public function testStringFieldWithEmptyValueShouldNotThrowCasterError(): void
    {
        // Create a simple form with one string field
        $formDefinition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                    ],
                ],
                'required' => ['name'],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/name',
                    ],
                ],
            ],
        ];

        $form = $this->formFactory->create($formDefinition);

        $data = ['name' => ''];

        $result = $this->processor->process($form, $data);

        $this->assertFalse($result->isValid());
        $this->assertTrue($result->hasErrors());
        $this->assertArrayHasKey('name', $result->getErrors());
        $this->assertSame('', $this->processedData($result)['name']);
    }

    public function testStringFieldWithNullValueShouldNotThrowCasterError(): void
    {
        // Create a simple form with one string field
        $formDefinition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                    ],
                ],
                'required' => ['name'],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/name',
                    ],
                ],
            ],
        ];

        $form = $this->formFactory->create($formDefinition);

        $data = ['name' => null];

        $result = $this->processor->process($form, $data);

        $this->assertFalse($result->isValid());
        $this->assertTrue($result->hasErrors());
        $this->assertArrayHasKey('name', $result->getErrors());
        $this->assertNull($this->processedData($result)['name']);
    }

    public function testStringFieldWithMissingValueShouldNotThrowCasterError(): void
    {
        // Create a simple form with one string field
        $formDefinition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                    ],
                ],
                'required' => ['name'],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/name',
                    ],
                ],
            ],
        ];

        $form = $this->formFactory->create($formDefinition);

        $data = [];

        $result = $this->processor->process($form, $data);

        $this->assertFalse($result->isValid());
        $this->assertTrue($result->hasErrors());
        $this->assertArrayHasKey('name', $result->getErrors());
        $this->assertArrayHasKey('name', $this->processedData($result));
        $this->assertNull($this->processedData($result)['name']);
    }

    public function testOptionalStringFieldShouldNotThrowCasterError(): void
    {
        // Create a simple form with one optional string field
        $formDefinition = [
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => [
                        'type' => 'string',
                    ],
                ],
                // No required
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    [
                        'type' => 'Control',
                        'scope' => '#/properties/name',
                    ],
                ],
            ],
        ];

        $form = $this->formFactory->create($formDefinition);

        $data = [];

        $result = $this->processor->process($form, $data);

        $this->assertTrue($result->isValid());
        $this->assertEmpty($result->getErrors());
        $this->assertArrayHasKey('name', $this->processedData($result));
        $value = $this->processedData($result)['name'];
        $this->assertTrue($value === '' || $value === null, 'El campo opcional debe ser string vacío o null');
    }

    /**
     * @return array<string, mixed>
     */
    private function processedData(ProcessResultInterface $result): array
    {
        $data = $result->getProcessedData();
        $this->assertIsArray($data);

        $map = [];
        foreach ($data as $key => $value) {
            $this->assertIsString($key);
            $map[$key] = $value;
        }

        return $map;
    }
}
