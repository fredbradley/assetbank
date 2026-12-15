<?php

namespace FredBradley\AssetBank\Requests\Attributes;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every attribute: GET /attributes.
 *
 * Asset Bank answers a JSON list of the attributes' resource URLs.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.14 Attributes Base Resource
 */
class GetAttributesRequest extends UrlListRequest
{
    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    public function resolveEndpoint(): string
    {
        return '/attributes';
    }
}
