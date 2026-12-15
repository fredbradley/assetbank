<?php

namespace FredBradley\AssetBank\Cloud\Requests\AssetTypes;

use FredBradley\AssetBank\Data\AssetType;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An asset type: GET /asset-types/{assetTypeId}.
 *
 * Its attributes, the kinds of file and formats it allows, and its relationships to other asset types.
 *
 * Asset Bank answers the asset type, mapped to an AssetType.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Types
 */
class GetAssetTypeRequest extends ItemRequest
{
    protected ?string $dto = AssetType::class;

    /**
     * @param  int|string  $assetTypeId  The asset type's id.
     */
    public function __construct(public readonly int|string $assetTypeId) {}

    public function resolveEndpoint(): string
    {
        return '/asset-types/'.Path::segment($this->assetTypeId);
    }
}
