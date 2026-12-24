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

use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Loader\FormLoaderInterface;

/**
 * The loader of the forms for the tests of a project: it decorates the real
 * one, loads as it does, and keeps in FormSubmissions the name with which each
 * form was loaded, so RecordingFormDataProcessor knows which form it processes.
 */
final class RecordingFormLoader implements FormLoaderInterface
{
    /**
     * @param FormLoaderInterface $inner The loader that it decorates.
     */
    public function __construct(
        private readonly FormLoaderInterface $inner,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function load(string $name, array $context = [], array $data = []): FormInterface
    {
        $form = $this->inner->load($name, $context, $data);
        FormSubmissions::named($form, $name);

        return $form;
    }
}
