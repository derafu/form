<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Testing;

use Derafu\Translation\Exception\Core\TranslatableRuntimeException as RuntimeException;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use DOMDocument;
use DOMElement;
use DOMXPath;
use FilesystemIterator;
use JsonException;
use PHPUnit\Event\Event;
use PHPUnit\Event\Facade as EventFacade;
use PHPUnit\Event\Test\AfterLastTestMethodErrored;
use PHPUnit\Event\Test\AfterLastTestMethodFailed;
use PHPUnit\Event\Test\BeforeFirstTestMethodErrored;
use PHPUnit\Event\Test\BeforeFirstTestMethodFailed;
use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\PhpunitErrorTriggered;
use PHPUnit\Event\TestRunner\ExecutionAborted;
use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\Tracer\Tracer;
use PHPUnit\Runner\Extension\ChildProcessExtension;
use PHPUnit\Runner\Extension\ChildProcessFacade;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Extension of PHPUnit that fails the run of the whole suite when a form of
 * the project is not tested: no test sends it, no test sends it with valid
 * data, or no test breaks one of the rules of one of its fields (see
 * FormSubmissions).
 *
 * It is declared in the `phpunit.xml` of the project, with its parameters:
 *
 *   - `forms`: the directories of the definitions of the forms, separated by
 *     commas, relative to the directory of `phpunit.xml`. The name of a form
 *     is its path inside the directory without the extension, as the loaders
 *     load it (`settings/profile` for `settings/profile.form.php`).
 *   - `processed_elsewhere` (optional): the forms, separated by commas, that
 *     the project shows but that something else processes (the firewall of
 *     the login, for example): the record can not see them.
 *
 * It only checks a run of the whole suite that ran to the end without failures:
 * a run of some tests does not send every form, and a run that failed or
 * stopped may not have got to all of them. The whole suite is the selection of tests of
 * `phpunit.xml` (its groups and its default test suite) or all of the tests
 * (`--all`); a file, a filter, a group or a test suite given in the command
 * line is a run of some tests. The forms that are not tested are listed in a
 * warning of PHPUnit, which makes the run fail.
 *
 * A test that runs in a separate process records in that process: the
 * extension is also bootstrapped there, and when the test ends it leaves its
 * record in a directory of the run, which the main process joins to its own
 * before it checks.
 *
 * The warning is emitted with the event emitter of PHPUnit, which PHPUnit marks
 * as internal: it is the only way that an extension has to make the run fail.
 */
final class FormSubmissionsExtension implements ChildProcessExtension
{
    /**
     * The variable of the environment with the directory of the records of the
     * tests that run in separate processes. The child processes inherit it
     * from the main process.
     */
    private const string RECORDS = 'DERAFU_FORM_SUBMISSIONS_RECORDS';

    /**
     * The directory where this child process leaves its record, or null if
     * the run is not checked.
     */
    private ?string $records = null;

    /**
     * The extensions of the files of the definitions of the forms, as the
     * loaders of the package read them.
     */
    private const array EXTENSIONS = ['.form.php', '.form.yaml', '.form.json'];

    /**
     * The events of PHPUnit that make a run fail or stop before the end: a
     * test, or the setup or the teardown of its class, that fails or errors, a
     * test that PHPUnit can not run (a data provider that fails), and a run
     * that stops early (an option to stop on something, or the time limit).
     */
    private const array FAILURES = [
        Failed::class,
        Errored::class,
        BeforeFirstTestMethodFailed::class,
        BeforeFirstTestMethodErrored::class,
        AfterLastTestMethodFailed::class,
        AfterLastTestMethodErrored::class,
        PhpunitErrorTriggered::class,
        ExecutionAborted::class,
    ];

    /**
     * {@inheritDoc}
     */
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $tracer = self::tracer($configuration, $parameters);
        if ($tracer !== null) {
            $facade->registerTracer($tracer);
        }
    }

    /**
     * The tracer that checks a run, or null if the run is not one of the whole
     * suite. When it is, it reads the forms and creates the directory where
     * the child processes leave their records.
     *
     * The tracer receives every event of the run: it records the ones that
     * make the run fail or stop, and when the run ends it joins the records
     * of the child processes and emits the warning.
     *
     * @throws InvalidArgumentException If the parameters are not valid.
     * @throws RuntimeException If the directory of the records can not be
     * created or the configuration of PHPUnit can not be read.
     */
    public static function tracer(Configuration $configuration, ParameterCollection $parameters): ?Tracer
    {
        if (!self::runsTheWholeSuite($configuration)) {
            return null;
        }

        $base = $configuration->hasConfigurationFile() ? dirname($configuration->configurationFile()) : getcwd();
        $forms = self::forms($parameters, (string) $base);
        $records = self::createRecords();

        return new class ($forms, $records) implements Tracer {
            /**
             * @param list<string> $forms
             */
            public function __construct(
                private readonly array $forms,
                private readonly string $records,
            ) {
            }

            public function trace(Event $event): void
            {
                if (FormSubmissionsExtension::isAFailure($event)) {
                    FormSubmissions::failed();
                }

                if ($event instanceof ExecutionFinished) {
                    FormSubmissionsExtension::joinRecords($this->records);
                    $warning = FormSubmissionsExtension::warning($this->forms);
                    if ($warning !== null) {
                        EventFacade::emitter()->testRunnerTriggeredPhpunitWarning($warning);
                    }
                }
            }
        };
    }

    /**
     * Whether an event makes the run fail or stop before the end.
     */
    public static function isAFailure(Event $event): bool
    {
        return in_array($event::class, self::FAILURES, true);
    }

    /**
     * {@inheritDoc}
     */
    public function bootstrapChildProcess(Configuration $configuration, ChildProcessFacade $facade, ParameterCollection $parameters): void
    {
        $records = getenv(self::RECORDS);
        $this->records = is_string($records) && $records !== '' ? $records : null;
    }

    /**
     * {@inheritDoc}
     */
    public function shutdownChildProcess(): void
    {
        if ($this->records !== null) {
            self::leaveRecord($this->records . '/' . getmypid() . '.json');
        }
    }

    /**
     * Leaves in a file the record of this process.
     *
     * @throws RuntimeException If the file can not be written.
     */
    public static function leaveRecord(string $file): void
    {
        if (@file_put_contents($file, json_encode(FormSubmissions::export(), JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException(['The record of forms "{file}" can not be written.', 'file' => $file]);
        }
    }

    /**
     * Joins to the record of this process the ones that the child processes
     * left in a directory, and removes the directory.
     *
     * @throws RuntimeException If a record can not be read or is not JSON.
     * @throws InvalidArgumentException If a record is not one that
     * FormSubmissions::export() gives.
     */
    public static function joinRecords(string $directory): void
    {
        foreach (glob($directory . '/*.json') ?: [] as $file) {
            $content = @file_get_contents($file);
            if ($content === false) {
                throw new RuntimeException(['The record of forms "{file}" can not be read.', 'file' => $file]);
            }

            try {
                FormSubmissions::merge(json_decode($content, true, 512, JSON_THROW_ON_ERROR));
            } catch (JsonException $e) {
                throw new RuntimeException(['The record of forms "{file}" is not valid JSON: {error}', 'file' => $file, 'error' => $e->getMessage()], 0, $e);
            }

            unlink($file);
        }

        @rmdir($directory);
    }

    /**
     * Whether the groups and the test suites of a run are the selection of
     * tests of `phpunit.xml`: its groups and its default test suite, or no
     * selection when the run ignores the one of the file (`--all`).
     *
     * @param string|null $configurationFile The `phpunit.xml` of the run.
     * @param bool $ignoresTheSelectionOfTheFile Whether the run ignores the
     * selection of `phpunit.xml`.
     * @param list<string> $groups The groups of the run.
     * @param list<string> $excludeGroups The groups that the run excludes.
     * @param list<string> $testSuites The test suites of the run.
     * @param string|null $defaultTestSuite The default test suite of the
     * `phpunit.xml` of the run.
     * @throws RuntimeException If `phpunit.xml` can not be read.
     */
    public static function isTheSelectionOfTheFile(
        ?string $configurationFile,
        bool $ignoresTheSelectionOfTheFile,
        array $groups,
        array $excludeGroups,
        array $testSuites,
        ?string $defaultTestSuite,
    ): bool {
        $fileGroups = [];
        $fileExcludeGroups = [];
        $fileTestSuites = [];
        if (!$ignoresTheSelectionOfTheFile) {
            if ($configurationFile !== null) {
                $xpath = self::xpathOf($configurationFile);
                $fileGroups = self::textsOf($xpath, 'groups/include/group');
                $fileExcludeGroups = array_values(array_diff(self::textsOf($xpath, 'groups/exclude/group'), $fileGroups));
            }

            $fileTestSuites = array_values(array_filter(explode(',', (string) $defaultTestSuite), static fn (string $name): bool => $name !== ''));
        }

        sort($groups);
        sort($excludeGroups);
        sort($testSuites);
        sort($fileGroups);
        sort($fileExcludeGroups);
        sort($fileTestSuites);

        return $groups === $fileGroups && $excludeGroups === $fileExcludeGroups && $testSuites === $fileTestSuites;
    }

    /**
     * The forms to check, from the parameters of the extension: the ones of the
     * directories of `forms`, without the ones of `processed_elsewhere`.
     *
     * @param ParameterCollection $parameters The parameters of the extension.
     * @param string $base The directory of the relative directories (the one
     * of `phpunit.xml`).
     * @return list<string>
     * @throws InvalidArgumentException If there are no directories, one of
     * them does not exist, or a form that is processed elsewhere is not in them.
     */
    public static function forms(ParameterCollection $parameters, string $base): array
    {
        $directories = self::listParameter($parameters, 'forms');
        $processedElsewhere = self::listParameter($parameters, 'processed_elsewhere');

        if ($directories === []) {
            throw new InvalidArgumentException(
                'The extension of the forms needs the parameter "forms" with the directories of the definitions.'
            );
        }

        $forms = [];
        foreach ($directories as $directory) {
            $path = str_starts_with($directory, '/') ? $directory : $base . '/' . $directory;
            if (!is_dir($path)) {
                throw new InvalidArgumentException([
                    'The directory of forms "{directory}" does not exist.',
                    'directory' => $path,
                ]);
            }

            foreach (self::formsIn($path) as $form) {
                $forms[$form] = true;
            }
        }

        foreach ($processedElsewhere as $form) {
            if (!isset($forms[$form])) {
                throw new InvalidArgumentException([
                    'The form "{form}" that is processed elsewhere is not in the directories of forms.',
                    'form' => $form,
                ]);
            }

            unset($forms[$form]);
        }

        $forms = array_keys($forms);
        sort($forms);

        return $forms;
    }

    /**
     * The warning with the forms that are not tested, or null when there is
     * nothing to say: all of them are tested, or the run failed or stopped.
     *
     * @param list<string> $forms The forms to check.
     * @return non-empty-string|null
     */
    public static function warning(array $forms): ?string
    {
        if (FormSubmissions::hasFailures()) {
            return null;
        }

        $gaps = FormSubmissions::gaps($forms);

        return $gaps === [] ? null : "Forms that the tests do not cover:\n- " . implode("\n- ", $gaps);
    }

    /**
     * The names of the forms of a directory: the path of each definition
     * inside it, without the extension.
     *
     * @return list<string>
     */
    private static function formsIn(string $directory): array
    {
        $forms = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), strlen($directory) + 1);
            foreach (self::EXTENSIONS as $extension) {
                if (str_ends_with($relative, $extension)) {
                    $forms[] = substr($relative, 0, -strlen($extension));
                }
            }
        }

        return $forms;
    }

    /**
     * The values of a parameter that is a list separated by commas.
     *
     * @return list<string>
     */
    private static function listParameter(ParameterCollection $parameters, string $name): array
    {
        if (!$parameters->has($name)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $parameters->get($name))), static fn (string $value): bool => $value !== ''));
    }

    /**
     * Whether the run is the one of the whole suite: no file, filter, group,
     * test suite or other selection of tests besides the one of `phpunit.xml`.
     */
    private static function runsTheWholeSuite(Configuration $configuration): bool
    {
        return !$configuration->hasCliArguments()
            && !$configuration->hasTestFilesFile()
            && !$configuration->hasFilter()
            && !$configuration->hasExcludeFilter()
            && !$configuration->hasTestIdFilter()
            && !$configuration->hasTestIdFilterFile()
            && !$configuration->hasTestsCovering()
            && !$configuration->hasTestsUsing()
            && !$configuration->hasTestsRequiringPhpExtension()
            && $configuration->excludeTestSuites() === []
            && self::isTheSelectionOfTheFile(
                $configuration->hasConfigurationFile() ? $configuration->configurationFile() : null,
                $configuration->ignoreTestSelectionInXmlConfiguration(),
                $configuration->hasGroups() ? $configuration->groups() : [],
                $configuration->hasExcludeGroups() ? $configuration->excludeGroups() : [],
                $configuration->includeTestSuites(),
                $configuration->hasDefaultTestSuite() ? $configuration->defaultTestSuite() : null,
            );
    }

    /**
     * Creates the directory of the records of the tests that run in separate
     * processes, and gives it to them in the environment.
     *
     * @throws RuntimeException If the directory can not be created.
     */
    private static function createRecords(): string
    {
        $records = sys_get_temp_dir() . '/derafu-form-submissions-' . bin2hex(random_bytes(8));
        if (!@mkdir($records, 0o700)) {
            throw new RuntimeException(['The directory of the records of forms "{directory}" can not be created.', 'directory' => $records]);
        }

        putenv(self::RECORDS . '=' . $records);

        return $records;
    }

    /**
     * The XPath of `phpunit.xml`, from its root.
     *
     * @throws RuntimeException If the file can not be read.
     */
    private static function xpathOf(string $file): DOMXPath
    {
        $document = new DOMDocument();
        if (!@$document->load($file)) {
            throw new RuntimeException(['The configuration of PHPUnit "{file}" can not be read.', 'file' => $file]);
        }

        return new DOMXPath($document);
    }

    /**
     * The texts of the elements of a path of `phpunit.xml`, from its root.
     *
     * @return list<string>
     */
    private static function textsOf(DOMXPath $xpath, string $path): array
    {
        $texts = [];
        foreach ($xpath->query($path, $xpath->document->documentElement) ?: [] as $node) {
            if ($node instanceof DOMElement && $node->textContent !== '') {
                $texts[] = $node->textContent;
            }
        }

        return $texts;
    }
}
