<?php

namespace FredBradley\AssetBank\Requests\Root;

use FredBradley\AssetBank\Data\ApiRoot;
use FredBradley\AssetBank\Requests\ItemRequest;

/**
 * The API root: GET /.
 *
 * The root of Asset Bank's API: its name and, for each version of the API (api_version_1_1, _1_2, _1_3), a
 * dictionary of its resources' URLs. Asset Bank's documentation asks clients to look resource URLs up here rather
 * than hard-code them, so that an upgrade can point older clients at backwards-compatible copies; the connector
 * does so when assetbank.discovery.enabled is on.
 *
 * Some of the links are to internal resources that may be removed at any time.
 *
 * Asset Bank answers a dictionary of versions and URLs, mapped to an ApiRoot.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Root Resource
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.4 API Root Resource
 */
class GetRootRequest extends ItemRequest
{
    protected ?string $dto = ApiRoot::class;

    public function resolveEndpoint(): string
    {
        return '/';
    }
}
