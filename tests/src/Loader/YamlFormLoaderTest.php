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
use Derafu\Form\Loader\YamlFormLoader;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Type\TypeProvider;
use Derafu\Form\Type\TypeRegistry;
use Derafu\Form\Type\TypeResolver;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use Derafu\Value\Exception\TypeMismatchException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(YamlFormLoader::class)]
#[UsesClass(AbstractFileFormLoader::class)]
#[UsesClass(FormFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\Data\FormData::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractType::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Type\TypeProvider::class)]
#[UsesClass(\Derafu\Form\Type\TypeRegistry::class)]
#[UsesClass(\Derafu\Form\Type\TypeResolver::class)]
#[UsesClass(\Derafu\Form\Type\BooleanType::class)]
#[UsesClass(\Derafu\Form\Type\ChoiceType::class)]
#[UsesClass(\Derafu\Form\Type\ColorType::class)]
#[UsesClass(\Derafu\Form\Type\DateType::class)]
#[UsesClass(\Derafu\Form\Type\DatetimeType::class)]
#[UsesClass(\Derafu\Form\Type\EmailType::class)]
#[UsesClass(\Derafu\Form\Type\FloatType::class)]
#[UsesClass(\Derafu\Form\Type\IntegerType::class)]
#[UsesClass(\Derafu\Form\Type\Ipv4Type::class)]
#[UsesClass(\Derafu\Form\Type\Ipv6Type::class)]
#[UsesClass(\Derafu\Form\Type\MonthType::class)]
#[UsesClass(\Derafu\Form\Type\TextType::class)]
#[UsesClass(\Derafu\Form\Type\TextareaType::class)]
#[UsesClass(\Derafu\Form\Type\TimeType::class)]
#[UsesClass(\Derafu\Form\Type\UriType::class)]
#[UsesClass(\Derafu\Form\Type\UrlType::class)]
#[UsesClass(\Derafu\Form\Type\UuidType::class)]
#[UsesClass(\Derafu\Form\Type\WeekType::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(PropertyDefinition::class)]
#[UsesClass(UiSchemaElementDefinition::class)]
#[UsesClass(ChoicesShorthand::class)]
#[UsesClass(FormDefinition::class)]
final class YamlFormLoaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../fixtures/forms';

    public function testLoadsValidYaml(): void
    {
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static');

        $this->assertSame('from-yaml', $form->getData()?->get('name'));
    }

    public function testDataArgumentMerges(): void
    {
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static', [], ['name' => 'from-call']);

        $this->assertSame('from-call', $form->getData()?->get('name'));
    }

    public function testContextIsIgnored(): void
    {
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static', ['ignored' => 'value']);

        $this->assertSame('from-yaml', $form->getData()?->get('name'));
    }

    public function testInvalidYamlThrows(): void
    {
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to parse YAML');
        $loader->load('broken');
    }

    public function testDataThatIsNotAnObjectCanNotBeMerged(): void
    {
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "data" must be of type map, string given.');

        $loader->load('bad-data', [], ['name' => 'from-call']);
    }

    #[TestWith(['numeric-key', '123', 'string key, int'])]
    public function testInvalidDefinitionsIdentifyTheirFileAndType(string $name, string $path, string $type): void
    {
        $directory = __DIR__ . '/../../fixtures/invalid-definitions';
        $loader = new YamlFormLoader($this->makeFactory());
        $loader->addPath($directory);

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage(
            'The value at "' . $path . '" of ' . realpath($directory) . '/' . $name . '.form.yaml must be of type ' . $type . ' given.'
        );

        $loader->load($name);
    }

    private function makeFactory(): FormFactoryInterface
    {
        return new FormFactory(new TypeResolver(new TypeRegistry(new TypeProvider())));
    }

    public function testAFileThatIsNotADefinitionThrows(): void
    {
        $directory = sys_get_temp_dir() . '/derafu-form-' . uniqid('', true);
        mkdir($directory);
        file_put_contents($directory . '/scalar.form.yaml', 'just text');

        try {
            $loader = new YamlFormLoader($this->makeFactory());
            $loader->addPath($directory);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('must parse to an array');
            $loader->load('scalar');
        } finally {
            unlink($directory . '/scalar.form.yaml');
            rmdir($directory);
        }
    }

    /**
     * An application without symfony/yaml: the classes of that package are not
     * found by the autoloaders of this process, as when the package is not
     * installed.
     */
    #[RunInSeparateProcess]
    public function testRefusesToBeCreatedWithoutSymfonyYaml(): void
    {
        $loaders = spl_autoload_functions();
        foreach ($loaders as $loader) {
            spl_autoload_unregister($loader);
        }
        spl_autoload_register(static function (string $class) use ($loaders): void {
            if (str_starts_with($class, 'Symfony\\Component\\Yaml\\')) {
                return;
            }
            foreach ($loaders as $loader) {
                $loader($class);
            }
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('YamlFormLoader requires "symfony/yaml". Run: composer require symfony/yaml');

        new YamlFormLoader($this->makeFactory());
    }
}
