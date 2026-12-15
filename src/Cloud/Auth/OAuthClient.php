<?php

namespace FredBradley\AssetBank\Cloud\Auth;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Cloud\Requests\OAuth\GetTokenRequest;
use FredBradley\AssetBank\Cloud\Requests\OAuth\IntrospectTokenRequest;
use FredBradley\AssetBank\Exceptions\FailedException;
use LogicException;

/**
 * Signing in to a hosted Asset Bank with OAuth2, from AssetBank::cloud()->oauth().
 *
 * The authorization code grant, for acting as one of your users:
 *
 *     // 1. Send the user to Asset Bank to sign in.
 *     return redirect(AssetBank::cloud()->oauth()->authorizationUrl($state));
 *
 *     // 2. In the route at your redirect URI, swap the code (good for 30 seconds) for their token, and keep it.
 *     $token = AssetBank::cloud()->oauth()->exchangeCode($request->query('code'));
 *
 *     // 3. Act as them. The connector refreshes the token when it is about to expire.
 *     AssetBank::cloud()->withToken($token, new CacheTokenStore, 'user.'.$user->id)->assets()->get(464);
 *
 * The client credentials grant needs none of this: a connector with assetbank.cloud.auth = client_credentials fetches
 * and caches its own token. clientCredentials() is here for a caller that wants the token itself.
 *
 * @see https://support.assetbank.co.uk/hc/en-gb/articles/360015325197-Asset-Bank-API-OAuth2
 */
class OAuthClient
{
    /**
     * @param  CloudConnector  $connector  The connector whose Asset Bank and credentials to use.
     */
    public function __construct(protected CloudConnector $connector) {}

    /**
     * Where to send a user to sign in: {url}/oauth/authorize?response_type=code&client_id=…&redirect_uri=…&state=….
     * Asset Bank asks them to log in, then sends them to the redirect URI with ?code=…&state=….
     *
     * @param  string|null  $state  A value returned unchanged with the code: a random value you check in the callback,
     *                              to prevent cross-site request forgery. Strongly recommended.
     * @param  string|null  $redirectUri  Where Asset Bank sends the user back (https, exactly as registered);
     *                                    assetbank.cloud.redirect_uri by default.
     *
     * @throws LogicException When there is no client ID or redirect URI.
     */
    public function authorizationUrl(?string $state = null, ?string $redirectUri = null): string
    {
        $query = array_filter([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri($redirectUri),
            'state' => $state,
        ], fn (?string $value) => $value !== null && $value !== '');

        return $this->connector->url().'/oauth/authorize?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Swap the code Asset Bank sent to the redirect URI for the user's token (valid for 60 minutes, with a refresh
     * token). The code is good for 30 seconds.
     *
     * @param  string  $code  The code from the redirect's query string.
     * @param  string|null  $redirectUri  The redirect URI the user was sent with; assetbank.cloud.redirect_uri by default.
     *
     * @throws AssetBankApiException When Asset Bank refuses the code (expired, used already, or another redirect URI).
     */
    public function exchangeCode(#[\SensitiveParameter] string $code, ?string $redirectUri = null): AccessToken
    {
        return $this->token(GetTokenRequest::authorizationCode($this->connector->url(), $this->clientId(), $this->clientSecret(), $this->redirectUri($redirectUri), $code));
    }

    /**
     * Swap a refresh token for a new token pair. The old refresh token stops working, so store the new one.
     *
     * @param  AccessToken|string  $token  The token pair, or its refresh token.
     *
     * @throws LogicException When the token has no refresh token.
     * @throws AssetBankApiException When Asset Bank refuses the refresh token.
     */
    public function refresh(#[\SensitiveParameter] AccessToken|string $token): AccessToken
    {
        $refreshToken = $token instanceof AccessToken ? $token->refreshToken : $token;

        if ($refreshToken === null || $refreshToken === '') {
            throw new LogicException('This token has no refresh token; the user must sign in again.');
        }

        return $this->token(GetTokenRequest::refreshToken($this->connector->url(), $this->clientId(), $this->clientSecret(), $refreshToken));
    }

    /**
     * A token for the application itself (client credentials grant), acting as a system administrator.
     *
     * @throws AssetBankApiException When Asset Bank refuses the client's credentials.
     */
    public function clientCredentials(): AccessToken
    {
        return $this->token(GetTokenRequest::clientCredentials($this->connector->url(), $this->clientId(), $this->clientSecret()));
    }

    /**
     * What Asset Bank says about an access token: whether it is active, its client, its user and its expiry
     * (POST /oauth/token_info, as the OAuth2 client).
     *
     * @param  AccessToken|string  $token  The token, or the access token string.
     *
     * @throws AssetBankApiException When Asset Bank refuses the client's credentials.
     */
    public function introspect(#[\SensitiveParameter] AccessToken|string $token): TokenInfo
    {
        $request = new IntrospectTokenRequest($this->connector->url(), $this->clientId(), $this->clientSecret(), $token instanceof AccessToken ? $token->accessToken : $token);

        /** @var TokenInfo */
        return $this->connector->send($request)->dtoOrFail();
    }

    /**
     * Send a token request and read the token from its answer.
     *
     * @throws AssetBankApiException When Asset Bank refuses it, or answers without an access_token.
     */
    protected function token(GetTokenRequest $request): AccessToken
    {
        $response = $this->connector->send($request);

        if (! $response->successful()) {
            throw AssetBankApiException::fromResponse($response);
        }

        $json = json_decode($response->body(), true);
        $token = is_array($json) ? AccessToken::fromResponse($json) : null;

        return $token ?? throw new FailedException($response, 'Asset Bank answered the '.$request->grantType().' token request without an access_token.');
    }

    protected function clientId(): string
    {
        return $this->connector->clientId() ?? throw new LogicException('Signing in with OAuth2 needs the client ID (ASSETBANK_CLIENT_ID).');
    }

    protected function clientSecret(): string
    {
        return $this->connector->clientSecret() ?? throw new LogicException('Signing in with OAuth2 needs the client secret (ASSETBANK_CLIENT_SECRET).');
    }

    protected function redirectUri(?string $redirectUri): string
    {
        $redirectUri ??= $this->connector->redirectUri();

        if ($redirectUri === null || $redirectUri === '') {
            throw new LogicException('The authorization code grant needs a redirect URI (ASSETBANK_REDIRECT_URI), exactly as registered with the OAuth2 credentials in Asset Bank.');
        }

        return $redirectUri;
    }
}
