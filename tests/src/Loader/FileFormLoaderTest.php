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
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Loader\PhpFormLoader;
use Derafu\Form\Loader\YamlFormLoader;
use Derafu\Form\Type\TypeProvider;
use Derafu\Form\Type\TypeRegistry;
use Derafu\Form\Type\TypeResolver;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Yaml\Exception\ParseException;

/**
 * What the loaders of files say when they can not load a form, which directories
 * they search, and what they keep of the definition when they set the id of the
 * CSRF token.
 */
#[UsesClass(\Derafu\Form\Abstract\AbstractType::class)]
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
#[UsesClass(\Derafu\Form\Type\TypeProvider::class)]
#[UsesClass(\Derafu\Form\Type\TypeRegistry::class)]
#[UsesClass(\Derafu\Form\Type\TypeResolver::class)]
#[UsesClass(\Derafu\Form\Type\UriType::class)]
#[UsesClass(\Derafu\Form\Type\UrlType::class)]
#[UsesClass(\Derafu\Form\Type\UuidType::class)]
#[UsesClass(\Derafu\Form\Type\WeekType::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Factory\ChoicesShorthand::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[CoversClass(AbstractFileFormLoader::class)]
#[CoversClass(PhpFormLoader::class)]
#[CoversClass(YamlFormLoader::class)]
#[UsesClass(FormFactory::class)]
final class FileFormLoaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../fixtures/forms';

    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/derafu-form-loader-' . uniqid('', true);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    private function factory(): FormFactory
    {
        return new FormFactory(new TypeResolver(new TypeRegistry(new TypeProvider())));
    }

    #[Test]
    public function shouldSayWhereItSearchedWhenTheFormIsNotThere(): void
    {
        $loader = new PhpFormLoader($this->factory());
        $loader->addPath(self::FIXTURES);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Form definition "nothing" not found (extension ".form.php"). Searched in: ' . realpath(self::FIXTURES)
        );

        $loader->load('nothing');
    }

    #[Test]
    public function shouldSayThatThereAreNoPathsWhenNoneIsRegistered(): void
    {
        $loader = new PhpFormLoader($this->factory());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Searched in: (no paths registered)');

        $loader->load('nothing');
    }

    #[Test]
    public function shouldSkipThePathsThatAreNotDirectories(): void
    {
        $loader = new PhpFormLoader($this->factory());
        $loader->addPath(self::FIXTURES . '/does-not-exist');
        $loader->addPath(self::FIXTURES . '/static.form.php');
        $loader->addPath(self::FIXTURES);

        try {
            $loader->load('nothing');
            $this->fail('A form that is not there must fail.');
        } catch (RuntimeException $e) {
            $this->assertStringEndsWith('Searched in: ' . realpath(self::FIXTURES), $e->getMessage());
        }
    }

    #[Test]
    public function shouldRefuseTheNamesThatCanLeaveTheDirectory(): void
    {
        $loader = new PhpFormLoader($this->factory());
        $loader->addPath(self::FIXTURES);

        foreach (['../evil' => 'Invalid form name "../evil".', '' => 'Invalid form name "".'] as $name => $message) {
            try {
                $loader->load((string) $name);
                $this->fail('The name "' . $name . '" must be refused.');
            } catch (TranslatableInvalidArgumentException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldKeepTheDefinitionWhenItHasTheIdOfTheTokenOrAName(): void
    {
        $loader = new PhpFormLoader($this->factory());
        $loader->addPath(self::FIXTURES);

        foreach (['explicit-csrf', 'schema-named'] as $name) {
            $form = $loader->load($name);

            $this->assertNotNull($form->getField('email'), 'The form "' . $name . '" keeps its schema.');
        }
    }

    #[Test]
    public function shouldKeepTheOptionsOfADefinitionWhoseSchemaHasAName(): void
    {
        file_put_contents($this->directory . '/named.form.php', <<<'PHP'
            <?php return [
                'schema' => ['name' => 'contact', 'type' => 'object', 'properties' => ['a' => ['type' => 'string']]],
                'options' => ['csrf_protection' => false],
            ];
            PHP);
        $loader = new PhpFormLoader($this->factory(), [$this->directory]);

        $form = $loader->load('named');

        $this->assertSame('contact', $form->getCsrfTokenId());
        $this->assertFalse($form->isCsrfProtected());
    }

    #[Test]
    public function shouldGiveTheClosureTheTranslatorOfTheContextBeforeItsOwn(): void
    {
        file_put_contents($this->directory . '/closure.form.php', <<<'PHP'
            <?php return function (array $context): array {
                return ['schema' => ['type' => 'object', 'properties' => ['a' => ['type' => 'string', 'title' => $context['translator']]]]];
            };
            PHP);
        $loader = new PhpFormLoader($this->factory(), [$this->directory], new Translator('en'));

        $form = $loader->load('closure', ['translator' => 'The one of the context']);

        $this->assertSame('The one of the context', $form->getField('a')?->getProperty()->getTitle());
    }

    #[Test]
    public function shouldKeepTheParseErrorOfAYamlFile(): void
    {
        $loader = new YamlFormLoader($this->factory());
        $loader->addPath(self::FIXTURES);

        try {
            $loader->load('broken');
            $this->fail('A file that can not be parsed must fail.');
        } catch (RuntimeException $e) {
            $this->assertSame(0, $e->getCode());
            $this->assertInstanceOf(ParseException::class, $e->getPrevious());
        }
    }
}
