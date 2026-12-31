<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Translation;

use Derafu\Translation\Contract\TranslationResourceProviderInterface;

/**
 * Exposes this package's own translation files to a
 * `TranslationResourceRegistrar`.
 */
final class FormTranslationResourceProvider implements TranslationResourceProviderInterface
{
    /**
     * The domain of the texts that the package draws by itself: the names of
     * the buttons of its widgets and its messages.
     */
    public const string TEXTS_DOMAIN = 'form+intl-icu';

    /**
     * {@inheritDoc}
     */
    public function getDirectories(): iterable
    {
        return [__DIR__ . '/../../resources/translations'];
    }
}
