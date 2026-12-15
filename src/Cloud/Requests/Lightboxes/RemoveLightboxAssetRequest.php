<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Take an asset out of a lightbox: DELETE /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}.
 *
 * Asset Bank answers 204 No Content.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class RemoveLightboxAssetRequest extends DeleteRequest
{
    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  int|string  $lightboxId  The lightbox's id.
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $userId, public readonly int|string $lightboxId, public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes/'.Path::segment($this->lightboxId).'/contents/'.Path::segment($this->assetId);
    }
}
