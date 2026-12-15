<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\AddLightboxAssetRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\CreateLightboxRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\DeleteLightboxRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\GetLightboxAssetRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\GetLightboxContentsRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\GetLightboxRequest;
use FredBradley\AssetBank\Cloud\Requests\Lightboxes\RemoveLightboxAssetRequest;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Data\Lightbox;
use FredBradley\AssetBank\Data\LightboxItem;
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use FredBradley\AssetBank\Resources\LightboxResource as BaseLightboxResource;
use Illuminate\Support\Collection;

/**
 * Lightboxes on the cloud: listing, creating and deleting a user's lightboxes, and adding and removing their assets,
 * from AssetBank::cloud()->lightboxes().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class LightboxResource extends BaseLightboxResource
{
    /**
     * Create a lightbox: POST /users/{userId}/lightboxes. A user can't have two with the same name: Asset Bank
     * answers 409, thrown as ConflictException.
     *
     * @return CreatedResource The new lightbox's URL and id.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function create(int|string $userId, string $name, ?string $description = null): CreatedResource
    {
        return $this->fetch(new CreateLightboxRequest($userId, array_filter([
            'name' => $name,
            'description' => $description,
        ], fn (?string $item) => $item !== null)));
    }

    /**
     * A lightbox: GET /users/{userId}/lightboxes/{lightboxId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such lightbox.
     */
    public function get(int|string $userId, int|string $lightboxId): Lightbox
    {
        return $this->fetch(new GetLightboxRequest($userId, $lightboxId));
    }

    /**
     * As get(), but null when there is no such lightbox.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $userId, int|string $lightboxId): ?Lightbox
    {
        return $this->fetchOrNull(new GetLightboxRequest($userId, $lightboxId));
    }

    /**
     * Delete a lightbox (not its assets): DELETE /users/{userId}/lightboxes/{lightboxId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function delete(int|string $userId, int|string $lightboxId): bool
    {
        return $this->perform(new DeleteLightboxRequest($userId, $lightboxId));
    }

    /**
     * The assets in a lightbox, whole: GET /users/{userId}/lightboxes/{lightboxId}/contents.
     *
     * @return Collection<int, Asset>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function contents(int|string $userId, int|string $lightboxId): Collection
    {
        return $this->fetch(new GetLightboxContentsRequest($userId, $lightboxId));
    }

    /**
     * Add an asset to a lightbox: POST /users/{userId}/lightboxes/{lightboxId}/contents {url}.
     *
     * @param  int|string  $asset  The asset's id, or its resource URL.
     * @return CreatedResource The lightbox entry's URL.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function add(int|string $userId, int|string $lightboxId, int|string $asset): CreatedResource
    {
        $url = is_string($asset) && preg_match('#^https?://#i', $asset) ? $asset : $this->connector->resolveBaseUrl().(new GetAssetRequest($asset))->resolveEndpoint();

        return $this->fetch(new AddLightboxAssetRequest($userId, $lightboxId, ['url' => $url]));
    }

    /**
     * An asset's entry in a lightbox: GET /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when the asset isn't in it.
     */
    public function item(int|string $userId, int|string $lightboxId, int|string $assetId): LightboxItem
    {
        return $this->fetch(new GetLightboxAssetRequest($userId, $lightboxId, $assetId));
    }

    /**
     * Whether an asset is in a lightbox.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error other than 404.
     */
    public function has(int|string $userId, int|string $lightboxId, int|string $assetId): bool
    {
        return $this->fetchOrNull(new GetLightboxAssetRequest($userId, $lightboxId, $assetId)) !== null;
    }

    /**
     * Take an asset out of a lightbox: DELETE /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function remove(int|string $userId, int|string $lightboxId, int|string $assetId): bool
    {
        return $this->perform(new RemoveLightboxAssetRequest($userId, $lightboxId, $assetId));
    }
}
