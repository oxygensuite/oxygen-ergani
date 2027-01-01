<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Tests\Token;

use DateTimeImmutable;
use GuzzleHttp\Handler\MockHandler;
use OxygenSuite\OxygenErgani\Exceptions\AuthenticationException;
use OxygenSuite\OxygenErgani\Http\ClientConfig;
use OxygenSuite\OxygenErgani\Responses\AuthenticationToken;
use OxygenSuite\OxygenErgani\Storage\FakeFileToken;
use OxygenSuite\OxygenErgani\Storage\FileToken;
use OxygenSuite\OxygenErgani\Storage\Token;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ThrowsOnWarnings;
use Tests\Support\UsesTemporaryDirectory;
use Tests\TestCase;

class FileTokenStorageTest extends TestCase
{
    use ThrowsOnWarnings;
    use UsesTemporaryDirectory;

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = $this->createTemporaryDirectory();
        // A login or refresh that a test does not expect fails here instead of reaching ERGANI
        ClientConfig::setDefault((new ClientConfig())->setHandler(new MockHandler()));
        $this->throwOnWarnings();
    }

    protected function tearDown(): void
    {
        $this->stopThrowingOnWarnings();
        ClientConfig::resetDefault();
        FileToken::resetDirectory();
        Token::setCurrentTokenManager(null);
        $this->removeDirectory($this->directory);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unusableContents(): array
    {
        return [
            'empty' => [''],
            'half-written' => ['{"token":{"accessToken":"test-acc'],
            'not JSON' => ['not-json'],
            'a JSON string' => ['"text"'],
            'an empty object' => ['{}'],
            'a token that is not an object' => ['{"token":"text"}'],
            'no access token' => ['{"token":{"accessToken":null,"accessTokenExpiresAt":4102444800}}'],
            'an access token of the wrong type' => ['{"token":{"accessToken":["text"]}}'],
        ];
    }

    #[DataProvider('unusableContents')]
    public function test_unusable_file_means_no_stored_token(string $contents): void
    {
        $fileToken = $this->fileToken();
        file_put_contents($fileToken->path(), $contents);

        $this->assertNull($fileToken->getAccessToken());
        $this->assertNull($fileToken->authToken());
        $this->assertStringEqualsFile($fileToken->path(), $contents);

        $fileToken->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        $this->assertSame('new-access-token', $fileToken->authenticate());
        $this->assertTrue($fileToken->loginCalled());
        $this->assertSame('new-access-token', $this->fileToken()->getAccessToken());
    }

    public function test_token_with_invalid_expiration_dates_is_expired(): void
    {
        $fileToken = $this->fileToken();
        file_put_contents($fileToken->path(), json_encode(['token' => [
            'accessToken' => 'test-access-token',
            'accessTokenExpiresAt' => 'text',
            'refreshToken' => ['text'],
        ]]));

        $this->assertSame('test-access-token', $fileToken->getAccessToken());
        $this->assertNull($fileToken->getRefreshToken());
        $this->assertTrue($fileToken->isAccessTokenExpired());
        $this->assertTrue($fileToken->isRefreshTokenExpired());
    }

    public function test_missing_file_means_no_stored_token(): void
    {
        $this->assertNull($this->fileToken()->getAccessToken());
    }

    public function test_directory_in_place_of_the_file_means_no_stored_token(): void
    {
        $fileToken = $this->fileToken();
        mkdir($fileToken->path());

        $this->assertNull($fileToken->getAccessToken());
    }

    public function test_save_replaces_the_file_and_leaves_no_temporary_file(): void
    {
        $fileToken = $this->fileToken();
        $fileToken->setAuthToken($this->token('first-access-token'));
        $fileToken->setAuthToken($this->token('second-access-token'));

        $this->assertSame([basename($fileToken->path())], $this->filesIn($this->directory));
        $this->assertSame(
            'second-access-token',
            json_decode(file_get_contents($fileToken->path()), true, flags: JSON_THROW_ON_ERROR)['token']['accessToken'],
        );
    }

    public function test_saved_file_and_directory_are_private(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Windows has no POSIX permissions.');
        }

        $fileToken = $this->fileToken($this->directory . '/new/tokens');
        $fileToken->setAuthToken($this->token('test-access-token'));

        $this->assertSame(0600, fileperms($fileToken->path()) & 0777);
        $this->assertSame(0700, fileperms($fileToken->getDirectory()) & 0777);
    }

    public function test_token_stays_in_memory_when_the_directory_cannot_be_created(): void
    {
        file_put_contents($this->directory . '/file', '');
        $fileToken = $this->fileToken($this->directory . '/file/tokens');

        $fileToken->setAuthToken($this->token('test-access-token'));

        $this->assertSame('test-access-token', $fileToken->getAccessToken());
        $this->assertSame('test-access-token', $fileToken->authenticate());
        $this->assertFalse($fileToken->loginCalled());
    }

    public function test_token_stays_in_memory_when_the_file_cannot_be_replaced(): void
    {
        $fileToken = $this->fileToken();
        // A directory with content cannot be replaced by rename() on any system
        mkdir($fileToken->path() . '/content', recursive: true);

        $fileToken->setAuthToken($this->token('test-access-token'));

        $this->assertSame('test-access-token', $fileToken->getAccessToken());
        $this->assertSame([basename($fileToken->path())], $this->filesIn($this->directory));
    }

    public function test_failed_authentication_deletes_the_stored_token(): void
    {
        $fileToken = $this->fileToken();
        $fileToken->setAuthToken($this->token('test-access-token'));

        $fileToken->failedAuthentication();

        $this->assertNull($fileToken->getAccessToken());
        $this->assertFileDoesNotExist($fileToken->path());
    }

    /**
     * Two processes have the same rejected token. The first one has already
     * logged in again when the second one drops its own.
     */
    public function test_failed_authentication_keeps_the_newer_token_of_another_process(): void
    {
        $fileToken = $this->fileToken();
        $fileToken->setAuthToken($this->token('rejected-access-token'));

        $this->fileToken()->setAuthToken($this->token('newer-access-token'));
        $fileToken->failedAuthentication();

        $this->assertSame('newer-access-token', $fileToken->authenticate());
        $this->assertFalse($fileToken->loginCalled());
    }

    public function test_dropped_token_is_not_read_again_when_its_file_cannot_be_deleted(): void
    {
        $fileToken = new class ('username', 'password', ['cache_dir' => $this->directory]) extends FakeFileToken {
            public function deleteFile(): void {}
        };
        $fileToken->setAuthToken($this->token('rejected-access-token'));
        $fileToken->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        $fileToken->failedAuthentication();

        $this->assertNull($fileToken->getAccessToken());
        $this->assertSame('new-access-token', $fileToken->authenticate());
    }

    /**
     * A failed login calls failedAuthentication() twice: in the client and in the token manager.
     */
    public function test_failed_login_keeps_the_newer_token_of_another_process(): void
    {
        $fileToken = $this->fileToken();
        $fileToken->setAuthToken($this->token('old-access-token', 'yesterday'));
        $fileToken->setLoginHandler($this->mockResponse(401));
        Token::setCurrentTokenManager($fileToken);

        $this->fileToken()->setAuthToken($this->token('newer-access-token'));

        try {
            $fileToken->authenticate();
            $this->fail('The failed login must reach the caller.');
        } catch (AuthenticationException) {
            $this->assertSame('newer-access-token', $this->fileToken()->getAccessToken());
        }
    }

    public function test_no_dropped_token_is_read_again_when_the_file_cannot_change(): void
    {
        $fileToken = new class ('username', 'password', ['cache_dir' => $this->directory]) extends FakeFileToken {
            public function saveToFile(): void {}
            public function deleteFile(): void {}
        };
        $this->fileToken()->setAuthToken($this->token('first-access-token'));
        $this->assertSame('first-access-token', $fileToken->getAccessToken());

        $fileToken->failedAuthentication();
        $fileToken->setAuthToken($this->token('second-access-token'));
        $fileToken->failedAuthentication();

        $this->assertNull($fileToken->getAccessToken());
    }

    public function test_forget_all_tokens_deletes_leftover_temporary_files(): void
    {
        FileToken::setDirectory($this->directory);
        $fileToken = $this->fileToken();
        $fileToken->setAuthToken($this->token('test-access-token'));
        file_put_contents($fileToken->path() . '.0123456789abcdef.tmp', 'leftover');
        file_put_contents($this->directory . '/other.tmp', 'not ours');

        FileToken::forgetAllTokens();

        $this->assertSame(['other.tmp'], $this->filesIn($this->directory));
    }

    private function fileToken(?string $directory = null): FakeFileToken
    {
        return FileToken::fake('username', 'password', ['cache_dir' => $directory ?? $this->directory]);
    }

    private function token(string $accessToken, string $expiresAt = 'tomorrow'): AuthenticationToken
    {
        $token = new AuthenticationToken();
        $token->accessToken = $accessToken;
        $token->accessTokenExpiresAt = new DateTimeImmutable($expiresAt);

        return $token;
    }
}
