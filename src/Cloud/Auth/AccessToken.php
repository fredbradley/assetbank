<?php

namespace FredBradley\AssetBank\Cloud\Auth;

use Carbon\CarbonImmutable;
use JsonSerializable;

/**
 * An OAuth2 token from Asset Bank: the access token (good for 60 minutes), the refresh token that replaces it (for
 * the authorization code grant) and when it expires.
 *
 * Keep the token of a user who signed in (encrypted: toArray() and fromArray() are for storing it, as in a
 * TokenStore or an encrypted column) and hand it to AssetBank::cloud()->withToken($token). A dump never shows the
 * tokens themselves.
 */
final readonly class AccessToken implements JsonSerializable
{
    /**
     * @param  string  $accessToken  The bearer token sent with each request.
     * @param  string|null  $refreshToken  The token that gets a new pair once this one expires (authorization code grant).
     * @param  CarbonImmutable|null  $expiresAt  When the access token expires; null when Asset Bank didn't say.
     * @param  string|null  $scope  The scope Asset Bank granted, if it said.
     */
    public function __construct(
        #[\SensitiveParameter] public string $accessToken,
        #[\SensitiveParameter] public ?string $refreshToken = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?string $scope = null,
    ) {}

    /**
     * A token from Asset Bank's answer at /oauth/token: access_token, refresh_token, expires_in (seconds) and scope.
     * Null when the answer has no access_token.
     *
     * @param  array<string, mixed>  $json  The decoded answer.
     */
    public static function fromResponse(#[\SensitiveParameter] array $json): ?self
    {
        $accessToken = $json['access_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            return null;
        }

        $refreshToken = $json['refresh_token'] ?? null;
        $expiresIn = $json['expires_in'] ?? null;
        $scope = $json['scope'] ?? null;

        return new self(
            $accessToken,
            is_string($refreshToken) && $refreshToken !== '' ? $refreshToken : null,
            is_numeric($expiresIn) ? CarbonImmutable::now()->addSeconds((int) $expiresIn) : null,
            is_string($scope) && $scope !== '' ? $scope : null,
        );
    }

    /**
     * A token as toArray() stored it. Null when the values are not a token.
     *
     * @param  array<string, mixed>  $values  access_token, refresh_token, expires_at (Unix seconds), scope.
     */
    public static function fromArray(#[\SensitiveParameter] array $values): ?self
    {
        $accessToken = $values['access_token'] ?? null;

        if (! is_string($accessToken) || $accessToken === '') {
            return null;
        }

        $refreshToken = $values['refresh_token'] ?? null;
        $expiresAt = $values['expires_at'] ?? null;
        $scope = $values['scope'] ?? null;

        return new self(
            $accessToken,
            is_string($refreshToken) && $refreshToken !== '' ? $refreshToken : null,
            is_numeric($expiresAt) ? CarbonImmutable::createFromTimestamp((int) $expiresAt) : null,
            is_string($scope) ? $scope : null,
        );
    }

    /**
     * Whether the access token expires within the given number of seconds (a minute by default), and so should be
     * replaced before it is used. A token with no expiry never is.
     *
     * @param  int  $seconds  How soon counts as expiring.
     */
    public function isExpiring(int $seconds = 60): bool
    {
        return $this->expiresAt !== null && $this->expiresAt->getTimestamp() - $seconds <= CarbonImmutable::now()->getTimestamp();
    }

    /**
     * Whether there is a refresh token to get a new pair with.
     */
    public function isRefreshable(): bool
    {
        return $this->refreshToken !== null;
    }

    /**
     * The token for storing (encrypt it): access_token, refresh_token, expires_at (Unix seconds) and scope.
     *
     * @return array{access_token: string, refresh_token: string|null, expires_at: int|null, scope: string|null}
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'refresh_token' => $this->refreshToken,
            'expires_at' => $this->expiresAt?->getTimestamp(),
            'scope' => $this->scope,
        ];
    }

    /**
     * @return array{access_token: string, refresh_token: string|null, expires_at: int|null, scope: string|null}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * What a dump shows: no tokens.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'accessToken' => '[redacted]',
            'refreshToken' => $this->refreshToken === null ? null : '[redacted]',
            'expiresAt' => $this->expiresAt?->toIso8601String(),
            'scope' => $this->scope,
        ];
    }
}
