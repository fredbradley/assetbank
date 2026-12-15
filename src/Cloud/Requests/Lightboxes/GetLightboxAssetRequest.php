<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Data\LightboxItem;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An asset's entry in a lightbox: GET /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}.
 *
 * Asset Bank answers links to the asset and the lightbox, mapped to a LightboxItem.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class GetLightboxAssetRequest extends ItemRequest
{
    protected ?string $dto = LightboxItem::class;

    protected bool $cacheable = false;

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
