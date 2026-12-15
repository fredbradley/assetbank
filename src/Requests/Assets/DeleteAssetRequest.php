<?php

namespace FredBradley\AssetBank\Requests\Assets;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Delete an asset: DELETE /assets/{assetId}.
 *
 * Query parameters:
 *  - userId: Delete as this user (an id), who needs delete permission (the cloud).
 *
 * Asset Bank answers 204 No Content.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.13 Asset Instance Resource
 */
class DeleteAssetRequest extends DeleteRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $assetId, array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId);
    }
}
