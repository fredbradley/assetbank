<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\AssetTypes\GetAssetTypeRequest;
use FredBradley\AssetBank\Cloud\Requests\AssetTypes\GetAssetTypesRequest;
use FredBradley\AssetBank\Data\AssetType;
use FredBradley\AssetBank\Resources\BaseResource;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Asset types: the kinds of asset an Asset Bank holds (image, video, document…), each with its own attributes and
 * allowed file formats, from AssetBank::cloud()->assetTypes(). A new asset's assetTypeUrl is one of these URLs.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Types
 */
class AssetTypeResource extends BaseResource
{
    /**
     * Every asset type's resource URL: GET /asset-types.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetAssetTypesRequest);
    }

    /**
     * Every asset type's id, from GET /asset-types.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetAssetTypesRequest);
    }

    /**
     * Every asset type, fetched one at a time as the collection is iterated.
     *
     * @return LazyCollection<int, AssetType>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetAssetTypesRequest, AssetType::class);
    }

    /**
     * An asset type: GET /asset-types/{assetTypeId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such type.
     */
    public function get(int|string $assetTypeId): AssetType
    {
        return $this->fetch(new GetAssetTypeRequest($assetTypeId));
    }

    /**
     * As get(), but null when there is no such type.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $assetTypeId): ?AssetType
    {
        return $this->fetchOrNull(new GetAssetTypeRequest($assetTypeId));
    }
}
