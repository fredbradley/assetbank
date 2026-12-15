<?php

namespace FredBradley\AssetBank\Cloud;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Cloud\Auth\AccessToken;
use FredBradley\AssetBank\Cloud\Auth\AuthMode;
use FredBradley\AssetBank\Cloud\Auth\OAuthClient;
use FredBradley\AssetBank\Cloud\Auth\TokenStore;
use FredBradley\AssetBank\Cloud\Requests\OAuth\GetTokenRequest;
use FredBradley\AssetBank\Cloud\Requests\OAuth\IntrospectTokenRequest;
use FredBradley\AssetBank\Cloud\Resources\HasResources;
use FredBradley\AssetBank\Enums\Variant;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use JsonException;
use LogicException;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Request;

/**
 * The connection to a hosted (cloud) Asset Bank, with a resource for every part of its REST API.
 *
 * Requests are authorised one of three ways (AuthMode, from assetbank.cloud.auth):
 *
 *  - client_credentials: the connector fetches an OAuth2 token for the application before its first request, caches
 *    it (encrypted) until a minute before it expires, and fetches a new one after a 401. Requests act as a system
 *    administrator.
 *  - authorization_code: requests act as a user who signed in through your application. oauth() does the sign-in;
 *    withToken($token) gives a connector that acts as them, refreshing the token when it is about to expire.
 *  - ip: no credentials; Asset Bank must allow-list the server's IP address, and requests act as its "application"
 *    user.
 *
 * A hosted Asset Bank answers at most 2 requests a second (shared by every integration), so the connector spaces its
 * requests out (assetbank.cloud.rate_limit) and retries a 429 with backoff (assetbank.retries).
 *
 * Building a connector never contacts Asset Bank.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr The cloud API's documentation.
 */
class CloudConnector extends AssetBankConnector
{
    use HasResources;

    /**
     * The user's token, for the authorization code grant: the one given to withToken(), or a refresh of it.
     */
    protected ?AccessToken $userToken = null;

    /**
     * The application's token, for the client credentials grant, once fetched.
     */
    protected ?AccessToken $applicationToken = null;

    /**
     * @param  string  $url  The Asset Bank's address with its context path, as in https://example.assetbank.app/assetbank-example.
     * @param  AuthMode  $mode  How requests are authorised.
     * @param  string|null  $clientId  The OAuth2 client ID (not needed for ip).
     * @param  string|null  $clientSecret  The OAuth2 client secret (not needed for ip).
     * @param  string|null  $redirectUri  Where Asset Bank sends a user back after signing in (authorization code grant).
     * @param  float  $rateLimit  The most requests a second to send; 0 for no limit.
     * @param  AccessToken|null  $token  A signed-in user's token (authorization code grant).
     * @param  TokenStore|null  $tokenStore  Where the user's token is kept, so a refreshed one is stored.
     * @param  string|null  $tokenKey  The user's key in the token store.
     *
     * @throws InvalidArgumentException When OAuth2 is used without a client ID and secret, or a store without a key.
     */
    public function __construct(
        string $url,
        protected AuthMode $mode = AuthMode::ClientCredentials,
        protected ?string $clientId = null,
        #[\SensitiveParameter] protected ?string $clientSecret = null,
        protected ?string $redirectUri = null,
        float $rateLimit = 2,
        #[\SensitiveParameter] ?AccessToken $token = null,
        protected ?TokenStore $tokenStore = null,
        protected ?string $tokenKey = null,
    ) {
        parent::__construct($url, $rateLimit);

        if ($mode !== AuthMode::Ip && ($clientId === null || $clientId === '' || $clientSecret === null || $clientSecret === '')) {
            throw new InvalidArgumentException('A cloud Asset Bank connector using OAuth2 ('.$mode->value.') needs a client ID and client secret.');
        }

        if ($tokenStore !== null && ($tokenKey === null || $tokenKey === '')) {
            throw new InvalidArgumentException('A token store needs the key the user\'s token is stored under.');
        }

        $this->userToken = $token;
    }

    public function variant(): Variant
    {
        return Variant::Cloud;
    }

    /**
     * How the connector's requests are authorised.
     */
    public function mode(): AuthMode
    {
        return $this->mode;
    }

    /**
     * The same Asset Bank acting as a user who signed in (authorization code grant): their token, as
     * oauth()->exchangeCode() gave it or as you stored it.
     *
     * With a store and key, the connector reads the token from the store first (another process may have refreshed
     * it) and writes each refreshed token back, so the user stays signed in across requests and processes.
     *
     * @param  AccessToken|string  $token  The user's token, or a bare access token (which cannot be refreshed).
     * @param  TokenStore|null  $store  Where the user's token is kept.
     * @param  string|null  $key  The user's key in the store, such as "user.42".
     *
     * @throws InvalidArgumentException When a store is given without a key.
     */
    public function withToken(#[\SensitiveParameter] AccessToken|string $token, ?TokenStore $store = null, ?string $key = null): self
    {
        $token = $token instanceof AccessToken ? $token : new AccessToken($token);

        $store?->put((string) $key, $token);

        return new self($this->url, AuthMode::AuthorizationCode, $this->clientId, $this->clientSecret, $this->redirectUri, $this->rateLimit, $token, $store, $key);
    }

    /**
     * The same Asset Bank acting as the user whose token is in the store under the key, as withToken() left it.
     *
     * @param  TokenStore  $store  Where the user's token is kept.
     * @param  string  $key  The user's key in the store.
     *
     * @throws LogicException When the store has no token under the key: the user must sign in.
     */
    public function forUser(TokenStore $store, string $key): self
    {
        $token = $store->get($key) ?? throw new LogicException('There is no Asset Bank token stored for "'.$key.'"; the user must sign in (AssetBank::cloud()->oauth()->authorizationUrl()).');

        return new self($this->url, AuthMode::AuthorizationCode, $this->clientId, $this->clientSecret, $this->redirectUri, $this->rateLimit, $token, $store, $key);
    }

    /**
     * Signing in with OAuth2: the authorization URL, swapping a code or a refresh token for a token, and token
     * introspection.
     */
    public function oauth(): OAuthClient
    {
        return new OAuthClient($this);
    }

    /**
     * The token the connector holds: the user's (authorization code grant), the application's once fetched (client
     * credentials grant), or null.
     */
    public function token(): ?AccessToken
    {
        return $this->mode === AuthMode::AuthorizationCode ? $this->userToken : $this->applicationToken;
    }

    /**
     * Forget the application's cached token (client credentials grant), so the next request fetches a new one; or
     * the user's stored token (authorization code grant).
     */
    public function forgetToken(): void
    {
        if ($this->mode === AuthMode::ClientCredentials) {
            Cache::forget($this->applicationTokenCacheKey());
            $this->applicationToken = null;
        }

        if ($this->mode === AuthMode::AuthorizationCode && $this->tokenStore !== null) {
            $this->tokenStore->forget((string) $this->tokenKey);
        }

        $this->authenticator = null;
    }

    /**
     * The OAuth2 client ID, which is not secret.
     */
    public function clientId(): ?string
    {
        return $this->clientId;
    }

    /**
     * The OAuth2 client secret, for the OAuth2 requests.
     *
     * @internal
     */
    public function clientSecret(): ?string
    {
        return $this->clientSecret;
    }

    /**
     * Where Asset Bank sends a user back after signing in, as configured.
     */
    public function redirectUri(): ?string
    {
        return $this->redirectUri;
    }

    public function identity(): string
    {
        $who = match ($this->mode) {
            AuthMode::Ip => 'ip',
            AuthMode::ClientCredentials => 'client:'.$this->clientId,
            AuthMode::AuthorizationCode => 'user:'.($this->tokenKey ?? $this->userToken->accessToken ?? ''),
        };

        return hash('sha256', $this->url.'|'.$who);
    }

    /**
     * What a dump shows: no secrets.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            ...parent::__debugInfo(),
            'mode' => $this->mode->value,
            'clientId' => $this->clientId,
            'clientSecret' => $this->clientSecret === null ? null : '[redacted]',
            'redirectUri' => $this->redirectUri,
            'token' => $this->token() === null ? null : '[redacted]',
        ];
    }

    protected function isTokenRequest(Request $request): bool
    {
        return $request instanceof GetTokenRequest || $request instanceof IntrospectTokenRequest;
    }

    protected function canReauthenticate(): bool
    {
        return match ($this->mode) {
            AuthMode::Ip => false,
            AuthMode::ClientCredentials => true,
            AuthMode::AuthorizationCode => $this->userToken?->isRefreshable() ?? false,
        };
    }

    /**
     * Holds a valid token before a request: the application's (from the cache, or fetched) for the client
     * credentials grant, or the user's (refreshed once it is a minute from expiring) for the authorization code
     * grant.
     *
     * @throws LogicException When the authorization code grant is used without a user's token.
     * @throws AssetBankApiException When Asset Bank refuses the credentials or the refresh token.
     */
    protected function ensureAuthenticated(Request $request): void
    {
        if ($this->mode === AuthMode::Ip || $this->isTokenRequest($request)) {
            return;
        }

        if ($this->mode === AuthMode::ClientCredentials) {
            if ($this->applicationToken === null || $this->applicationToken->isExpiring()) {
                $this->hold($this->applicationToken = $this->cachedApplicationToken() ?? $this->fetchApplicationToken());
            }

            return;
        }

        if ($this->userToken === null) {
            throw new LogicException('This connector acts as a signed-in user (authorization_code), but has no user\'s token: use AssetBank::cloud()->withToken($token) after the user signs in.');
        }

        if ($this->userToken->isExpiring() && $this->userToken->isRefreshable()) {
            $this->refreshUserToken();

            return;
        }

        $this->hold($this->userToken);
    }

    /**
     * After a 401: a new application token, or a refreshed user token.
     */
    protected function reauthenticate(): void
    {
        if ($this->mode === AuthMode::ClientCredentials) {
            Cache::forget($this->applicationTokenCacheKey());
            $this->hold($this->applicationToken = $this->fetchApplicationToken());

            return;
        }

        $this->refreshUserToken(force: true);
    }

    /**
     * Swap the user's refresh token for a new pair, store it, and hold it. Behind a lock, so two processes don't
     * both spend the same refresh token: one that waited takes the pair the other stored.
     *
     * @param  bool  $force  Refresh even when the stored token is not expiring (after a 401).
     *
     * @throws AssetBankApiException When Asset Bank refuses the refresh token; the stored token is forgotten.
     */
    protected function refreshUserToken(bool $force = false): void
    {
        $lock = Cache::lock('assetbank.cloud.refresh.'.sha1($this->url.'|'.($this->tokenKey ?? $this->userToken->refreshToken ?? '')), 15);

        try {
            $lock->block(15);

            $stored = $this->tokenStore?->get((string) $this->tokenKey);

            if ($stored !== null && $stored->refreshToken !== $this->userToken?->refreshToken && ($force ? $stored->accessToken !== $this->userToken?->accessToken : ! $stored->isExpiring())) {
                $this->hold($this->userToken = $stored);

                return;
            }

            try {
                $token = $this->oauth()->refresh($stored ?? $this->userToken ?? throw new LogicException('There is no user\'s token to refresh.'));
            } catch (AssetBankApiException $exception) {
                // A refused refresh token (expired, revoked, or already spent by another copy of the application) is
                // no use now: the user must sign in again.
                if ($exception->getResponse()->clientError()) {
                    $this->tokenStore?->forget((string) $this->tokenKey);
                }

                throw $exception;
            }

            $this->tokenStore?->put((string) $this->tokenKey, $token);
            $this->hold($this->userToken = $token);
        } finally {
            $lock->release();
        }
    }

    /**
     * The application's token from the cache, while it has more than a minute left.
     */
    protected function cachedApplicationToken(): ?AccessToken
    {
        $cached = Cache::get($this->applicationTokenCacheKey());

        if (! is_string($cached)) {
            return null;
        }

        try {
            $values = json_decode(Crypt::decryptString($cached), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        $token = is_array($values) ? AccessToken::fromArray($values) : null;

        return $token !== null && ! $token->isExpiring() ? $token : null;
    }

    /**
     * A new application token from Asset Bank, cached (encrypted) until a minute before it expires.
     *
     * @throws AssetBankApiException When Asset Bank refuses the client's credentials.
     */
    protected function fetchApplicationToken(): AccessToken
    {
        $token = $this->oauth()->clientCredentials();

        if ($token->expiresAt !== null) {
            Cache::put($this->applicationTokenCacheKey(), Crypt::encryptString(json_encode($token->toArray(), JSON_THROW_ON_ERROR)), $token->expiresAt->subMinute());
        }

        return $token;
    }

    /**
     * The application token's cache key: one per Asset Bank and client, hashed so neither appears in the cache.
     */
    protected function applicationTokenCacheKey(): string
    {
        return 'assetbank.cloud.token.'.sha1($this->url.'|'.$this->clientId);
    }

    /**
     * Send the token as Authorization: Bearer … with each request.
     */
    protected function hold(AccessToken $token): void
    {
        $this->authenticate(new TokenAuthenticator($token->accessToken));
    }
}
