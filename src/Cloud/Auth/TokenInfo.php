<?php

namespace FredBradley\AssetBank\Cloud\Auth;

use Carbon\CarbonImmutable;
use FredBradley\AssetBank\Data\Data;

/**
 * What Asset Bank's token introspection endpoint (/oauth/token_info) says about an access token: whether it is still
 * active, the client it was issued to, the user it acts as and when it expires. Asset Bank's field names are kept;
 * the methods read them whichever spelling it uses.
 */
readonly class TokenInfo extends Data
{
    /**
     * @param  bool|null  $active  Whether the token is still valid.
     * @param  string|null  $client_id  The OAuth2 client it was issued to.
     * @param  string|null  $username  The Asset Bank user it acts as.
     * @param  int|null  $exp  When it expires, in Unix seconds.
     * @param  string|null  $scope  The scope it was granted.
     * @param  array<string, mixed>  $extra  Anything else Asset Bank sent.
     */
    public function __construct(
        public ?bool $active = null,
        public ?string $client_id = null,
        public ?string $username = null,
        public ?int $exp = null,
        public ?string $scope = null,
        public array $extra = [],
    ) {}

    /**
     * Whether the token is still valid.
     */
    public function isActive(): bool
    {
        return $this->active === true;
    }

    /**
     * The user the token acts as (username, or user_name as some OAuth2 servers spell it).
     */
    public function user(): ?string
    {
        $value = $this->username ?? $this->extra['user_name'] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * When the token expires.
     */
    public function expiresAt(): ?CarbonImmutable
    {
        return $this->exp !== null ? CarbonImmutable::createFromTimestamp($this->exp) : null;
    }
}
