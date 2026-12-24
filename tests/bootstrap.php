<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

// The temporary directory of the run, in `var/tmp`, for the tests that need
// one. The process that runs the tests creates it, and the separate processes
// inherit it in the environment: their bootstrap does not create another one.
//
// The name of the directory starts with the id of the process, which removes
// it when it ends, with whatever is left inside. A process that ends with a
// fatal error does not remove it: a later run removes the directories whose
// process no longer exists (it needs the extension posix). The directories of
// the runs that are running at the same time are not touched.
if (getenv('DERAFU_FORM_TESTS_TEMPORARY') === false) {
    $base = dirname(__DIR__) . '/var/tmp';
    if (!is_dir($base) && !@mkdir($base, 0o777, true) && !is_dir($base)) {
        throw new RuntimeException(sprintf('The temporary directory "%s" can not be created.', $base));
    }

    $remove = static function (string $directory): void {
        if (!is_dir($directory)) {
            return;
        }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            assert($file instanceof SplFileInfo);
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
        @rmdir($directory);
    };

    if (function_exists('posix_kill')) {
        foreach (glob($base . '/*-*', GLOB_ONLYDIR) ?: [] as $directory) {
            $owner = (int) strstr(basename($directory), '-', true);
            // 3 is ESRCH: there is no process with that id.
            if ($owner > 0 && !posix_kill($owner, 0) && posix_get_last_error() === 3) {
                $remove($directory);
            }
        }
    }

    $pid = getmypid();
    $temporary = $base . '/' . $pid . '-' . bin2hex(random_bytes(8));
    if (!mkdir($temporary)) {
        throw new RuntimeException(sprintf('The temporary directory "%s" can not be created.', $temporary));
    }
    putenv('DERAFU_FORM_TESTS_TEMPORARY=' . $temporary);

    register_shutdown_function(static function () use ($temporary, $pid, $remove): void {
        if (getmypid() === $pid) {
            $remove($temporary);
        }
    });
}
