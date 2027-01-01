<?php

namespace Tests\Support;

use ErrorException;

/**
 * Turns every PHP warning that is not suppressed into an exception, as Laravel does.
 */
trait ThrowsOnWarnings
{
    private int $previousErrorReporting;

    private function throwOnWarnings(): void
    {
        // PHPUnit lowers the level while a test runs, which would hide the warnings
        $this->previousErrorReporting = error_reporting(E_ALL);

        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (error_reporting() & $level) {
                throw new ErrorException($message, 0, $level, $file, $line);
            }

            return true;
        });
    }

    private function stopThrowingOnWarnings(): void
    {
        restore_error_handler();
        error_reporting($this->previousErrorReporting);
    }
}
