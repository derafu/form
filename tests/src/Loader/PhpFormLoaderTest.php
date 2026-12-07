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
use Derafu\Form\Loader\PhpFormLoader;
use Derafu\Form\Schema\PropertyDefinition;
use Derafu\Form\Type\TypeProvider;
use Derafu\Form\Type\TypeRegistry;
use Derafu\Form\Type\TypeResolver;
use Derafu\Form\UiSchema\UiSchemaElementDefinition;
use Derafu\Value\Exception\TypeMismatchException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(PhpFormLoader::class)]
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
final class PhpFormLoaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../fixtures/forms';

    private const OVERRIDES = __DIR__ . '/../../fixtures/forms-override';

    public function testLoadsStaticArray(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static');

        $this->assertSame('object', $form->getSchema()->getType());
    }

    public function testLoadsClosureAndPassesContext(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('dynamic', ['name' => 'alice']);

        $this->assertSame('alice', $form->getData()?->get('name'));
    }

    public function testDataArgumentMergesIntoDefinition(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('with-data', [], ['name' => 'from-call']);

        $this->assertSame('from-call', $form->getData()?->get('name'));
        $this->assertSame(10, $form->getData()->get('age'));
    }

    public function testMissingFileThrows(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(RuntimeException::class);
        $loader->load('does-not-exist');
    }

    public function testInvalidNameThrows(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(InvalidArgumentException::class);
        $loader->load('../evil');
    }

    public function testLastRegisteredPathWins(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);
        $loader->addPath(self::OVERRIDES);

        $form = $loader->load('static');

        $this->assertSame('overridden', $form->getData()?->get('name'));
    }

    public function testPathsViaConstructor(): void
    {
        $loader = new PhpFormLoader(
            $this->makeFactory(),
            [self::FIXTURES, self::OVERRIDES],
        );

        $form = $loader->load('static');

        // Constructor applies paths via addPath() in order → OVERRIDES wins.
        $this->assertSame('overridden', $form->getData()?->get('name'));
    }

    public function testNestedNameResolves(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('sub/nested');

        $this->assertSame('nested', $form->getData()?->get('tag'));
    }

    public function testLoaderNameBecomesCsrfTokenIdWhenSchemaHasNoName(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('static');

        $this->assertSame('static', $form->getCsrfTokenId());
    }

    public function testNestedLoaderNameBecomesCsrfTokenId(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('sub/nested');

        $this->assertSame('sub/nested', $form->getCsrfTokenId());
    }

    public function testSchemaNamePreventsLoaderCsrfTokenId(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('schema-named');

        $this->assertSame('contact', $form->getCsrfTokenId());
    }

    public function testExplicitCsrfTokenIdIsNotOverwrittenByLoaderName(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES);

        $form = $loader->load('explicit-csrf');

        $this->assertSame('authenticate', $form->getCsrfTokenId());
    }

    #[TestWith(['closure-null', '$', 'map, null'])]
    #[TestWith(['closure-string', '$', 'map, string'])]
    #[TestWith(['closure-list', '0', 'string key, int'])]
    #[TestWith(['numeric-key', '123', 'string key, int'])]
    public function testInvalidDefinitionsIdentifyTheirFileAndType(string $name, string $path, string $type): void
    {
        $directory = __DIR__ . '/../../fixtures/invalid-definitions';
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath($directory);

        $this->expectException(TypeMismatchException::class);
        $this->expectExceptionMessage(
            'The value at "' . $path . '" of ' . realpath($directory) . '/' . $name . '.form.php must be of type ' . $type . ' given.'
        );

        $loader->load($name);
    }

    public function testInvalidDataFromPhpCanNotBeMerged(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(__DIR__ . '/../../fixtures/invalid-definitions');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The key "data" of ');
        $this->expectExceptionMessage('bad-data.form.php must be of type map, string given.');

        $loader->load('bad-data', [], ['name' => 'from-call']);
    }

    private function makeFactory(): FormFactoryInterface
    {
        return new FormFactory(new TypeResolver(new TypeRegistry(new TypeProvider())));
    }

    public function testAFileThatIsNotADefinitionThrows(): void
    {
        $directory = sys_get_temp_dir() . '/derafu-form-' . uniqid('', true);
        mkdir($directory);
        file_put_contents($directory . '/scalar.form.php', '<?php return 5;');

        try {
            $loader = new PhpFormLoader($this->makeFactory());
            $loader->addPath($directory);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('must return a Closure or an array');
            $loader->load('scalar');
        } finally {
            unlink($directory . '/scalar.form.php');
            rmdir($directory);
        }
    }

    public function testAPathThatDoesNotExistIsSkipped(): void
    {
        $loader = new PhpFormLoader($this->makeFactory());
        $loader->addPath(self::FIXTURES . '/does-not-exist');

        $this->expectException(RuntimeException::class);
        $loader->load('static');
    }
}
