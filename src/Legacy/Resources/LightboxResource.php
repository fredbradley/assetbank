<?php

namespace FredBradley\AssetBank\Legacy\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Legacy\Requests\Lightboxes\GetLightboxContentsRequest;
use FredBradley\AssetBank\Resources\LightboxResource as BaseLightboxResource;
use Illuminate\Support\Collection;

/**
 * Lightboxes on the legacy API: a user's lightboxes and the assets in one, from AssetBank::legacy()->lightboxes().
 * The legacy API can't create or change them.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.24–25
 */
class LightboxResource extends BaseLightboxResource
{
    /**
     * The assets in a lightbox: GET /users/{userId}/lightboxes/{lightboxId} (in the legacy API a lightbox's URL is its
     * contents).
     *
     * @return Collection<int, Asset>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function contents(int|string $userId, int|string $lightboxId): Collection
    {
        return $this->fetch(new GetLightboxContentsRequest($userId, $lightboxId));
    }
}
