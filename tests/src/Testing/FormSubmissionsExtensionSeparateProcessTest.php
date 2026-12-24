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
use PHPUnit\Event\Code\TestMethodBuilder;
use PHPUnit\Event\Code\ThrowableBuilder;
use PHPUnit\Event\CollectingDispatcher;
use PHPUnit\Event\DirectDispatcher;
use PHPUnit\Event\Subscriber;
use PHPUnit\Event\Telemetry\CpuTime;
use PHPUnit\Event\Telemetry\Duration;
use PHPUnit\Event\Telemetry\Info;
use PHPUnit\Event\Telemetry\MemoryUsage;
use PHPUnit\Event\Telemetry\System;
use PHPUnit\Event\Telemetry\SystemCpuTimeMeter;
use PHPUnit\Event\Telemetry\SystemGarbageCollectorStatusProvider;
use PHPUnit\Event\Telemetry\SystemMemoryMeter;
use PHPUnit\Event\Telemetry\SystemStopWatch;
use PHPUnit\Event\Test\DeprecationTriggered;
use PHPUnit\Event\Test\DeprecationTriggeredSubscriber;
use PHPUnit\Event\Test\Errored;
use PHPUnit\Event\Test\ErroredSubscriber;
use PHPUnit\Event\Test\Failed;
use PHPUnit\Event\Test\FailedSubscriber;
use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\TestRunner\ExecutionFinishedSubscriber;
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
        $subscribers = FormSubmissionsExtension::subscribers($this->configuration($project, $arguments), $this->parameters());
        $records = getenv('DERAFU_FORM_SUBMISSIONS_RECORDS');
        $permissions = is_string($records) ? fileperms($records) & 0o777 : null;

        $this->assertSame($whole ? 3 : 0, count($subscribers));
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

        $this->subscribers();
    }

    #[RunInSeparateProcess]
    public function testAFailedTestIsAFailureOfTheRun(): void
    {
        foreach ($this->subscribers() as $subscriber) {
            if ($subscriber instanceof FailedSubscriber) {
                $subscriber->notify(new Failed($this->info(), TestMethodBuilder::fromTestCase($this), ThrowableBuilder::from(new Exception('x')), null));
            }
        }

        $this->assertTrue(FormSubmissions::hasFailures());
    }

    #[RunInSeparateProcess]
    public function testAnErroredTestIsAFailureOfTheRun(): void
    {
        foreach ($this->subscribers() as $subscriber) {
            if ($subscriber instanceof ErroredSubscriber) {
                $subscriber->notify(new Errored($this->info(), TestMethodBuilder::fromTestCase($this), ThrowableBuilder::from(new Exception('x'))));
            }
        }

        $this->assertTrue(FormSubmissions::hasFailures());
    }

    #[RunInSeparateProcess]
    public function testTheEndOfTheRunJoinsTheRecordsOfTheChildProcesses(): void
    {
        $subscribers = $this->subscribers();
        $records = (string) getenv('DERAFU_FORM_SUBMISSIONS_RECORDS');
        file_put_contents($records . '/1.json', '{"sent":["child"],"valid":[],"rules":[],"broken":[]}');
        FormSubmissions::failed();

        foreach ($subscribers as $subscriber) {
            if ($subscriber instanceof ExecutionFinishedSubscriber) {
                $subscriber->notify(new ExecutionFinished($this->info()));
            }
        }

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

    /**
     * @return list<Subscriber>
     */
    private function subscribers(): array
    {
        return FormSubmissionsExtension::subscribers($this->configuration('OneFormSent', []), $this->parameters());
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

    private function info(): Info
    {
        $snapshot = (new System(new SystemStopWatch(), new SystemMemoryMeter(), new SystemGarbageCollectorStatusProvider(), new SystemCpuTimeMeter()))->snapshot();
        $duration = Duration::fromSecondsAndNanoseconds(0, 0);
        $memory = MemoryUsage::fromBytes(0);
        $cpu = CpuTime::fromSecondsAndNanoseconds(0, 0);

        return new Info($snapshot, $duration, $memory, $duration, $memory, $cpu, $cpu, $cpu, $cpu, $cpu, $cpu);
    }
}
