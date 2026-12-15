<?php

namespace FredBradley\AssetBank\Cloud\Auth;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use JsonException;

/**
 * Keeps tokens in the application's cache, encrypted with the application key and without expiry. A flushed cache
 * loses them, after which the user must sign in again.
 */
class CacheTokenStore implements TokenStore
{
    /**
     * @param  string|null  $store  The cache store to use; null for the default.
     */
    public function __construct(protected ?string $store = null) {}

    public function get(string $key): ?AccessToken
    {
        $cached = Cache::store($this->store)->get($this->cacheKey($key));

        if (! is_string($cached)) {
            return null;
        }

        try {
            $values = json_decode(Crypt::decryptString($cached), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        return is_array($values) ? AccessToken::fromArray($values) : null;
    }

    public function put(string $key, AccessToken $token): void
    {
        Cache::store($this->store)->forever($this->cacheKey($key), Crypt::encryptString(json_encode($token->toArray(), JSON_THROW_ON_ERROR)));
    }

    public function forget(string $key): void
    {
        Cache::store($this->store)->forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return 'assetbank.cloud.user-token.'.sha1($key);
    }
}
