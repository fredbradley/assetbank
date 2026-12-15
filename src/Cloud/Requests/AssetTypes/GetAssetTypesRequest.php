<?php

namespace FredBradley\AssetBank\Cloud\Requests\AssetTypes;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every asset type: GET /asset-types.
 *
 * Asset Bank answers a JSON list of the asset types' resource URLs.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Types
 */
class GetAssetTypesRequest extends UrlListRequest
{
    public function resolveEndpoint(): string
    {
        return '/asset-types';
    }
}
