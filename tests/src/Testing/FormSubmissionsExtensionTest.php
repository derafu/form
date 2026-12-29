<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Testing;

use Derafu\Form\Testing\FormSubmissions;
use Derafu\Form\Testing\FormSubmissionsExtension;
use Derafu\Translation\Exception\Core\TranslatableRuntimeException;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PHPUnit\Runner\Extension\ParameterCollection;

/**
 * The extension that fails the run when a form is not tested.
 *
 * The forms to check, from the parameters, and the warning are tested here;
 * the extension in a run of PHPUnit (which runs are checked, and that the
 * warning makes the run fail) is tested by running the project of
 * `tests/fixtures/testing/project` with PHPUnit.
 */
#[CoversClass(FormSubmissionsExtension::class)]
#[UsesClass(\Derafu\Form\Testing\FormSubmissions::class)]
final class FormSubmissionsExtensionTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/testing';

    protected function setUp(): void
    {
        FormSubmissions::reset();
    }

    /**
     * The directories for records that the test created.
     *
     * @var list<string>
     */
    private array $directories = [];

    protected function tearDown(): void
    {
        FormSubmissions::reset();
        foreach ($this->directories as $directory) {
            foreach (glob($directory . '/*') ?: [] as $path) {
                is_dir($path) ? rmdir($path) : unlink($path);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    /**
     * @param array<string, string> $parameters
     * @return list<string>
     */
    private static function forms(array $parameters): array
    {
        return FormSubmissionsExtension::forms(ParameterCollection::fromArray($parameters), self::FIXTURES);
    }

    public function testTheFormsAreTheDefinitionsOfTheDirectoriesByTheirName(): void
    {
        $this->assertSame(
            ['code', 'contacts', 'login', 'notes', 'profile', 'quantity', 'settings/roles', 'terms'],
            self::forms(['forms' => 'forms']),
        );
    }

    public function testADirectoryCanBeAbsoluteAndTwoDirectoriesCanHaveTheSameForms(): void
    {
        $forms = self::forms(['forms' => dirname(__DIR__, 2) . '/fixtures/testing/forms, forms/settings,,forms']);

        $this->assertSame(['code', 'contacts', 'login', 'notes', 'profile', 'quantity', 'roles', 'settings/roles', 'terms'], $forms);
    }

    public function testTheFormsProcessedElsewhereAreNotChecked(): void
    {
        $this->assertSame(
            ['code', 'contacts', 'notes', 'profile', 'quantity', 'terms'],
            self::forms(['forms' => 'forms', 'processed_elsewhere' => ' login , settings/roles,']),
        );
    }

    /**
     * @param array<string, string> $parameters
     */
    #[DataProvider('provideInvalidParameters')]
    public function testInvalidParametersAreRejected(array $parameters, string $message): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::forms($parameters);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function provideInvalidParameters(): array
    {
        return [
            'no directories' => [[], 'needs the parameter "forms"'],
            'empty directories' => [['forms' => ' , '], 'needs the parameter "forms"'],
            'a directory that does not exist' => [['forms' => 'forms,missing'], 'The directory of forms "' . self::FIXTURES . '/missing" does not exist.'],
            'a file as directory' => [['forms' => 'forms/profile.form.php'], 'does not exist.'],
            'a form processed elsewhere that is not there' => [['forms' => 'forms', 'processed_elsewhere' => 'logout'], 'The form "logout" that is processed elsewhere'],
        ];
    }

    public function testTheWarningListsTheForms(): void
    {
        FormSubmissions::sent('notes');
        FormSubmissions::valid('notes');

        $this->assertSame(
            "Forms that the tests do not cover:\n- profile: no test sends it.\n- quantity: no test sends it.",
            FormSubmissionsExtension::warning(['notes', 'profile', 'quantity']),
        );
    }

    public function testThereIsNoWarningWhenEveryFormIsCovered(): void
    {
        FormSubmissions::sent('notes');
        FormSubmissions::valid('notes');

        $this->assertNull(FormSubmissionsExtension::warning(['notes']));
    }

    public function testThereIsNoWarningWhenATestFailed(): void
    {
        FormSubmissions::failed();

        $this->assertNull(FormSubmissionsExtension::warning(['notes']));
    }

    /**
     * @param list<string> $groups
     * @param list<string> $excludeGroups
     * @param list<string> $testSuites
     */
    #[DataProvider('provideSelections')]
    public function testTheSelectionOfARunIsComparedWithTheOneOfTheFile(
        ?string $file,
        bool $ignoresTheFile,
        array $groups,
        array $excludeGroups,
        array $testSuites,
        ?string $defaultTestSuite,
        bool $expected,
    ): void {
        $this->assertSame($expected, FormSubmissionsExtension::isTheSelectionOfTheFile(
            $file === null ? null : self::FIXTURES . '/phpunit/' . $file,
            $ignoresTheFile,
            $groups,
            $excludeGroups,
            $testSuites,
            $defaultTestSuite,
        ));
    }

    /**
     * @return array<string, array{string|null, bool, list<string>, list<string>, list<string>, string|null, bool}>
     */
    public static function provideSelections(): array
    {
        return [
            'no file and no selection' => [null, false, [], [], [], null, true],
            'no file and a group' => [null, false, ['unit'], [], [], null, false],
            'a file without selection' => ['none.xml', false, [], [], [], null, true],
            'the groups of the file, in another order' => ['groups.xml', false, ['api', 'unit'], ['slow'], [], null, true],
            'a group less than the file' => ['groups.xml', false, ['unit'], ['slow'], [], null, false],
            'a group more than the file' => ['groups.xml', false, ['api', 'unit', 'web'], ['slow'], [], null, false],
            'without the excluded group of the file' => ['groups.xml', false, ['api', 'unit'], [], [], null, false],
            'another excluded group' => ['groups.xml', false, ['api', 'unit'], ['slow', 'web'], [], null, false],
            'the default test suites' => ['none.xml', false, [], [], ['unit', 'api'], 'api,unit,', true],
            'another test suite' => ['none.xml', false, [], [], ['other'], 'unit', false],
            'no test suite with a default one' => ['none.xml', false, [], [], [], 'unit', false],
            'all the tests' => ['groups.xml', true, [], [], [], 'unit', true],
            'all the tests and a group' => ['groups.xml', true, ['unit'], [], [], null, false],
            'all the tests and an excluded group' => ['groups.xml', true, [], ['slow'], [], null, false],
            'all the tests and a test suite' => ['groups.xml', true, [], [], ['unit'], 'unit', false],
        ];
    }

    public function testAFileThatIsNotXmlIsRejected(): void
    {
        $this->expectException(TranslatableRuntimeException::class);
        $this->expectExceptionMessage('The configuration of PHPUnit "' . self::FIXTURES . '/phpunit/broken.xml" can not be read.');

        FormSubmissionsExtension::isTheSelectionOfTheFile(self::FIXTURES . '/phpunit/broken.xml', false, [], [], [], null);
    }

    public function testTheRecordsThatTheChildProcessesLeaveAreJoined(): void
    {
        $directory = $this->recordsDirectory();
        FormSubmissions::sent('notes');
        FormSubmissions::valid('notes');
        FormSubmissionsExtension::leaveRecord($directory . '/1.json');
        FormSubmissions::reset();
        FormSubmissions::sent('profile');
        FormSubmissions::rule('profile', 'name', 'required');
        FormSubmissionsExtension::leaveRecord($directory . '/2.json');
        FormSubmissions::reset();

        FormSubmissionsExtension::joinRecords($directory);

        $this->assertSame([
            'profile: no test sends it with valid data.',
            'profile: no test breaks the rule "required" of the field "name".',
        ], FormSubmissions::gaps(['notes', 'profile']));
        $this->assertDirectoryDoesNotExist($directory, 'The directory of the records is removed.');
    }

    public function testADirectoryWithoutRecordsAddsNothing(): void
    {
        $directory = $this->recordsDirectory();

        FormSubmissionsExtension::joinRecords($directory);

        $this->assertSame(['notes: no test sends it.'], FormSubmissions::gaps(['notes']));
        $this->assertDirectoryDoesNotExist($directory);
    }

    public function testARecordThatCanNotBeWrittenIsAnError(): void
    {
        $file = $this->recordsDirectory() . '/missing/1.json';

        $this->expectException(TranslatableRuntimeException::class);
        $this->expectExceptionMessage('The record of forms "' . $file . '" can not be written.');

        FormSubmissionsExtension::leaveRecord($file);
    }

    public function testARecordThatCanNotBeReadIsAnError(): void
    {
        $directory = $this->recordsDirectory();
        file_put_contents($directory . '/1.json', '{}');
        chmod($directory . '/1.json', 0o000);

        $this->expectException(TranslatableRuntimeException::class);
        $this->expectExceptionMessage('The record of forms "' . $directory . '/1.json" can not be read.');

        FormSubmissionsExtension::joinRecords($directory);
    }

    public function testARecordThatIsNotJsonIsAnError(): void
    {
        $directory = $this->recordsDirectory();
        file_put_contents($directory . '/1.json', '{"sent":');

        $this->expectException(TranslatableRuntimeException::class);
        $this->expectExceptionMessage('The record of forms "' . $directory . '/1.json" is not valid JSON: Syntax error');

        FormSubmissionsExtension::joinRecords($directory);
    }

    public function testARecordThatExportDoesNotGiveIsAnError(): void
    {
        $directory = $this->recordsDirectory();
        file_put_contents($directory . '/1.json', '{"sent": "notes"}');

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage('The key "sent" of the record of forms must be a list.');

        FormSubmissionsExtension::joinRecords($directory);
    }

    public function testTheRunFailsWhenAFormIsNotCovered(): void
    {
        [$exit, $output] = $this->runProject('OneFormSent');

        $this->assertSame(1, $exit, $output);
        $this->assertStringContainsString("Forms that the tests do not cover:\n- code: no test sends it.\n- contacts: no test sends it.\n- profile: no test sends it.\n- quantity: no test sends it.\n- settings/roles: no test sends it.\n", $output);
        $this->assertStringNotContainsString('login', $output, 'The form that is processed elsewhere is not checked.');
    }

    public function testTheRunPassesWhenEveryFormIsCovered(): void
    {
        [$exit, $output] = $this->runProject('AllFormsCovered');

        $this->assertSame(0, $exit, $output);
        $this->assertStringNotContainsString('Forms that the tests do not cover', $output);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('provideRunsOfSomeTests')]
    public function testARunOfSomeTestsIsNotChecked(string $project, array $arguments): void
    {
        [$exit, $output] = $this->runProject($project, ...$arguments);

        $this->assertSame(0, $exit, $output);
        $this->assertStringNotContainsString('Forms that the tests do not cover', $output);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideRunsOfSomeTests(): array
    {
        return [
            'a filter' => ['OneFormSent', ['--filter', 'testSendsTheNotes']],
            'a group' => ['OneFormSentWithoutTheSlowGroup', ['--group', 'slow']],
            'other excluded groups' => ['OneFormSentWithoutTheSlowGroup', ['--exclude-group', 'none']],
            'another test suite' => ['OneFormSentInTheDefaultTestSuite', ['--testsuite', 'other']],
        ];
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('provideRunsOfTheWholeSuite')]
    public function testTheSelectionOfTheFileIsTheWholeSuite(string $project, array $arguments): void
    {
        [$exit, $output] = $this->runProject($project, ...$arguments);

        $this->assertSame(1, $exit, $output);
        $this->assertStringContainsString("Forms that the tests do not cover:\n- code: no test sends it.\n", $output);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideRunsOfTheWholeSuite(): array
    {
        return [
            'the groups of the file' => ['OneFormSentWithoutTheSlowGroup', []],
            'the default test suite of the file' => ['OneFormSentInTheDefaultTestSuite', []],
            'all the tests' => ['OneFormSentInTheDefaultTestSuite', ['--all']],
        ];
    }

    public function testTheFormsSentInSeparateProcessesCount(): void
    {
        [$exit, $output] = $this->runProject('AllFormsCoveredInSeparateProcesses');
        $this->assertSame(0, $exit, $output);
        $this->assertStringNotContainsString('Forms that the tests do not cover', $output);

        [$exit, $output] = $this->runProject('OneFormSentInSeparateProcesses');
        $this->assertSame(1, $exit, $output);
        $this->assertStringContainsString('- profile: no test sends it.', $output);
        $this->assertStringNotContainsString('- notes:', $output, 'The form that the test sent in its process counts.');
    }

    /**
     * A directory for records, in the temporary directory of the system, that
     * the test removes when it ends.
     */
    private function recordsDirectory(): string
    {
        $directory = self::temporary() . '/derafu-form-tests-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $this->directories[] = $directory;

        return $directory;
    }

    public function testARunWithAFailureOrAnErrorIsNotChecked(): void
    {
        foreach (['OneFormSentAndFailed' => 1, 'OneFormSentAndErrored' => 2, 'OneFormSentAndAClassErrored' => 2] as $project => $code) {
            [$exit, $output] = $this->runProject($project);

            $this->assertSame($code, $exit, $output);
            $this->assertStringNotContainsString('Forms that the tests do not cover', $output, $project);
        }
    }

    /**
     * The temporary directory of the run (see `tests/bootstrap.php`), which
     * is removed with whatever is left inside, also by a later run when the
     * process of this one is killed.
     */
    private static function temporary(): string
    {
        $temporary = getenv('DERAFU_FORM_TESTS_TEMPORARY');
        self::assertIsString($temporary);

        return $temporary;
    }

    /**
     * Runs the tests of the fixture project with PHPUnit.
     *
     * @return array{int, string} The exit code and the output (the standard one,
     * then the one of the errors).
     */
    private function runProject(string $project, string ...$arguments): array
    {
        $command = [
            PHP_BINARY,
            dirname(__DIR__, 3) . '/vendor/bin/phpunit',
            '--configuration',
            self::FIXTURES . '/project/' . $project . '.xml',
            ...array_values($arguments),
        ];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['XDEBUG_MODE' => 'off', 'TMPDIR' => self::temporary()] + getenv());
        $this->assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]) . (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output];
    }
}
