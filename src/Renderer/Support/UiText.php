<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Support;

use Derafu\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The texts of the controls that the package draws by itself (the names of
 * its buttons, its messages), in the domain `form+intl-icu`.
 *
 * With a translator they are in its language (or in the given locale); without
 * one they are in English, with their parameters in place.
 */
final class UiText
{
    /**
     * The domain of the texts of the package.
     */
    private const DOMAIN = 'form+intl-icu';

    /**
     * Translates a text of the package.
     *
     * @param TranslatorInterface|null $translator The translator, or `null`
     * for the text in English.
     * @param string|null $locale The locale, or `null` for the one of the
     * translator.
     * @param string $message The text, in ICU MessageFormat.
     * @param array<string, mixed> $parameters The values of its placeholders.
     * @return string
     */
    public static function trans(
        ?TranslatorInterface $translator,
        ?string $locale,
        string $message,
        array $parameters = []
    ): string {
        $translatable = new TranslatableMessage($message, $parameters, self::DOMAIN, $locale);

        if ($translator === null) {
            return (string) $translatable;
        }

        return $translatable->trans($translator, $locale);
    }
}
