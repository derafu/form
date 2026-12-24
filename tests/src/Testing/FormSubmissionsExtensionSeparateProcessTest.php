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
use Derafu\Translation\Exception\Core\TranslatableRuntimeException as RuntimeException;
use Exception;
use PHPUnit\Event\Code\ClassMethod;
use PHPUnit\Event\Code\TestMethodBuilder;
use PHPUnit\Event\Code\ThrowableBuilder;
use PHPUnit\Event\CollectingDispatcher;
use PHPUnit\Event\DirectDispatcher;
use PHPUnit\Event\Event;
use PHPUnit\Event\Telemetry\CpuTime;
use PHPUnit\Event\Telemetry\Duration;
use PHPUnit\Event\Telemetry\Info;
use PHPUnit\Event\Telemetry\MemoryUsage;
use PHPUnit\Event\Telemetry\System;
use PHPUnit\Event\Telemetry\SystemCpuTimeMeter;
use PHPUnit\Event\Telemetry\SystemGarbageCollectorStatusProvider;
use PHPUnit\Event\Telemetry\SystemMemoryMeter;
use PHPUnit\Event\Telemetry\SystemStopWatch;
use PHPUnit\Event\Test\AfterLastTestMethodErrored;
use PHPUnit\Event\Test\AfterLastTestMethodFailed;
use PHPUnit\Event\Test\BeforeFirstTestMethodErrored;
use PHPUnit\Event\Test\BeforeFirstTestMethodFailed;
use PHPUnit\Event\Test\DeprecationTriggered;
use PHPUnit\Event\Test\DeprecationTriggeredSubscriber;
use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\Passed;
use PHPUnit\Event\Test\PhpunitErrorTriggered;
use PHPUnit\Event\TestRunner\ExecutionAborted;
use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\Tracer\Tracer;
use PHPUnit\Event\TypeMap;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PHPUnit\Runner\Extension\ChildProcessExtensionFacade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Builder;
use PHPUnit\TextUI\Configuration\Configuration;

#[CoversClass(FormSubmissionsExtension::class)]
#[UsesClass(FormSubmissions::class)]
final class FormSubmissionsExtensionSeparateProcessTest extends TestCase
{
    /**
     * The temporary directory of the test, inside the one of the run (see
     * `tests/bootstrap.php`), which removes it with whatever is left inside.
     */
    private string $temporary;

    /**
     * Creates the temporary directory of the test and makes it the temporary
     * directory of PHP while the test runs.
     */
    protected function setUp(): void
    {
        $this->temporary = getenv('DERAFU_FORM_TESTS_TEMPORARY') . '/' . bin2hex(random_bytes(8));
        mkdir($this->temporary);
        putenv('TMPDIR=' . $this->temporary);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('provideRuns')]
    #[RunInSeparateProcess]
    public function testChecksOnlyTheRunsOfTheWholeSuite(string $project, array $arguments, bool $whole): void
    {
        $tracer = FormSubmissionsExtension::tracer($this->configuration($project, $arguments), $this->parameters());
        $records = getenv('DERAFU_FORM_SUBMISSIONS_RECORDS');
        $permissions = is_string($records) ? fileperms($records) & 0o777 : null;

        $this->assertSame($whole, $tracer !== null);
        $this->assertSame($whole ? 0o700 : null, $permissions);
    }

    /**
     * @return array<string, array{string, list<string>, bool}>
     */
    public static function provideRuns(): array
    {
        return [
            'plain' => ['OneFormSent', [], true],
            'xml groups' => ['OneFormSentWithoutTheSlowGroup', [], true],
            'xml suite' => ['OneFormSentInTheDefaultTestSuite', [], true],
            'all' => ['OneFormSentInTheDefaultTestSuite', ['--all'], true],
            'group' => ['OneFormSentWithoutTheSlowGroup', ['--group', 'slow'], false],
            'filter' => ['OneFormSent', ['--filter', 'x'], false],
            'exclude filter' => ['OneFormSent', ['--exclude-filter', 'x'], false],
            'test suite' => ['OneFormSentInTheDefaultTestSuite', ['--testsuite', 'other'], false],
            'exclude test suite' => ['OneFormSent', ['--exclude-testsuite', 'project'], false],
            'file' => ['OneFormSent', ['tests/src/Testing/Fixture/OneFormSent.php'], false],
            'covers' => ['OneFormSent', ['--covers', 'X'], false],
            'uses' => ['OneFormSent', ['--uses', 'X'], false],
            'requires extension' => ['OneFormSent', ['--requires-php-extension', 'json'], false],
        ];
    }

    #[RunInSeparateProcess]
    public function testTheDirectoryOfTheRecordsMustBeCreated(): void
    {
        putenv('TMPDIR=' . $this->temporary . '/missing/temp');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^The directory of the records of forms ".+\\/var\\/tmp\\/[0-9]+-[0-9a-f]{16}\\/[0-9a-f]{16}\\/missing\\/temp\\/derafu-form-submissions-[0-9a-f]{16}" can not be created\\.$/');

        $this->tracer();
    }

    /**
     * @param class-string<Event> $event
     */
    #[DataProvider('provideFailures')]
    #[RunInSeparateProcess]
    public function testAnEventThatFailsOrStopsTheRunIsAFailureOfTheRun(string $event): void
    {
        $this->tracer()->trace($this->failures()[$event]);

        $this->assertTrue(FormSubmissions::hasFailures());
    }

    /**
     * @return array<string, array{class-string<Event>}>
     */
    public static function provideFailures(): array
    {
        return [
            'a test failed' => [Failed::class],
            'a test errored' => [Errored::class],
            'the setup of a class failed' => [BeforeFirstTestMethodFailed::class],
            'the setup of a class errored' => [BeforeFirstTestMethodErrored::class],
            'the teardown of a class failed' => [AfterLastTestMethodFailed::class],
            'the teardown of a class errored' => [AfterLastTestMethodErrored::class],
            'phpunit could not run a test' => [PhpunitErrorTriggered::class],
            'the run stopped' => [ExecutionAborted::class],
        ];
    }

    #[RunInSeparateProcess]
    public function testATestThatPassedIsNotAFailureOfTheRun(): void
    {
        $this->tracer()->trace(new Passed(self::info(), TestMethodBuilder::fromTestCase($this)));

        $this->assertFalse(FormSubmissions::hasFailures());
    }

    #[RunInSeparateProcess]
    public function testTheEndOfTheRunJoinsTheRecordsOfTheChildProcesses(): void
    {
        $tracer = $this->tracer();
        $records = (string) getenv('DERAFU_FORM_SUBMISSIONS_RECORDS');
        file_put_contents($records . '/1.json', '{"sent":["child"],"valid":[],"rules":[],"broken":[]}');
        FormSubmissions::failed();

        $tracer->trace(new ExecutionFinished(self::info()));

        $this->assertSame(['child'], FormSubmissions::export()['sent']);
        $this->assertDirectoryDoesNotExist($records);
    }

    #[RunInSeparateProcess]
    public function testAChildProcessLeavesItsRecord(): void
    {
        $records = $this->temporary . '/records';
        mkdir($records);
        putenv('DERAFU_FORM_SUBMISSIONS_RECORDS=' . $records);
        FormSubmissions::sent('child');

        $extension = new FormSubmissionsExtension();
        $extension->bootstrapChildProcess(
            $this->configuration('OneFormSent', []),
            $this->childProcessFacade(),
            $this->parameters(),
        );
        $extension->shutdownChildProcess();
        $files = glob($records . '/*.json') ?: [];
        $record = $files === [] ? '' : (string) file_get_contents($files[0]);

        $this->assertSame([$records . '/' . getmypid() . '.json'], $files);
        $this->assertSame(json_encode(FormSubmissions::export()), $record);
    }

    #[RunInSeparateProcess]
    public function testAChildProcessOfARunThatIsNotCheckedLeavesNoRecord(): void
    {
        $records = $this->temporary . '/records';
        mkdir($records);
        putenv('DERAFU_FORM_SUBMISSIONS_RECORDS=');

        $extension = new FormSubmissionsExtension();
        $extension->bootstrapChildProcess(
            $this->configuration('OneFormSent', []),
            $this->childProcessFacade(),
            $this->parameters(),
        );
        $extension->shutdownChildProcess();
        $files = glob($records . '/*') ?: [];

        $this->assertSame([], $files);
    }

    private function tracer(): Tracer
    {
        $tracer = FormSubmissionsExtension::tracer($this->configuration('OneFormSent', []), $this->parameters());
        $this->assertNotNull($tracer);

        return $tracer;
    }

    /**
     * @param list<string> $arguments
     */
    private function configuration(string $project, array $arguments): Configuration
    {
        return (new Builder())->build(['phpunit', '--configuration', dirname(__DIR__, 2) . '/fixtures/testing/project/' . $project . '.xml', ...$arguments]);
    }

    private function parameters(): ParameterCollection
    {
        return ParameterCollection::fromArray(['forms' => '../forms', 'processed_elsewhere' => 'login']);
    }

    private function childProcessFacade(): ChildProcessExtensionFacade
    {
        $map = new TypeMap();
        $map->addMapping(DeprecationTriggeredSubscriber::class, DeprecationTriggered::class);

        return new ChildProcessExtensionFacade(new CollectingDispatcher(new DirectDispatcher($map)));
    }

    /**
     * The events of PHPUnit, about this test or its class, that make a run
     * fail or stop, by their class.
     *
     * @return array<class-string<Event>, Event>
     */
    private function failures(): array
    {
        $throwable = ThrowableBuilder::from(new Exception('x'));
        $setUp = new ClassMethod(self::class, 'setUpBeforeClass');
        $tearDown = new ClassMethod(self::class, 'tearDownAfterClass');

        return [
            Failed::class => new Failed(self::info(), TestMethodBuilder::fromTestCase($this), $throwable, null),
            Errored::class => new Errored(self::info(), TestMethodBuilder::fromTestCase($this), $throwable),
            BeforeFirstTestMethodFailed::class => new BeforeFirstTestMethodFailed(self::info(), self::class, $setUp, $throwable),
            BeforeFirstTestMethodErrored::class => new BeforeFirstTestMethodErrored(self::info(), self::class, $setUp, $throwable),
            AfterLastTestMethodFailed::class => new AfterLastTestMethodFailed(self::info(), self::class, $tearDown, $throwable),
            AfterLastTestMethodErrored::class => new AfterLastTestMethodErrored(self::info(), self::class, $tearDown, $throwable),
            PhpunitErrorTriggered::class => new PhpunitErrorTriggered(self::info(), TestMethodBuilder::fromTestCase($this), 'x'),
            ExecutionAborted::class => new ExecutionAborted(self::info()),
        ];
    }

    private static function info(): Info
    {
        $snapshot = (new System(new SystemStopWatch(), new SystemMemoryMeter(), new SystemGarbageCollectorStatusProvider(), new SystemCpuTimeMeter()))->snapshot();
        $duration = Duration::fromSecondsAndNanoseconds(0, 0);
        $memory = MemoryUsage::fromBytes(0);
        $cpu = CpuTime::fromSecondsAndNanoseconds(0, 0);

        return new Info($snapshot, $duration, $memory, $duration, $memory, $cpu, $cpu, $cpu, $cpu, $cpu, $cpu);
    }
}
