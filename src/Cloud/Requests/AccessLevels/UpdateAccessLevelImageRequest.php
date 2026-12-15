<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\StreamRequest;
use FredBradley\AssetBank\Support\Path;
use Psr\Http\Message\StreamInterface;

/**
 * Set a folder's image: PUT /access-levels/{accessLevelId}/image.
 *
 * The image's bytes go in the body and its name in Content-Disposition.
 *
 * Asset Bank answers 200 OK with no body.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class UpdateAccessLevelImageRequest extends StreamRequest
{
    /**
     * @param  int|string  $accessLevelId  The folder's id.
     * @param  string|resource|StreamInterface  $content  The image's bytes, an open handle or a stream.
     * @param  string|null  $filename  The image's file name, sent in Content-Disposition.
     */
    public function __construct(public readonly int|string $accessLevelId, mixed $content, ?string $filename = null)
    {
        $this->setContent($content, $filename);
    }

    public function resolveEndpoint(): string
    {
        return '/access-levels/'.Path::segment($this->accessLevelId).'/image';
    }
}
