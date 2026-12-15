<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Requests\WriteRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Change a folder (access level): PUT /access-levels/{accessLevelId}.
 *
 * GET the folder, change what you need and PUT it back whole. Only these fields are writable; the rest are ignored.
 *
 * Body (JSON):
 *  - name, description: its name and description
 *  - parent: the parent folder's resource URL (moves it)
 *  - isAlwaysAssignable: whether assets can always be put in it
 *  - hasPermissions: whether it has its own permissions (not for a top-level folder)
 *  - isSelectedOnLoad, isBrowsable, showPromotedItems, showRecentItems: how the front end shows it
 *
 * Asset Bank answers the folder as stored, mapped to an AccessLevel.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class UpdateAccessLevelRequest extends WriteRequest
{
    protected ?string $dto = AccessLevel::class;

    /**
     * @param  int|string  $accessLevelId  The folder's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $accessLevelId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/access-levels/'.Path::segment($this->accessLevelId);
    }
}
