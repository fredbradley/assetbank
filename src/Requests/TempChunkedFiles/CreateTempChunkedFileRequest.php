<?php

namespace FredBradley\AssetBank\Requests\TempChunkedFiles;

use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use Saloon\Enums\Method;

/**
 * Start a chunked upload: POST /temp-chunked-files.
 *
 * Creates an empty temp chunked file. Large files are uploaded in pieces: create a temp chunked file, PUT each
 * chunk to it in order from 0, then PUT the asset's content with the X-Copy-Temp-Chunked-File header naming it, and
 * delete it. AssetBank::assets()->upload() does all of this.
 *
 * Asset Bank answers 201 Created with the temp chunked file's URL in the Location header, mapped to a
 * CreatedResource.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.32 Temp Chunked Files Base Resource
 */
class CreateTempChunkedFileRequest extends AssetBankRequest
{
    protected Method $method = Method::POST;

    protected string $responseShape = self::LOCATION;

    protected ?string $dto = CreatedResource::class;

    public function resolveEndpoint(): string
    {
        return '/temp-chunked-files';
    }
}
