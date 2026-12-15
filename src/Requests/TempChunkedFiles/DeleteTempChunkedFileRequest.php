<?php

namespace FredBradley\AssetBank\Requests\TempChunkedFiles;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Delete a temp chunked file: DELETE /temp-chunked-files/{identifier}.
 *
 * Deletes the file and all its chunks. Do so once its content has been copied to an asset, so the server doesn't
 * run out of disk space.
 *
 * Asset Bank answers 204 No Content.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.32 Temp Chunked File Resource
 */
class DeleteTempChunkedFileRequest extends DeleteRequest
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
