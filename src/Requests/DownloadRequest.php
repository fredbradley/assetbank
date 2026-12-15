<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A GET for a file's content: an asset's file, a converted copy of it, a folder's image, a temp chunked file. Asset
 * Bank answers with the bytes, or (the cloud) with a 303 See Other to a signed URL on its file store, which is
 * followed. dto() gives the content as a PSR-7 stream; a resource's download() writes it to a file instead.
 *
 * When a redirect leaves Asset Bank's host, the HTTP client drops the Authorization header, so a token is never sent
 * to the file store.
 */
abstract class DownloadRequest extends AssetBankRequest
{
    protected Method $method = Method::GET;

    protected string $responseShape = self::BINARY;

    protected bool $transfer = true;

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Accept' => 'application/octet-stream'];
    }
}
