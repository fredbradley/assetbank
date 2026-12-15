<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Data\Lightbox;
use FredBradley\AssetBank\Requests\Lightboxes\GetUserLightboxesRequest;
use Illuminate\Support\Collection;

/**
 * Lightboxes: the collections of assets users gather, from AssetBank::lightboxes().
 *
 * Both APIs list a user's lightboxes and the assets in one; the cloud can also create and delete them and add and
 * remove assets.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.24–25
 */
abstract class LightboxResource extends BaseResource
{
    /**
     * A user's lightboxes, in the order they chose: GET /users/{userId}/lightboxes.
     *
     * @return Collection<int, Lightbox>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(int|string $userId): Collection
    {
        return $this->fetch(new GetUserLightboxesRequest($userId));
    }

    /**
     * The assets in a lightbox, whole.
     *
     * @return Collection<int, Asset>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    abstract public function contents(int|string $userId, int|string $lightboxId): Collection;
}
