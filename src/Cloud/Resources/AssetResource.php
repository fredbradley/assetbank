<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\Content\GetAssetContentUrlRequest;
use FredBradley\AssetBank\Cloud\Requests\Conversion\GetAssetConversionRequest;
use FredBradley\AssetBank\Cloud\Requests\PendingUploadApprovals\ApproveAssetRequest;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Resources\AssetResource as BaseAssetResource;
use Psr\Http\Message\StreamInterface;

/**
 * Assets on the cloud: everything the shared AssetResource does, plus signed download URLs, conversions (resized,
 * cropped or reformatted copies made on the fly), submitting and approving, from AssetBank::cloud()->assets().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets, Asset Content, Asset Conversion
 */
class AssetResource extends BaseAssetResource
{
    /**
     * A signed URL that serves the asset's file, for a browser or another system to fetch: GET
     * /assets/{assetId}/content/url. It expires, so it is never cached.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function contentUrl(int|string $assetId): string
    {
        return trim((string) $this->fetch(new GetAssetContentUrlRequest($assetId)));
    }

    /**
     * A converted copy of an image, as a stream: GET /assets/{assetId}/conversion. Asset Bank can shrink and crop an
     * image but not enlarge it.
     *
     * Options, by Asset Bank's names:
     *  - width, height: the size in pixels
     *  - preserveAspectRatio, preserveColorSpace, cropToFit: true or false
     *  - offsetX, offsetY: where a crop starts
     *  - format: the file format, as in jpg or png
     *  - fillBackground, fillBackgroundColour: fill transparent areas, with a hex colour such as ffffff
     *
     * @param  array<string, mixed>  $options
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function conversion(int|string $assetId, array $options = []): ?StreamInterface
    {
        return $this->stream(new GetAssetConversionRequest($assetId, $options));
    }

    /**
     * As conversion(), written to a path or an open handle as it arrives.
     *
     * @param  string|resource  $to  A file path, or a handle open for writing.
     * @param  array<string, mixed>  $options  As conversion() takes them.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function downloadConversion(int|string $assetId, mixed $to, array $options = []): bool
    {
        return $this->downloadTo(new GetAssetConversionRequest($assetId, $options), $to);
    }

    /**
     * Submit an unsubmitted asset to live: GET it and PUT it back with submitted true. It cannot be unsubmitted.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function submit(int|string $assetId, ?int $userId = null): Asset
    {
        return $this->update($assetId, $this->get($assetId)->with(['submitted' => true]), $userId);
    }

    /**
     * Approve an upload waiting for approval: POST /assets/{assetId}/approve.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function approve(int|string $assetId): bool
    {
        return $this->perform(new ApproveAssetRequest($assetId));
    }
}
