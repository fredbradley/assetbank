<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Requests\CreateRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Add an asset to a lightbox: POST /users/{userId}/lightboxes/{lightboxId}/contents.
 *
 * Body (JSON):
 *  - url (required): the asset's resource URL
 *
 * Asset Bank answers 201 Created with the lightbox entry's URL in the Location header, mapped to a CreatedResource.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class AddLightboxAssetRequest extends CreateRequest
{
    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  int|string  $lightboxId  The lightbox's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $userId, public readonly int|string $lightboxId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes/'.Path::segment($this->lightboxId).'/contents';
    }
}
