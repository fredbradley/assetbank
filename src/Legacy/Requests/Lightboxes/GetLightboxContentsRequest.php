<?php

namespace FredBradley\AssetBank\Legacy\Requests\Lightboxes;

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Requests\ListRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * The assets in a lightbox: GET /users/{userId}/lightboxes/{lightboxId}.
 *
 * In the legacy API a lightbox's URL is its contents: each asset's attributes (id, label, value) and URL.
 *
 * Asset Bank answers a JSON list of assets, mapped to a Collection of Asset.
 *
 * The legacy API (v1.3.1) only.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.25 Lightbox Contents Resource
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
        return '/users/'.Path::segment($this->userId).'/lightboxes/'.Path::segment($this->lightboxId);
    }
}
