<?php

namespace FredBradley\AssetBank\Requests\Assets;

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An asset, with its metadata: GET /assets/{assetId}.
 *
 * An asset's attributes and links: where its file, thumbnail, previews and conversions are. The legacy API sends
 * its attributes, url, contentUrl and displayUrl; the cloud adds whether it is submitted and approved, its kind of
 * file, its parents, its folders and its preview URLs.
 *
 * Asset Bank answers the asset as JSON, mapped to an Asset.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.12 Asset Instance Resource
 */
class GetAssetRequest extends ItemRequest
{
    protected ?string $dto = Asset::class;

    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId);
    }
}
