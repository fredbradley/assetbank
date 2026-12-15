<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Delete a folder (access level): DELETE /access-levels/{accessLevelId}.
 *
 * Only an empty folder (no assets, no child folders) that is not one of Asset Bank's own can be deleted; otherwise
 * Asset Bank answers 400.
 *
 * Asset Bank answers 204 No Content.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class DeleteAccessLevelRequest extends DeleteRequest
{
    /**
     * @param  int|string  $accessLevelId  The folder's id.
     */
    public function __construct(public readonly int|string $accessLevelId) {}

    public function resolveEndpoint(): string
    {
        return '/access-levels/'.Path::segment($this->accessLevelId);
    }
}
