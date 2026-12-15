<?php

namespace FredBradley\AssetBank\Cloud\Requests\OAuth;

use FredBradley\AssetBank\Cloud\Auth\NoAuthenticator;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use Saloon\Contracts\Authenticator;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Traits\Body\HasFormBody;

/**
 * Get an OAuth2 token: POST {url}/oauth/token, form-encoded. One request serves every grant Asset Bank supports:
 *
 *  - grant_type=client_credentials, with client_id and client_secret: a token for the application, acting as a
 *    system administrator (GetTokenRequest::clientCredentials()).
 *  - grant_type=authorization_code, with client_id, client_secret, redirect_uri (exactly as registered) and the
 *    code Asset Bank sent to it, which is good for 30 seconds: a token for the user who signed in
 *    (GetTokenRequest::authorizationCode()).
 *  - grant_type=refresh_token, with client_id, client_secret and refresh_token: a new token pair, replacing the
 *    refresh token (GetTokenRequest::refreshToken()).
 *
 * Asset Bank answers with JSON: access_token, token_type, expires_in (3600), refresh_token (for the user grants)
 * and scope. The answer maps to nothing (RAW); OAuthClient turns it into an AccessToken.
 *
 * The deprecated password grant is not supported.
 *
 * @see https://support.assetbank.co.uk/hc/en-gb/articles/360015325197-Asset-Bank-API-OAuth2
 */
class GetTokenRequest extends AssetBankRequest implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    protected string $responseShape = self::RAW;

    public ?bool $allowBaseUrlOverride = true;

    /**
     * @param  string  $url  The Asset Bank's address (with its context path).
     * @param  array<string, string>  $parameters  The form: grant_type and what that grant needs.
     */
    public function __construct(protected string $url, #[\SensitiveParameter] protected array $parameters) {}

    /**
     * A token for the application itself (client credentials grant).
     *
     * @param  string  $url  The Asset Bank's address.
     * @param  string  $clientId  The OAuth2 client ID.
     * @param  string  $clientSecret  The OAuth2 client secret.
     */
    public static function clientCredentials(string $url, string $clientId, #[\SensitiveParameter] string $clientSecret): self
    {
        return new self($url, ['grant_type' => 'client_credentials', 'client_id' => $clientId, 'client_secret' => $clientSecret]);
    }

    /**
     * A user's token, for the code Asset Bank sent to the redirect URI (authorization code grant).
     *
     * @param  string  $url  The Asset Bank's address.
     * @param  string  $clientId  The OAuth2 client ID.
     * @param  string  $clientSecret  The OAuth2 client secret.
     * @param  string  $redirectUri  The redirect URI, exactly as registered and as sent to the authorize endpoint.
     * @param  string  $code  The code from the redirect's query string.
     */
    public static function authorizationCode(string $url, string $clientId, #[\SensitiveParameter] string $clientSecret, string $redirectUri, #[\SensitiveParameter] string $code): self
    {
        return new self($url, ['grant_type' => 'authorization_code', 'client_id' => $clientId, 'client_secret' => $clientSecret, 'redirect_uri' => $redirectUri, 'code' => $code]);
    }

    /**
     * A new token pair for a refresh token.
     *
     * @param  string  $url  The Asset Bank's address.
     * @param  string  $clientId  The OAuth2 client ID.
     * @param  string  $clientSecret  The OAuth2 client secret.
     * @param  string  $refreshToken  The refresh token from the last pair.
     */
    public static function refreshToken(string $url, string $clientId, #[\SensitiveParameter] string $clientSecret, #[\SensitiveParameter] string $refreshToken): self
    {
        return new self($url, ['grant_type' => 'refresh_token', 'client_id' => $clientId, 'client_secret' => $clientSecret, 'refresh_token' => $refreshToken]);
    }

    /**
     * The grant this request asks for.
     */
    public function grantType(): string
    {
        return $this->parameters['grant_type'] ?? '';
    }

    public function resolveEndpoint(): string
    {
        return rtrim($this->url, '/').'/oauth/token';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return $this->parameters;
    }

    protected function defaultAuth(): ?Authenticator
    {
        return new NoAuthenticator;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['url' => $this->url, 'grant_type' => $this->grantType()];
    }
}
