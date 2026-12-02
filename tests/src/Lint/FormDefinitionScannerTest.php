<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Lint;

use Derafu\Form\Lint\FormDefinitionScanner;
use Derafu\Form\Lint\FormText;
use Derafu\Form\Translation\FormTexts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * What the scanner reads from the files of a directory: which files are
 * definitions, the domain of each one, and the literals and the calls of the
 * definitions that are written in PHP.
 */
#[CoversClass(FormDefinitionScanner::class)]
#[UsesClass(FormText::class)]
#[UsesClass(FormTexts::class)]
final class FormDefinitionScannerTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/derafu-form-scanner-' . uniqid('', true);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        $this->remove($this->directory);
    }

    private function remove(string $path): void
    {
        if (is_dir($path)) {
            foreach (scandir($path) ?: [] as $entry) {
                if ($entry !== '.' && $entry !== '..') {
                    $this->remove($path . '/' . $entry);
                }
            }
            rmdir($path);

            return;
        }

        if (file_exists($path)) {
            unlink($path);
        }
    }

    private function write(string $name, string $content): string
    {
        $path = $this->directory . '/' . $name;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }
        file_put_contents($path, $content);

        return $path;
    }

    /**
     * What the scanner finds in a PHP definition: the id and the place of each text.
     *
     * @return list<string>
     */
    private function placesOf(string $php): array
    {
        $file = $this->write('definition.form.php', "<?php return " . $php . ";\n");

        return array_map(
            static fn (FormText $text): string => ($text->id ?? '(dynamic ' . $text->expression . ')') . ' @ ' . $text->where,
            (new FormDefinitionScanner())->scanFile($file)
        );
    }

    #[Test]
    public function shouldScanOnlyTheFilesThatAreDefinitions(): void
    {
        $this->write('a.form.yaml', "schema:\n  title: From a file\n");
        $this->write('notes.txt', 'not a definition');
        $this->write('nested.form.yaml/b.form.yaml', "schema:\n  title: From a directory with a name of a file\n");

        $texts = (new FormDefinitionScanner())->scanDirectory($this->directory);

        $this->assertSame(
            ['From a file', 'From a directory with a name of a file'],
            array_map(static fn (FormText $text): ?string => $text->id, $texts)
        );
    }

    #[Test]
    public function shouldScanTheFilesWithTheExtensionYml(): void
    {
        $file = $this->write('a.form.yml', "schema:\n  title: A yml\n");

        $texts = (new FormDefinitionScanner())->scanFile($file);

        $this->assertSame(['A yml'], array_map(static fn (FormText $text): ?string => $text->id, $texts));
    }

    #[Test]
    public function shouldTakeTheDomainOfTheTextsFromTheOptionsOfTheDefinitionWhenItIsAText(): void
    {
        $scanner = new FormDefinitionScanner();

        $named = $this->write('a.form.yaml', "options:\n  translation_domain: forms\nschema:\n  title: T\n");
        $this->assertSame('forms', $scanner->scanFile($named)[0]->domain);

        $number = $this->write('b.form.yaml', "options:\n  translation_domain: 5\nschema:\n  title: T\n");
        $this->assertNull($scanner->scanFile($number)[0]->domain);

        $empty = $this->write('c.form.yaml', "options:\n  translation_domain: ''\nschema:\n  title: T\n");
        $this->assertNull($scanner->scanFile($empty)[0]->domain);
    }

    #[Test]
    public function shouldKeepTheTextsThatFollowACallOfTheTranslatorInTheDefinition(): void
    {
        $places = $this->placesOf(<<<'PHP'
            function (array $context): array {
                return [
                    'schema' => ['title' => $context['_t']('Hello'), 'description' => 'After the call'],
                    'uischema' => ['type' => 'VerticalLayout', 'elements' => []],
                ];
            }
            PHP);

        $this->assertContains('After the call @ schema.description', $places);
    }

    #[Test]
    public function shouldScanTheDefinitionsThatAreInsideAnArrayThatIsNotOne(): void
    {
        $places = $this->placesOf(<<<'PHP'
            [
                'form' => ['schema' => ['title' => 'In a map']],
                ['schema' => ['title' => 'In a list']],
            ]
            PHP);

        $this->assertSame(['In a map @ schema.title', 'In a list @ schema.title'], $places);
    }

    #[Test]
    public function shouldScanEveryDefinitionOfAFileAndNotTheOnesThatAreInsideAnother(): void
    {
        $places = $this->placesOf(<<<'PHP'
            [
                'one' => [
                    'schema' => ['title' => 'One'],
                    'data' => ['schema' => ['title' => 'Inside one']],
                ],
                'two' => ['schema' => ['title' => 'Two']],
                'three' => ['uischema' => ['type' => 'VerticalLayout', 'label' => 'Three', 'elements' => []]],
            ]
            PHP);

        $this->assertSame(['One @ schema.title', 'Two @ schema.title', 'Three @ uischema.label'], $places);
    }

    #[Test]
    public function shouldReadEveryItemOfAListThatIsWrittenInTheCode(): void
    {
        $places = $this->placesOf(<<<'PHP'
            ['schema' => ['oneOf' => [['title' => 'First'], ['title' => 'Second'], ['title' => 'Third']]]]
            PHP);

        $this->assertSame(
            ['First @ schema.oneOf.0.title', 'Second @ schema.oneOf.1.title', 'Third @ schema.oneOf.2.title'],
            $places
        );
    }

    #[Test]
    public function shouldNameThePlaceOfAKeyThatIsNotAStringNorAnInteger(): void
    {
        $places = $this->placesOf(<<<'PHP'
            ['schema' => ['properties' => [true => ['title' => 'Yes'], 1.5 => ['title' => 'Float'], 7 => ['title' => 'Seven']]]]
            PHP);

        $this->assertSame(
            ['Yes @ schema.properties.true.title', 'Float @ schema.properties.1.5.title', 'Seven @ schema.properties.7.title'],
            $places
        );
    }

    #[Test]
    public function shouldReportAsDynamicWhatIsNotALiteral(): void
    {
        $places = $this->placesOf(<<<'PHP'
            ['schema' => ['title' => SOME_CONSTANT, 'description' => 'Fine'], 'uischema' => ['type' => 'VerticalLayout', 'label' => Foo::BAR, 'elements' => []]]
            PHP);

        $this->assertSame(
            ['(dynamic SOME_CONSTANT) @ schema.title', 'Fine @ schema.description', '(dynamic Foo::BAR) @ uischema.label'],
            $places
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideValuesThatAreNotText(): array
    {
        return [
            'an integer' => ['5'],
            'a float' => ['2.5'],
            'true' => ['true'],
            'true in capitals' => ['TRUE'],
            'false' => ['false'],
            'null' => ['null'],
            'null in capitals' => ['NULL'],
        ];
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('provideValuesThatAreNotText')]
    public function shouldNotReportAsATextAValueThatIsALiteralButNotAText(string $literal): void
    {
        $this->assertSame([], $this->placesOf("['schema' => ['title' => " . $literal . "]]"));
    }
}
