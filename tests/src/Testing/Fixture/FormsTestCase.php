<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Testing\Fixture;

use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Loader\ChainFormLoader;
use Derafu\Form\Loader\JsonFormLoader;
use Derafu\Form\Loader\PhpFormLoader;
use Derafu\Form\Processor\FormDataProcessor;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Form\Testing\RecordingFormDataProcessor;
use Derafu\Form\Testing\RecordingFormLoader;
use PHPUnit\Framework\TestCase;

/**
 * The tests of the project of `tests/fixtures/testing/project`, which the
 * tests of FormSubmissionsExtension run with PHPUnit: they send the forms of
 * `tests/fixtures/testing/forms` with the real loaders and processor,
 * decorated as a project decorates them.
 */
abstract class FormsTestCase extends TestCase
{
    /**
     * Sends a form and says whether its data was valid.
     *
     * @param array<string, mixed> $data
     */
    protected function send(string $form, array $data): bool
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($registry);
        $dataProcessor = new Processor(new RuleResolver($registry), new RuleParser());
        $factory = new FormFactory();
        $paths = [dirname(__DIR__, 3) . '/fixtures/testing/forms'];
        $loader = new RecordingFormLoader(new ChainFormLoader([
            new PhpFormLoader($factory, $paths),
            new JsonFormLoader($factory, $paths),
        ]));
        $processor = new RecordingFormDataProcessor(
            new FormDataProcessor(new FormRulesResolver(), $dataProcessor),
            $dataProcessor,
        );

        return $processor->process($loader->load($form), $data)->isValid();
    }
}
