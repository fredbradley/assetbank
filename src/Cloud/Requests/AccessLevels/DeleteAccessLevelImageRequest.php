<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Remove a folder's image: DELETE /access-levels/{accessLevelId}/image.
 *
 * Asset Bank answers 204 No Content.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class DeleteAccessLevelImageRequest extends DeleteRequest
{
    /**
     * @param  int|string  $accessLevelId  The folder's id.
     */
    public function __construct(public readonly int|string $accessLevelId) {}

    public function resolveEndpoint(): string
    {
        return '/access-levels/'.Path::segment($this->accessLevelId).'/image';
    }
}
