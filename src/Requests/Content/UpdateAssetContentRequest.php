<?php

namespace FredBradley\AssetBank\Requests\Content;

use FredBradley\AssetBank\Requests\StreamRequest;
use FredBradley\AssetBank\Support\Path;
use Psr\Http\Message\StreamInterface;

/**
 * Upload an asset's file: PUT /assets/{assetId}/content.
 *
 * The file's bytes go in the body, its name in Content-Disposition. Or, for a file uploaded in chunks, the body is
 * empty and the X-Copy-Temp-Chunked-File header gives the temp chunked file's URL, whose content is copied to the
 * asset. Delete the temp chunked file afterwards; Asset Bank keeps it on disk until it is deleted or a scheduled
 * job clears it.
 *
 * Query parameters:
 *  - userId: Upload as this user (an id), who needs edit permission (the cloud).
 *  - extractEmbeddedData: Whether to read the file's embedded metadata (EXIF, IPTC, XMP) into its attributes (the
 *  cloud).
 *
 * Asset Bank answers 200 OK with no body.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Content
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.9 Asset Content Resource
 */
class UpdateAssetContentRequest extends StreamRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     * @param  string|resource|StreamInterface|null  $content  The file's bytes, an open handle or a stream; null when copying a temp chunked file.
     * @param  string|null  $filename  The file's name, sent in Content-Disposition.
     * @param  string|null  $tempChunkedFileUrl  A temp chunked file's URL, whose content is copied to the asset (X-Copy-Temp-Chunked-File).
     * @param  bool|null  $uploadAsNewVersion  Whether the file is a new version of the asset, keeping the old one (Upload-As-New-Version; the cloud).
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $assetId, mixed $content = null, ?string $filename = null, public readonly ?string $tempChunkedFileUrl = null, public readonly ?bool $uploadAsNewVersion = null, array $query = [])
    {
        $this->setContent($content, $filename);
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/content';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        $headers = parent::defaultHeaders();

        if ($this->tempChunkedFileUrl !== null) {
            $headers['X-Copy-Temp-Chunked-File'] = $this->tempChunkedFileUrl;
        }

        if ($this->uploadAsNewVersion !== null) {
            $headers['Upload-As-New-Version'] = $this->uploadAsNewVersion ? 'true' : 'false';
        }

        return $headers;
    }
}
