<?php

namespace FredBradley\AssetBank\Requests\TempChunkedFiles;

use FredBradley\AssetBank\Requests\DownloadRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A temp chunked file's content so far: GET /temp-chunked-files/{identifier}.
 *
 * The chunks PUT so far, joined; incomplete until every chunk has been sent.
 *
 * Asset Bank answers the bytes, as a stream.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.32 Temp Chunked File Resource
 */
class GetTempChunkedFileRequest extends DownloadRequest
{
    /**
     * @param  string  $identifier  The temp chunked file's identifier (a UUID).
     */
    public function __construct(public readonly string $identifier) {}

    public function resolveEndpoint(): string
    {
        return '/temp-chunked-files/'.Path::segment($this->identifier);
    }
}
