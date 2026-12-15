<?php

namespace FredBradley\AssetBank\Requests\Content;

use FredBradley\AssetBank\Requests\DownloadRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An asset's file: GET /assets/{assetId}/content.
 *
 * The legacy API answers with the file itself, its name in the Content-Disposition header. The cloud answers 303
 * See Other with a signed URL on its file store (S3) or Asset Bank's file servlet, which is followed; the token is
 * not sent to the file store.
 *
 * Asset Bank answers the file's bytes, as a stream.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Content
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.9 Asset Content Resource
 */
class GetAssetContentRequest extends DownloadRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/content';
    }
}
