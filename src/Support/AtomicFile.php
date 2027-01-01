<?php

namespace OxygenSuite\OxygenErgani\Support;

/**
 * File operations that are safe while other processes use the same files.
 *
 * A failure is part of the result and never raises a PHP warning, because
 * frameworks like Laravel turn warnings into exceptions.
 *
 * @internal
 */
final class AtomicFile
{
    private const ATTEMPTS = 10;
    private const PAUSE_MICROSECONDS = 2000;

    /**
     * Replaces the file in one step, so that a reader sees either the old
     * contents or the new ones. Creates the directory if it does not exist.
     *
     * @return bool False if the file could not be written; the old one is kept
     */
    public static function write(string $path, string $contents): bool
    {
        $directory = dirname($path);

        // The last check is for a directory that another process has just created
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            return false;
        }

        $temporary = sprintf('%s.%s.tmp', $path, bin2hex(random_bytes(8)));

        // The permissions are set before there is anything to read
        @touch($temporary);
        @chmod($temporary, 0600);

        $replaced = @file_put_contents($temporary, $contents) === strlen($contents)
            && self::replace($temporary, $path);

        if (!$replaced) {
            self::delete($temporary);
        }

        return $replaced;
    }

    /**
     * @return string|null Null if the file does not exist or cannot be read
     */
    public static function read(string $path): ?string
    {
        $contents = @file_get_contents($path);

        return $contents === false ? null : $contents;
    }

    /**
     * @return bool False if the file is still there
     */
    public static function delete(string $path): bool
    {
        if (@unlink($path)) {
            return true;
        }

        clearstatcache(true, $path);

        return !is_file($path);
    }

    /**
     * Deletes the temporary files of writes that were interrupted, for example
     * because the process was killed.
     *
     * @param string $extension The extension of the files that were being written
     * @param int $minimumAge Only files that are at least this many seconds old
     */
    public static function deleteTemporaryFiles(string $directory, string $extension, int $minimumAge = 0): void
    {
        $files = glob(sprintf('%s/*.%s.*.tmp', $directory, $extension)) ?: [];

        foreach ($files as $file) {
            // False when another process has just renamed or deleted the file
            $modifiedAt = @filemtime($file);

            if ($modifiedAt !== false && $modifiedAt <= time() - $minimumAge) {
                self::delete($file);
            }
        }
    }

    /**
     * On Windows a file cannot be replaced while another process has it open.
     */
    private static function replace(string $from, string $to): bool
    {
        for ($attempt = 1; !@rename($from, $to); $attempt++) {
            if ($attempt === self::ATTEMPTS) {
                return false;
            }

            usleep(self::PAUSE_MICROSECONDS);
        }

        return true;
    }
}
