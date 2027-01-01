<?php

namespace OxygenSuite\OxygenErgani\Storage;

use DateTime;
use DateTimeImmutable;
use OxygenSuite\OxygenErgani\Enums\UserType;
use OxygenSuite\OxygenErgani\Http\Client;
use OxygenSuite\OxygenErgani\Responses\AuthenticationToken;
use OxygenSuite\OxygenErgani\Support\AtomicFile;

class FileToken extends Token
{
    private static ?string $customDirectory = null;

    private ?string $instanceDirectory = null;
    private string $filename;
    private ?AuthenticationToken $token = null;

    /** @var array<int, string> Access tokens that must not be used again */
    private array $droppedAccessTokens = [];

    /**
     * @param string $username
     * @param string $password
     * @param array{cache_dir?: string} $options
     * @param UserType $userType
     */
    public function __construct(string $username, string $password, array $options = [], UserType $userType = UserType::EXTERNAL)
    {
        parent::__construct($username, $password, $userType);

        if (isset($options['cache_dir'])) {
            $this->instanceDirectory = rtrim($options['cache_dir'], '/\\');
        }
    }

    public function getAccessToken(): ?string
    {
        if (empty($this->token)) {
            $this->readFromFile();
        }

        return $this->token?->accessToken;
    }

    public function getRefreshToken(): ?string
    {
        return $this->token?->refreshToken;
    }

    public function isAccessTokenExpired(): bool
    {
        return $this->token?->accessTokenExpiresAt < new DateTime();
    }

    public function isRefreshTokenExpired(): bool
    {
        return $this->token?->refreshTokenExpiresAt < new DateTime();
    }

    public function setAuthToken(AuthenticationToken $token): static
    {
        $this->token = $token;

        $this->saveToFile();

        return $this;
    }

    public function failedAuthentication(): static
    {
        if ($this->token?->accessToken !== null) {
            $this->droppedAccessTokens[] = $this->token->accessToken;
        }

        $this->token = null;

        // Another process may have already saved a new token, which is kept
        if ($this->droppedAccessTokens === [] || $this->isDropped($this->storedToken())) {
            $this->deleteFile();
        }

        return $this;
    }

    public function authToken(): ?AuthenticationToken
    {
        return $this->token;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function generateFilename(): string
    {
        $defaultEnv = Client::getDefaultEnvironment();
        $env = $defaultEnv !== null ? $defaultEnv->name : '';

        return hash('sha256', sprintf(
            '%s-%s-%s-%s',
            $this->username,
            $this->password,
            $this->userType->value,
            $env,
        ));
    }

    /**
     * Saves the token for the next requests. If it cannot be saved, the token
     * is still available in memory and the next process logs in again.
     */
    public function saveToFile(): void
    {
        $token = $this->token;

        $contents = json_encode([
            'token' => [
                'accessToken' => $token->accessToken ?? null,
                'accessTokenExpiresAt' => $token->accessTokenExpiresAt?->getTimestamp() ?? null,
                'refreshToken' => $token->refreshToken ?? null,
                'refreshTokenExpiresAt' => $token->refreshTokenExpiresAt?->getTimestamp() ?? null,
            ],
        ]);

        if ($contents !== false) {
            AtomicFile::write($this->path(), $contents);
        }
    }

    public function readFromFile(): void
    {
        $token = $this->storedToken();

        // A dropped token is still in the file if the file could not be deleted
        if ($token !== null && !$this->isDropped($token)) {
            $this->token = $token;
        }
    }

    private function isDropped(?AuthenticationToken $token): bool
    {
        return in_array($token?->accessToken, $this->droppedAccessTokens, true);
    }

    /**
     * The token in the file. A file that is missing, unreadable or invalid
     * means that there is none; the next successful login replaces it.
     */
    private function storedToken(): ?AuthenticationToken
    {
        $data = json_decode(AtomicFile::read($this->path()) ?? '', true);
        $stored = $data['token'] ?? null;
        $accessToken = $stored['accessToken'] ?? null;

        if (!is_string($accessToken) || $accessToken === '') {
            return null;
        }

        $refreshToken = $stored['refreshToken'] ?? null;

        $token = new AuthenticationToken();
        $token->accessToken = $accessToken;
        $token->accessTokenExpiresAt = $this->dateFromTimestamp($stored['accessTokenExpiresAt'] ?? null);
        $token->refreshToken = is_string($refreshToken) ? $refreshToken : null;
        $token->refreshTokenExpiresAt = $this->dateFromTimestamp($stored['refreshTokenExpiresAt'] ?? null);

        return $token;
    }

    /**
     * An invalid timestamp becomes a date in the past: the token has expired.
     */
    private function dateFromTimestamp(mixed $timestamp): DateTimeImmutable
    {
        return (new DateTimeImmutable())->setTimestamp(is_int($timestamp) ? $timestamp : 0);
    }

    public function deleteFile(): void
    {
        AtomicFile::delete($this->path());
    }

    public function fileExists(): bool
    {
        $path = $this->path();

        return file_exists($path) && is_file($path);
    }

    /**
     * Set a custom directory for storing token files.
     *
     * For security, it's recommended to set this to a path outside
     * the web root (e.g., /var/app/storage/tokens).
     */
    public static function setDirectory(string $directory): void
    {
        self::$customDirectory = rtrim($directory, '/\\');
    }

    /**
     * Reset the directory to the default (.cache in package root).
     *
     * Primarily used for testing.
     */
    public static function resetDirectory(): void
    {
        self::$customDirectory = null;
    }

    public static function dir(): string
    {
        return self::$customDirectory ?? dirname(__DIR__, 2) . '/.cache';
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

    public function path(): string
    {
        if (empty($this->filename)) {
            $this->filename = $this->generateFilename();
        }

        return $this->getDirectory() . '/' . $this->filename . '.json';
    }

    /**
     * Clears all cached tokens from the current directory.
     *
     * Safety: When using the default directory, only deletes if it ends with
     * '.cache'. When using a custom directory (via setDirectory), the safety
     * check is bypassed as the user has explicitly configured the path.
     */
    public static function forgetAllTokens(): void
    {
        $dir = self::dir();

        // Safety check: for default directory, ensure it ends with '.cache'
        // to prevent accidental deletion of project files during testing.
        // Custom directories bypass this check as they're explicitly configured.
        if (self::$customDirectory === null && !str_ends_with($dir, '.cache')) {
            return;
        }

        $files = glob($dir . '/*.json');
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            AtomicFile::delete($file);
        }

        AtomicFile::deleteTemporaryFiles($dir, 'json');
    }

    /**
     * @param string $username
     * @param string $password
     * @param array{cache_dir?: string} $options
     * @param UserType $userType
     */
    public static function fake(string $username, string $password, array $options = [], UserType $userType = UserType::EXTERNAL): FakeFileToken
    {
        return new FakeFileToken($username, $password, $options, $userType);
    }
}
