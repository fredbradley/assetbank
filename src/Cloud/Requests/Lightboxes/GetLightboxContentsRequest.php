<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Requests\ListRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * The assets in a lightbox: GET /users/{userId}/lightboxes/{lightboxId}/contents.
 *
 * Each asset in the lightbox, whole: its attributes and links.
 *
 * Asset Bank answers a JSON list of assets, mapped to a Collection of Asset.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class GetLightboxContentsRequest extends ListRequest
{
    protected ?string $dto = Asset::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  int|string  $lightboxId  The lightbox's id.
     */
    public function __construct(public readonly int|string $userId, public readonly int|string $lightboxId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes/'.Path::segment($this->lightboxId).'/contents';
    }
}
