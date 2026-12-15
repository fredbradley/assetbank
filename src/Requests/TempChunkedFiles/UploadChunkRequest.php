<?php

namespace FredBradley\AssetBank\Requests\TempChunkedFiles;

use FredBradley\AssetBank\Requests\StreamRequest;
use FredBradley\AssetBank\Support\Path;
use Psr\Http\Message\StreamInterface;

/**
 * Upload one chunk of a file: PUT /temp-chunked-files/{identifier}/{chunk}.
 *
 * Large files are uploaded in pieces: create a temp chunked file, PUT each chunk to it in order from 0, then PUT
 * the asset's content with the X-Copy-Temp-Chunked-File header naming it, and delete it.
 * AssetBank::assets()->upload() does all of this.
 *
 * Asset Bank answers 200 OK with no body.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.33 Temp Chunk Resource
 */
class UploadChunkRequest extends StreamRequest
{
    /**
     * @param  string  $identifier  The temp chunked file's identifier (a UUID).
     * @param  int  $chunk  The chunk's number: 0 for the first, then 1, 2…
     * @param  string|resource|StreamInterface  $content  The chunk's bytes, an open handle or a stream.
     */
    public function __construct(public readonly string $identifier, public readonly int $chunk, mixed $content)
    {
        $this->setContent($content);
    }

    public function resolveEndpoint(): string
    {
        return '/temp-chunked-files/'.Path::segment($this->identifier).'/'.Path::segment($this->chunk);
    }
}
