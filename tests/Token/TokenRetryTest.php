<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Tests\Token;

use DateTimeImmutable;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as HttpResponse;
use GuzzleHttp\TransferStats;
use OxygenSuite\OxygenErgani\Exceptions\AuthenticationException;
use OxygenSuite\OxygenErgani\Exceptions\ErganiException;
use OxygenSuite\OxygenErgani\Exceptions\RefreshTokenExpiredException;
use OxygenSuite\OxygenErgani\Exceptions\TokenExpiredException;
use OxygenSuite\OxygenErgani\Http\Auth\AuthenticationRefresh;
use OxygenSuite\OxygenErgani\Http\ClientConfig;
use OxygenSuite\OxygenErgani\Http\Documents\WorkCard\WorkCard;
use OxygenSuite\OxygenErgani\Models\WorkCard\Card;
use OxygenSuite\OxygenErgani\Responses\AuthenticationToken;
use OxygenSuite\OxygenErgani\Responses\WorkCardResponse;
use OxygenSuite\OxygenErgani\Storage\FakeFileToken;
use OxygenSuite\OxygenErgani\Storage\FileToken;
use OxygenSuite\OxygenErgani\Storage\InMemoryToken;
use OxygenSuite\OxygenErgani\Storage\Token;
use OxygenSuite\OxygenErgani\Storage\TokenManager;
use Tests\Support\UsesTemporaryDirectory;
use Tests\TestCase;

/**
 * ERGANI accepts duplicate work cards, so a card is sent again only once, and
 * only after ERGANI refused its token as expired.
 */
class TokenRetryTest extends TestCase
{
    use UsesTemporaryDirectory;

    private string $directory;

    /** @var array<int, string> The Authorization header of each work card request */
    private array $sent = [];

    protected function setUp(): void
    {
        $this->directory = $this->createTemporaryDirectory();
        $this->sent = [];
        // A login or refresh that a test does not expect fails here instead of reaching ERGANI
        ClientConfig::setDefault((new ClientConfig())->setHandler(new MockHandler()));
    }

    protected function tearDown(): void
    {
        Token::setCurrentTokenManager(null);
        ClientConfig::resetDefault();
        $this->removeDirectory($this->directory);
    }

    public function test_rejected_token_is_replaced_with_a_login_and_the_card_is_sent_once_more(): void
    {
        $manager = $this->fileToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        $response = $this->sendCard([$this->tokenExpired(), $this->accepted()]);

        $this->assertSame('ΕΥΣ92', $response[0]->protocol);
        $this->assertSame(['Bearer old-access-token', 'Bearer new-access-token'], $this->sent);
        $this->assertFalse($manager->refreshCalled());
        $this->assertSame('new-access-token', $this->storedAccessToken());
    }

    public function test_card_rejected_again_with_the_new_token_is_not_sent_a_third_time(): void
    {
        $manager = $this->fileToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        try {
            $this->sendCard([$this->tokenExpired(), $this->tokenExpired(), $this->accepted()]);
            $this->fail('The second rejection must reach the caller.');
        } catch (TokenExpiredException $e) {
            $this->assertSame(401, $e->getCode());
        }

        $this->assertSame(['Bearer old-access-token', 'Bearer new-access-token'], $this->sent);
    }

    public function test_login_that_returns_the_rejected_token_does_not_send_the_card_again(): void
    {
        $manager = $this->fileToken($this->token('tomorrow', 'new-access-token'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        try {
            $this->sendCard([$this->tokenExpired(), $this->accepted()]);
            $this->fail('The rejection must reach the caller.');
        } catch (TokenExpiredException $e) {
            $this->assertSame(401, $e->getCode());
        }

        $this->assertCount(1, $this->sent);
    }

    public function test_explicit_access_token_is_not_replaced(): void
    {
        $manager = $this->fileToken($this->token('tomorrow', 'stored-access-token'));

        try {
            $this->sendCard([$this->tokenExpired(), $this->accepted()], 'explicit-access-token');
            $this->fail('The rejection must reach the caller.');
        } catch (TokenExpiredException $e) {
            $this->assertSame(401, $e->getCode());
        }

        $this->assertSame(['Bearer explicit-access-token'], $this->sent);
        $this->assertFalse($manager->loginCalled());
        $this->assertFalse($manager->refreshCalled());
        $this->assertSame('stored-access-token', $this->storedAccessToken());
    }

    public function test_refresh_rejected_as_expired_falls_back_to_a_login(): void
    {
        $manager = $this->fileToken($this->token('yesterday'));
        $manager->setRefreshHandler(new MockHandler([$this->tokenExpired()]));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        $this->sendCard([$this->accepted()]);

        $this->assertTrue($manager->refreshCalled());
        $this->assertTrue($manager->loginCalled());
        $this->assertSame(['Bearer new-access-token'], $this->sent);
    }

    public function test_refresh_rejected_as_expired_throws_refresh_token_expired(): void
    {
        $this->fileToken($this->token('tomorrow'));

        $refresh = new AuthenticationRefresh();
        $refresh->getConfig()->setHandler(new MockHandler([$this->tokenExpired()]));

        $this->expectException(RefreshTokenExpiredException::class);
        $refresh->handle('access-token', 'refresh-token');
    }

    public function test_failed_login_reaches_the_caller_and_the_card_is_not_sent_again(): void
    {
        $manager = $this->fileToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(401));

        try {
            $this->sendCard([$this->tokenExpired(), $this->accepted()]);
            $this->fail('The failed login must reach the caller.');
        } catch (AuthenticationException $e) {
            $this->assertSame(401, $e->getCode());
        }

        $this->assertSame(['Bearer old-access-token'], $this->sent);
    }

    public function test_login_rejected_as_expired_is_sent_once(): void
    {
        $login = new MockHandler([$this->tokenExpired(), $this->tokenExpired()]);
        $this->fileToken($this->token('tomorrow'))->setLoginHandler($login);

        try {
            $this->sendCard([$this->tokenExpired(), $this->accepted()]);
            $this->fail('The rejected login must reach the caller.');
        } catch (TokenExpiredException) {
            $this->assertCount(1, $login);
        }

        $this->assertCount(1, $this->sent);
    }

    public function test_server_error_is_not_retried(): void
    {
        $this->fileToken($this->token('tomorrow'));

        try {
            $this->sendCard([new HttpResponse(500), $this->accepted()]);
            $this->fail('The server error must reach the caller.');
        } catch (ErganiException $e) {
            $this->assertSame(500, $e->getCode());
        }

        $this->assertCount(1, $this->sent);
    }

    public function test_timeout_is_not_retried(): void
    {
        $this->fileToken($this->token('tomorrow'));
        $timeout = new ConnectException('Timed out', new Request('POST', 'uri'), null, ['errno' => 28]);

        try {
            $this->sendCard([$timeout, $this->accepted()]);
            $this->fail('The timeout must reach the caller.');
        } catch (ErganiException $e) {
            $this->assertSame($timeout, $e->getPrevious());
        }

        $this->assertCount(1, $this->sent);
    }

    public function test_timeout_of_the_retry_is_not_retried(): void
    {
        $manager = $this->fileToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));
        $timeout = new ConnectException('Timed out', new Request('POST', 'uri'), null, ['errno' => 28]);

        try {
            $this->sendCard([$this->tokenExpired(), $timeout, $this->accepted()]);
            $this->fail('The timeout must reach the caller.');
        } catch (ErganiException $e) {
            $this->assertSame($timeout, $e->getPrevious());
        }

        $this->assertCount(2, $this->sent);
    }

    public function test_client_uses_the_token_manager_again_after_a_retry(): void
    {
        $manager = $this->fileToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));

        $workCard = $this->workCard([$this->tokenExpired(), $this->accepted(), $this->accepted()]);
        $workCard->handle(Card::factory()->make());
        $manager->setAuthToken($this->token('tomorrow', 'later-access-token'));
        $workCard->handle(Card::factory()->make());

        $this->assertSame('Bearer later-access-token', $this->sent[2]);
    }

    public function test_retry_with_in_memory_token(): void
    {
        $manager = InMemoryToken::fake('username', 'password');
        $manager->setAuthToken($this->token('tomorrow'));
        $manager->setLoginHandler($this->mockResponse(200, 'new-authentication.json'));
        Token::setCurrentTokenManager($manager);

        $this->sendCard([$this->tokenExpired(), $this->accepted()]);

        $this->assertSame(['Bearer old-access-token', 'Bearer new-access-token'], $this->sent);
    }

    public function test_retry_with_custom_token_manager(): void
    {
        Token::setCurrentTokenManager($this->customManager(clearsToken: true));

        $this->sendCard([$this->tokenExpired(), $this->accepted()]);

        $this->assertSame(['Bearer token-1', 'Bearer token-2'], $this->sent);
    }

    public function test_custom_token_manager_that_keeps_the_rejected_token_does_not_loop(): void
    {
        Token::setCurrentTokenManager($this->customManager(clearsToken: false));

        try {
            $this->sendCard([$this->tokenExpired(), $this->accepted()]);
            $this->fail('The rejection must reach the caller.');
        } catch (TokenExpiredException $e) {
            $this->assertSame(401, $e->getCode());
        }

        $this->assertSame(['Bearer token-1'], $this->sent);
    }

    /**
     * @param array<int, HttpResponse|ConnectException> $answers
     *
     * @return array<int, WorkCardResponse>
     */
    private function sendCard(array $answers, ?string $accessToken = null): array
    {
        return $this->workCard($answers, $accessToken)->handle(Card::factory()->make());
    }

    /**
     * The requests are recorded with on_stats, so the tests also show that the
     * retry uses the same configuration as the first request.
     *
     * @param array<int, HttpResponse|ConnectException> $answers
     */
    private function workCard(array $answers, ?string $accessToken = null): WorkCard
    {
        $config = new ClientConfig([
            'on_stats' => function (TransferStats $stats): void {
                $this->sent[] = $stats->getRequest()->getHeaderLine('Authorization');
            },
        ]);

        return new WorkCard($accessToken, config: $config->setHandler(new MockHandler($answers)));
    }

    private function fileToken(AuthenticationToken $token): FakeFileToken
    {
        $manager = FileToken::fake('username', 'password', ['cache_dir' => $this->directory]);
        $manager->setAuthToken($token);
        Token::setCurrentTokenManager($manager);

        return $manager;
    }

    private function storedAccessToken(): ?string
    {
        return (new FileToken('username', 'password', ['cache_dir' => $this->directory]))->getAccessToken();
    }

    private function token(string $accessTokenExpiresAt, string $accessToken = 'old-access-token'): AuthenticationToken
    {
        $token = new AuthenticationToken();
        $token->accessToken = $accessToken;
        $token->accessTokenExpiresAt = new DateTimeImmutable($accessTokenExpiresAt);
        $token->refreshToken = 'old-refresh-token';
        $token->refreshTokenExpiresAt = new DateTimeImmutable('tomorrow');

        return $token;
    }

    private function tokenExpired(): HttpResponse
    {
        return new HttpResponse(401, ['api-token-expired' => 'true']);
    }

    private function accepted(): HttpResponse
    {
        return new HttpResponse(200, body: $this->readFile('work-card.json'));
    }

    /**
     * A manager that does not extend Token: each login gives token-1, token-2, ...
     */
    private function customManager(bool $clearsToken): TokenManager
    {
        return new class ($clearsToken) implements TokenManager {
            private ?string $accessToken = null;
            private int $logins = 0;

            public function __construct(private readonly bool $clearsToken) {}

            public function getAccessToken(): ?string
            {
                return $this->accessToken;
            }

            public function getRefreshToken(): ?string
            {
                return null;
            }

            public function isAccessTokenExpired(): bool
            {
                return false;
            }

            public function isRefreshTokenExpired(): bool
            {
                return true;
            }

            public function setAuthToken(AuthenticationToken $token): static
            {
                $this->accessToken = $token->accessToken;

                return $this;
            }

            public function authenticate(): ?string
            {
                return $this->accessToken ??= 'token-' . ++$this->logins;
            }

            public function failedAuthentication(): static
            {
                if ($this->clearsToken) {
                    $this->accessToken = null;
                }

                return $this;
            }

            public function authToken(): ?AuthenticationToken
            {
                return null;
            }
        };
    }
}
