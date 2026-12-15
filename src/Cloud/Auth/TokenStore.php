<?php

namespace FredBradley\AssetBank\Cloud\Auth;

/**
 * Where a user's token is kept between requests and processes, for the authorization code grant. Each refresh
 * replaces the refresh token, so a connector given a store writes the new pair back to it, and reads it from there
 * first in case another process has refreshed already.
 *
 * CacheTokenStore keeps tokens in Laravel's cache; implement this to keep them elsewhere, such as an encrypted
 * column on your users table.
 */
interface TokenStore
{
    /**
     * The token stored under the key, or null when there is none.
     *
     * @param  string  $key  Whose token: your own key for the user, such as "user.42".
     */
    public function get(string $key): ?AccessToken;

    /**
     * Store a token under the key, replacing any there.
     *
     * @param  string  $key  Whose token.
     * @param  AccessToken  $token  The token to store.
     */
    public function put(string $key, AccessToken $token): void;

    /**
     * Forget the token stored under the key.
     *
     * @param  string  $key  Whose token.
     */
    public function forget(string $key): void;
}
