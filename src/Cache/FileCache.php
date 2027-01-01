<?php

namespace OxygenSuite\OxygenErgani\Cache;

use DateInterval;
use DateTime;
use OxygenSuite\OxygenErgani\Support\AtomicFile;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;
use Throwable;

class FileCache implements CacheInterface
{
    /** Seconds after which a temporary file cannot belong to a write in progress. */
    private const TEMPORARY_FILE_MAX_AGE = 3600;

    private static ?string $customDirectory = null;

    private ?string $instanceDirectory = null;

    /**
     * @param array{cache_dir?: string} $options
     */
    public function __construct(array $options = [])
    {
        if (isset($options['cache_dir'])) {
            $this->instanceDirectory = rtrim($options['cache_dir'], '/\\');
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->path($key);
        $entry = $this->decode(AtomicFile::read($path) ?? '');

        if ($entry === null) {
            return $default;
        }

        if ($entry['expiry'] !== null && $entry['expiry'] < time()) {
            AtomicFile::delete($path);

            return $default;
        }

        return $entry['data'];
    }

    public function set(string $key, mixed $value, int|DateInterval|null $ttl = null): bool
    {
        $seconds = $this->ttlToSeconds($ttl);

        if ($seconds !== null && $seconds <= 0) {
            return $this->delete($key);
        }

        $entry = [
            'data' => $value,
            'expiry' => $seconds !== null ? time() + $seconds : null,
        ];

        return AtomicFile::write($this->path($key), serialize($entry));
    }

    public function delete(string $key): bool
    {
        return AtomicFile::delete($this->path($key));
    }

    public function clear(): bool
    {
        $directory = $this->getDirectory();

        if (! is_dir($directory)) {
            return true;
        }

        $files = glob($directory . '/*.cache');
        if ($files === false) {
            return true;
        }

        $cleared = true;

        foreach ($files as $file) {
            $cleared = AtomicFile::delete($file) && $cleared;
        }

        AtomicFile::deleteTemporaryFiles($directory, 'cache');

        return $cleared;
    }

    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }

    /**
     * @param iterable<string> $keys
     * @param mixed $default
     *
     * @return iterable<string, mixed>
     * @throws InvalidArgumentException
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];

        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $default);
        }

        return $result;
    }

    /**
     * @param iterable<string, mixed> $values
     * @param null|int|DateInterval $ttl
     *
     * @return bool
     * @throws InvalidArgumentException
     */
    public function setMultiple(iterable $values, int|DateInterval|null $ttl = null): bool
    {
        $saved = true;

        foreach ($values as $key => $value) {
            $saved = $this->set($key, $value, $ttl) && $saved;
        }

        return $saved;
    }

    /**
     * @param iterable<string> $keys
     *
     * @throws InvalidArgumentException
     */
    public function deleteMultiple(iterable $keys): bool
    {
        $deleted = true;

        foreach ($keys as $key) {
            $deleted = $this->delete($key) && $deleted;
        }

        return $deleted;
    }

    /**
     * Set a custom directory for storing cache files.
     *
     * For security, it's recommended to set this to a path outside
     * the web root.
     */
    public static function setDirectory(string $directory): void
    {
        self::$customDirectory = rtrim($directory, '/\\');
    }

    /**
     * Reset the directory to the default.
     *
     * Primarily used for testing.
     */
    public static function resetDirectory(): void
    {
        self::$customDirectory = null;
    }

    public static function dir(): string
    {
        return self::$customDirectory ?? dirname(__DIR__, 2) . '/.cache/data';
    }

    /**
     * Get the directory for this instance.
     *
     * Priority: instance option > static setDirectory() > default
     */
    public function getDirectory(): string
    {
        return $this->instanceDirectory ?? self::dir();
    }

    /**
     * Remove all expired cache entries from the directory.
     *
     * @return int Number of expired entries removed
     */
    public function clearExpired(): int
    {
        $directory = $this->getDirectory();

        if (! is_dir($directory)) {
            return 0;
        }

        $files = glob($directory . '/*.cache');
        if ($files === false) {
            return 0;
        }

        $removed = 0;
        $now = time();

        foreach ($files as $file) {
            $contents = AtomicFile::read($file);
            if ($contents === null) {
                continue;
            }

            $entry = $this->decode($contents);
            $isCorrupted = $entry === null;
            $isExpired = isset($entry['expiry']) && $entry['expiry'] < $now;

            if (($isCorrupted || $isExpired) && AtomicFile::delete($file)) {
                $removed++;
            }
        }

        AtomicFile::deleteTemporaryFiles($directory, 'cache', self::TEMPORARY_FILE_MAX_AGE);

        return $removed;
    }

    private function path(string $key): string
    {
        return $this->getDirectory() . '/' . hash('sha256', $key) . '.cache';
    }

    /**
     * @return array{data: mixed, expiry: int|null}|null Null if the contents are not a cache entry
     */
    private function decode(string $contents): ?array
    {
        try {
            $entry = @unserialize($contents);
        } catch (Throwable) {
            // An object in the entry does not match its class any more
            return null;
        }

        if (! is_array($entry) || ! array_key_exists('data', $entry) || ! array_key_exists('expiry', $entry)) {
            return null;
        }

        $expiry = $entry['expiry'];

        return $expiry === null || is_int($expiry) ? ['data' => $entry['data'], 'expiry' => $expiry] : null;
    }

    private function ttlToSeconds(int|DateInterval|null $ttl): ?int
    {
        if ($ttl === null) {
            return null;
        }

        if ($ttl instanceof DateInterval) {
            return (int) (new DateTime())->setTimestamp(0)->add($ttl)->getTimestamp();
        }

        return $ttl;
    }
}
