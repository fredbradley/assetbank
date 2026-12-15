<?php

namespace FredBradley\AssetBank\Requests\Assets;

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Requests\WriteRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Change an asset's metadata: PUT /assets/{assetId}.
 *
 * GET the asset, change what you need and PUT it back whole ($asset->withAttribute('title', 'An elm tree')). Read-
 * only attributes (original filename, size, last modified, added by) are ignored. Text, date, time and date/time
 * attributes are writable, as are folders (and, in the legacy API, categories).
 *
 * On the cloud, submitted can be set from false to true to submit the asset to live (not back again), and parents
 * set to a list of asset URLs (an empty list removes it from its parents; leaving parents out leaves them as they
 * are). Changing thumbnailUrl, previewUrl or unwatermarkedLargeImageUrl has no effect.
 *
 * Body (JSON):
 *  - attributes: the asset's attributes, each with id, name and value
 *  - submitted: true to submit an unsubmitted asset to live (the cloud)
 *  - parents: the resource URLs of its parent assets (the cloud)
 *
 * Query parameters:
 *  - userId: Update as this user (an id), who needs edit permission; with only edit-with-approval permission the
 *  change waits for approval (the cloud).
 *
 * Asset Bank answers the asset as stored, mapped to an Asset.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.12 Asset Instance Resource
 */
class UpdateAssetRequest extends WriteRequest
{
    protected ?string $dto = Asset::class;

    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $assetId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId);
    }
}
