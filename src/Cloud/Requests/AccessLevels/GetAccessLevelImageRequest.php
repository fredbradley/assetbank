<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\DownloadRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A folder's image: GET /access-levels/{accessLevelId}/image.
 *
 * Asset Bank answers 303 See Other to where the image is, which is followed, or 204 No Content when the folder has
 * no image.
 *
 * Asset Bank answers the image's bytes as a stream, or null when there is none.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class GetAccessLevelImageRequest extends DownloadRequest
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
