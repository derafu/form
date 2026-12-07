<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\ExamplesForm;

use Derafu\Form\Contract\Csrf\CsrfTokenManagerInterface;

/**
 * A CSRF token manager that keeps the tokens in the session of PHP: the token
 * that a page of the server of the examples gives is the one that its form
 * sends back in the next request. The session must be started.
 */
final class SessionCsrfTokenManager implements CsrfTokenManagerInterface
{
    private const KEY = 'derafu_form_csrf_tokens';

    public function getToken(string $id): string
    {
        $tokens = $this->tokens();
        $tokens[$id] ??= bin2hex(random_bytes(16));
        $_SESSION[self::KEY] = $tokens;

        return $tokens[$id];
    }

    public function isValid(string $id, string $token): bool
    {
        $tokens = $this->tokens();

        return isset($tokens[$id]) && hash_equals($tokens[$id], $token);
    }

    /**
     * The tokens of the session, by id.
     *
     * @return array<string, string>
     */
    private function tokens(): array
    {
        $tokens = [];
        $stored = $_SESSION[self::KEY] ?? [];
        foreach (is_array($stored) ? $stored : [] as $id => $token) {
            if (is_string($token)) {
                $tokens[(string) $id] = $token;
            }
        }

        return $tokens;
    }
}
