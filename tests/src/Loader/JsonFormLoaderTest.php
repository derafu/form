<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Loader;

use Derafu\Form\Abstract\AbstractFileFormLoader;
use Derafu\Form\Contract\Factory\FormFactoryInterface;
use Derafu\Form\Factory\ChoicesShorthand;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\FormDefinition;
use Derafu\Form\Loader\JsonFormLoader;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Value\Exception\TypeMismatchException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(JsonFormLoader::class)]
#[UsesClass(AbstractFileFormLoader::class)]
#[UsesClass(FormFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
final class JsonFormLoaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../fixtures/forms';

    public function testLoadsValidJson(): void
    {
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static');

        $this->assertSame('from-json', $form->getData()?->get('name'));
    }

    public function testDataArgumentMerges(): void
    {
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static', [], ['name' => 'from-call']);

        $this->assertSame('from-call', $form->getData()?->get('name'));
    }

    public function testContextIsIgnored(): void
    {
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static', ['ignored' => 'value']);

        $this->assertSame('from-json', $form->getData()?->get('name'));
    }

    public function testInvalidJsonThrows(): void
    {
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to parse JSON');
        $loader->load('broken');
    }

    public function testDataThatIsNotAnObjectCanNotBeMerged(): void
    {
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "data" must be of type map, string given.');

        $loader->load('bad-data', [], ['name' => 'from-call']);
    }

    public function testUnreadableFileThrows(): void
    {
        $directory = sys_get_temp_dir() . '/derafu-form-' . uniqid('', true);
        mkdir($directory);
        $file = $directory . '/locked.form.json';
        file_put_contents($file, '{}');
        // The loader says the path that it resolved (/var is /private/var in macOS).
        $resolved = (string) realpath($file);
        chmod($file, 0000);

        // PHP warns that the file can not be read.
        set_error_handler(static fn (): bool => true);

        try {
            if (is_readable($file)) {
                $this->markTestSkipped('The file can be read (the user is root).');
            }

            $loader = new JsonFormLoader($this->makeFactory());
            $loader->addPath($directory);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Failed to read JSON form file "' . $resolved . '".');

            $loader->load('locked');
        } finally {
            restore_error_handler();
            chmod($file, 0644);
            unlink($file);
            rmdir($directory);
        }
    }

    #[TestWith(['numeric-key', '123', 'string key, int'])]
    public function testInvalidDefinitionsIdentifyTheirFileAndType(string $name, string $path, string $type): void
    {
        $directory = __DIR__ . '/../../fixtures/invalid-definitions';
        $loader = new JsonFormLoader($this->makeFactory());
        $loader->addPath($directory);

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage(
            'The value at "' . $path . '" of ' . realpath($directory) . '/' . $name . '.form.json must be of type ' . $type . ' given.'
        );

        $loader->load($name);
    }

    private function makeFactory(): FormFactoryInterface
    {
        return new FormFactory();
    }

    public function testAFileThatIsNotADefinitionThrows(): void
    {
        $directory = sys_get_temp_dir() . '/derafu-form-' . uniqid('', true);
        mkdir($directory);
        file_put_contents($directory . '/scalar.form.json', '5');

        try {
            $loader = new JsonFormLoader($this->makeFactory());
            $loader->addPath($directory);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('must decode to an array');
            $loader->load('scalar');
        } finally {
            unlink($directory . '/scalar.form.json');
            rmdir($directory);
        }
    }
}
