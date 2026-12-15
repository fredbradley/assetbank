<?php

namespace FredBradley\AssetBank\Cloud\Requests\OAuth;

use FredBradley\AssetBank\Cloud\Auth\TokenInfo;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use Saloon\Contracts\Authenticator;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Auth\BasicAuthenticator;
use Saloon\Traits\Body\HasFormBody;

/**
 * Ask about an access token: POST {url}/oauth/token_info, form-encoded with the token, authenticated with HTTP Basic
 * auth as the OAuth2 client (client_id:client_secret). Asset Bank answers whether the token is active, the client
 * it was issued to, the user it acts as and its expiry as a Unix timestamp, mapped to a TokenInfo.
 *
 * @see https://support.assetbank.co.uk/hc/en-gb/articles/360015325197-Asset-Bank-API-OAuth2
 */
class IntrospectTokenRequest extends AssetBankRequest implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    protected string $responseShape = self::ONE;

    protected ?string $dto = TokenInfo::class;

    public ?bool $allowBaseUrlOverride = true;

    /**
     * @param  string  $url  The Asset Bank's address (with its context path).
     * @param  string  $clientId  The OAuth2 client ID.
     * @param  string  $clientSecret  The OAuth2 client secret.
     * @param  string  $token  The access token to ask about.
     */
    public function __construct(
        protected string $url,
        protected string $clientId,
        #[\SensitiveParameter] protected string $clientSecret,
        #[\SensitiveParameter] protected string $token,
    ) {}

    public function resolveEndpoint(): string
    {
        return rtrim($this->url, '/').'/oauth/token_info';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return ['token' => $this->token];
    }

    protected function defaultAuth(): ?Authenticator
    {
        return new BasicAuthenticator($this->clientId, $this->clientSecret);
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['url' => $this->url, 'clientId' => $this->clientId];
    }
}
