<?php

namespace FredBradley\AssetBank\Requests\SignUrl;

use FredBradley\AssetBank\Data\SignedUrl;
use FredBradley\AssetBank\Requests\CreateRequest;

/**
 * Sign an API URL: POST /sign-url.
 *
 * A copy of an API URL that a third party can use without any other authentication, for a time. An expiry of 0
 * seconds signs it for ever. The cloud needs a signing secret set in Admin > System > API.
 *
 * Body (JSON):
 *  - url (required): the API URL to sign
 *  - expirySeconds (required): how long it works, in seconds; 0 for ever
 *
 * Asset Bank answers 303 See Other with the signed URL in the Location header, mapped to a SignedUrl.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Sign URL
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.18 URL Signing Resource
 */
class SignUrlRequest extends CreateRequest
{
    protected ?string $dto = SignedUrl::class;

    protected ?string $rootKey = 'signingUrl';

    protected ?string $rootPath = '/sign-url';

    /**
     * @param  string  $url  The API URL to sign.
     * @param  int  $expirySeconds  How long the signed URL works, in seconds; 0 for ever.
     */
    public function __construct(public readonly string $url, public readonly int $expirySeconds = 0)
    {
        $this->setBody(['url' => $url, 'expirySeconds' => $expirySeconds]);
    }

    public function resolveEndpoint(): string
    {
        return '/sign-url';
    }
}
