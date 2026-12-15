<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A folder (access level): GET /access-levels/{accessLevelId}.
 *
 * Asset Bank's API calls folders access levels; most Asset Banks show them as "Folders".
 *
 * Asset Bank answers the folder, with its children, mapped to an AccessLevel.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class GetAccessLevelRequest extends ItemRequest
{
    protected ?string $dto = AccessLevel::class;

    /**
     * @param  int|string  $accessLevelId  The folder's id.
     */
    public function __construct(public readonly int|string $accessLevelId) {}

    public function resolveEndpoint(): string
    {
        return '/access-levels/'.Path::segment($this->accessLevelId);
    }
}
