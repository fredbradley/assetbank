<?php

namespace FredBradley\AssetBank\Requests\Assets;

use FredBradley\AssetBank\Requests\CreateRequest;
use JsonSerializable;

/**
 * Create an empty asset: POST /assets.
 *
 * Creates an asset with no file and no metadata: PUT its file to the asset content resource and its metadata to the
 * asset resource afterwards (or use AssetBank::assets()->upload(), which does all three). At least one folder
 * (access level) must be given; without one Asset Bank answers 400.
 *
 * Creating an asset is subject to the same permissions as the front end: a user who may not upload to the folder is
 * refused.
 *
 * Body (JSON):
 *  - accessLevels (required): the folders to put it in, as [{"id": 5}, {"id": 1}]
 *  - assetTypeUrl: the resource URL of its asset type; required when asset types are on (the cloud)
 *  - createAsUserId: create it as this user, rather than the token's user or the application user (the cloud)
 *  - submit: false to leave it unsubmitted in the user's upload area; by default it is submitted to live (the
 *  cloud)
 *
 * Asset Bank answers 201 Created with the new asset's URL in the Location header, mapped to a CreatedResource.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.6 Assets Base Resource
 */
class CreateAssetRequest extends CreateRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/assets';
    }
}
