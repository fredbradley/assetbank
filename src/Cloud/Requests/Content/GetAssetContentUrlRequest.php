<?php

namespace FredBradley\AssetBank\Cloud\Requests\Content;

use FredBradley\AssetBank\Requests\AssetBankRequest;
use FredBradley\AssetBank\Support\Path;
use Saloon\Enums\Method;

/**
 * Where an asset's file can be downloaded: GET /assets/{assetId}/content/url.
 *
 * The signed URL that serves the asset's file, in the body of a 200 rather than a redirect: for handing to
 * something else (a browser, a job) that will fetch it, or a client that cannot follow redirects. The URL expires,
 * so it is never cached.
 *
 * Asset Bank answers the signed URL, as text.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Content
 */
class GetAssetContentUrlRequest extends AssetBankRequest
{
    protected Method $method = Method::GET;

    protected string $responseShape = self::TEXT;

    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/content/url';
    }
}
