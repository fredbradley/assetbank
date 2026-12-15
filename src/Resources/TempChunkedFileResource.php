<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Requests\TempChunkedFiles\CreateTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\DeleteTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\GetTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\UploadChunkRequest;
use Psr\Http\Message\StreamInterface;

/**
 * Temp chunked files: a large file uploaded in pieces before it is copied to an asset, from
 * AssetBank::tempChunkedFiles(). AssetBank::assets()->upload() uses these for you; this resource is for doing it by
 * hand. See docs/UPLOADS.md.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.32–33
 */
class TempChunkedFileResource extends BaseResource
{
    /**
     * Start a chunked upload: POST /temp-chunked-files. Its url is what X-Copy-Temp-Chunked-File takes, and its
     * identifier() what chunk() and delete() take.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function create(): CreatedResource
    {
        return $this->fetch(new CreateTempChunkedFileRequest);
    }

    /**
     * Upload one chunk: PUT /temp-chunked-files/{identifier}/{chunk}, numbering chunks from 0, in order.
     *
     * @param  string|resource|StreamInterface  $content  The chunk's bytes.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function chunk(string $identifier, int $chunk, mixed $content): bool
    {
        return $this->perform(new UploadChunkRequest($identifier, $chunk, $content));
    }

    /**
     * The content uploaded so far: GET /temp-chunked-files/{identifier}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function content(string $identifier): ?StreamInterface
    {
        return $this->stream(new GetTempChunkedFileRequest($identifier));
    }

    /**
     * Delete the file and its chunks: DELETE /temp-chunked-files/{identifier}. Do this once its content has been
     * copied to an asset; Asset Bank keeps it on disk until then.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function delete(string $identifier): bool
    {
        return $this->perform(new DeleteTempChunkedFileRequest($identifier));
    }
}
