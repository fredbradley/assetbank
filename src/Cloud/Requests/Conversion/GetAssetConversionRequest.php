<?php

namespace FredBradley\AssetBank\Cloud\Requests\Conversion;

use FredBradley\AssetBank\Requests\DownloadRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A converted copy of an asset's file: GET /assets/{assetId}/conversion.
 *
 * An image converted on the fly, from Asset Bank itself: resized, cropped, offset or in another format. A
 * conversion can crop or shrink an image but not enlarge it: asking for 3000×3000 of a 2000×2000 image gives
 * 2000×2000.
 *
 * Query parameters:
 *  - width: The width in pixels.
 *  - height: The height in pixels.
 *  - preserveAspectRatio: Whether to keep the aspect ratio (true or false).
 *  - preserveColorSpace: Whether to keep the colour space.
 *  - cropToFit: Whether to crop to the width and height.
 *  - offsetX: Where the crop starts, from the left.
 *  - offsetY: Where the crop starts, from the top.
 *  - format: The file format, as in jpg or png.
 *  - fillBackground: Whether to fill transparent areas.
 *  - fillBackgroundColour: The fill colour, as hex without the #, as in ffffff.
 *
 * Asset Bank answers the converted file's bytes, as a stream.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Conversion
 */
class GetAssetConversionRequest extends DownloadRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $assetId, array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/conversion';
    }
}
