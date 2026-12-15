<?php

namespace FredBradley\AssetBank\Upload;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use FredBradley\AssetBank\Requests\Assets\CreateAssetRequest;
use FredBradley\AssetBank\Requests\Assets\DeleteAssetRequest;
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use FredBradley\AssetBank\Requests\Assets\UpdateAssetRequest;
use FredBradley\AssetBank\Requests\Content\UpdateAssetContentRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\CreateTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\DeleteTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\UploadChunkRequest;
use GuzzleHttp\Psr7\Utils;
use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use SplFileInfo;
use Throwable;

/**
 * Uploads a file to Asset Bank, as AssetBank::assets()->upload() and replaceContent() do. Asset Bank takes a new asset
 * in up to four steps, which this does in order:
 *
 *  1. POST /assets with the folders (and, on the cloud, the asset type) to create an empty asset;
 *  2. PUT its file to /assets/{id}/content: in one request when the file is no larger than the chunk size, otherwise
 *     through a temp chunked file (POST /temp-chunked-files, PUT each chunk, PUT the content with
 *     X-Copy-Temp-Chunked-File naming it, DELETE the temp file);
 *  3. when attributes are given, GET the asset and PUT it back with them;
 *  4. GET the asset, to return it as stored.
 *
 * When the file can't be uploaded, the empty asset made in step 1 is deleted again, so a failed upload leaves nothing
 * behind. See docs/UPLOADS.md.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets, Asset Content, Temp Chunked Files
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.6–12, 32–33
 */
class Uploader
{
    protected int $chunkSize;

    /**
     * @param  AssetBankConnector  $connector  The connector to upload with.
     * @param  int|null  $chunkSize  Files larger than this many bytes go in chunks of this size (assetbank.uploads.chunk_size unless given).
     *
     * @throws InvalidArgumentException When the chunk size is less than 1.
     */
    public function __construct(protected AssetBankConnector $connector, ?int $chunkSize = null)
    {
        $this->chunkSize = $chunkSize ?? (int) config('assetbank.uploads.chunk_size', 5 * 1024 * 1024);

        if ($this->chunkSize < 1) {
            throw new InvalidArgumentException('An upload\'s chunk size must be at least one byte.');
        }
    }

    /**
     * The chunk size in bytes.
     */
    public function chunkSize(): int
    {
        return $this->chunkSize;
    }

    /**
     * Upload a file as a new asset, and return the asset as Asset Bank stored it.
     *
     * @param  string|resource|StreamInterface|SplFileInfo  $file  A file path, an open handle, a stream or an SplFileInfo. For bytes held in memory, pass Utils::streamFor($bytes) and a file name.
     * @param  list<int>|int  $folderIds  The folders (access levels) to put it in; at least one.
     * @param  string|null  $filename  The file's name, which Asset Bank keeps as the original filename (the path's or handle's own name unless given).
     * @param  array<int|string, mixed>  $attributes  Attribute values to set once it is uploaded, by attribute id, name or label: ['title' => 'Chapel at dusk'].
     * @param  array<string, mixed>  $fields  Other fields for POST /assets, by Asset Bank's names: assetTypeUrl (required on the cloud when asset types are on), createAsUserId, submit.
     * @param  array<string, mixed>  $query  Query parameters for the content upload and attribute update: userId, extractEmbeddedData (the cloud).
     *
     * @throws AssetBankApiException When Asset Bank refuses a step.
     * @throws InvalidArgumentException When the file can't be read or no folder is given.
     */
    public function upload(mixed $file, array|int $folderIds, ?string $filename = null, array $attributes = [], array $fields = [], array $query = []): Asset
    {
        $folderIds = (array) $folderIds;

        if ($folderIds === []) {
            throw new InvalidArgumentException('An asset needs at least one folder (access level) to go in.');
        }

        [$stream, $filename] = $this->open($file, $filename);

        $created = $this->send(new CreateAssetRequest([
            'accessLevels' => array_map(fn (int|string $id): array => ['id' => (int) $id], $folderIds),
            ...$fields,
        ]));

        $assetId = $created instanceof CreatedResource ? $created->id() : null;

        if ($assetId === null) {
            throw new InvalidArgumentException('Asset Bank created the asset but the Location it gave has no id.');
        }

        try {
            $this->putStream($assetId, $stream, $filename, null, $query);
        } catch (Throwable $exception) {
            $this->quietly(new DeleteAssetRequest($assetId, array_intersect_key($query, ['userId' => true])));

            throw $exception;
        }

        if ($attributes !== []) {
            /** @var Asset $asset */
            $asset = $this->send(new GetAssetRequest($assetId));

            $this->send(new UpdateAssetRequest($assetId, $asset->withAttributes($attributes), array_intersect_key($query, ['userId' => true])));
        }

        return $this->send(new GetAssetRequest($assetId));
    }

    /**
     * Replace an asset's file, or add a new version of it (the cloud), in chunks when it is larger than the chunk size.
     *
     * @param  string|resource|StreamInterface|SplFileInfo  $file  A file path, an open handle, a stream or an SplFileInfo.
     * @param  string|null  $filename  The file's name (the path's or handle's own name unless given).
     * @param  bool|null  $asNewVersion  Whether to keep the old file as a previous version (Upload-As-New-Version; the cloud).
     * @param  array<string, mixed>  $query  userId, extractEmbeddedData (the cloud).
     *
     * @throws AssetBankApiException When Asset Bank refuses a step.
     * @throws InvalidArgumentException When the file can't be read.
     */
    public function putContent(int|string $assetId, mixed $file, ?string $filename = null, ?bool $asNewVersion = null, array $query = []): bool
    {
        [$stream, $filename] = $this->open($file, $filename);

        $this->putStream($assetId, $stream, $filename, $asNewVersion, $query);

        return true;
    }

    /**
     * Send a stream as an asset's content: whole, or through a temp chunked file when it is larger than a chunk (or
     * its size is unknown).
     *
     * @param  array<string, mixed>  $query
     *
     * @throws AssetBankApiException When Asset Bank refuses a step.
     */
    protected function putStream(int|string $assetId, StreamInterface $stream, ?string $filename, ?bool $asNewVersion, array $query): void
    {
        $size = $stream->getSize();

        if ($size !== null && $size <= $this->chunkSize) {
            $this->send(new UpdateAssetContentRequest($assetId, $stream, $filename, null, $asNewVersion, $query));

            return;
        }

        /** @var CreatedResource $temp */
        $temp = $this->send(new CreateTempChunkedFileRequest);
        $identifier = $temp->identifier() ?? throw new InvalidArgumentException('Asset Bank created a temp chunked file but the Location it gave has no identifier.');

        try {
            $chunk = 0;

            while (! $stream->eof()) {
                $bytes = $stream->read($this->chunkSize);

                if ($bytes === '' && $chunk > 0) {
                    break;
                }

                $this->send(new UploadChunkRequest($identifier, $chunk++, $bytes));
            }

            $this->send(new UpdateAssetContentRequest($assetId, null, $filename, (string) $temp->url, $asNewVersion, $query));
        } finally {
            $this->quietly(new DeleteTempChunkedFileRequest($identifier));
        }
    }

    /**
     * The file as a stream, and its name.
     *
     * @return array{0: StreamInterface, 1: string|null}
     *
     * @throws InvalidArgumentException When the file can't be read.
     */
    protected function open(mixed $file, ?string $filename): array
    {
        if ($file instanceof SplFileInfo) {
            $file = $file->getPathname();
        }

        if (is_string($file)) {
            if (! is_file($file) || ! is_readable($file)) {
                throw new InvalidArgumentException('There is no readable file at '.$file.'. For bytes held in memory, pass Utils::streamFor($bytes).');
            }

            $stream = Utils::streamFor(Utils::tryFopen($file, 'rb'));

            return [$stream, $filename ?? basename($file)];
        }

        if (! is_resource($file) && ! $file instanceof StreamInterface) {
            throw new InvalidArgumentException('Upload a file path, an open handle, a PSR-7 stream or an SplFileInfo.');
        }

        $stream = Utils::streamFor($file);
        $uri = $stream->getMetadata('uri');

        if ($filename === null && is_string($uri) && $uri !== '' && ! str_starts_with($uri, 'php://')) {
            $filename = basename($uri);
        }

        return [$stream, $filename];
    }

    /**
     * Send a request and return its answer, throwing for an error.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function send(AssetBankRequest $request): mixed
    {
        $response = $this->connector->send($request);

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        return $response->dto();
    }

    /**
     * Send a clean-up request, ignoring any failure: the error that made it necessary is the one that matters.
     */
    protected function quietly(AssetBankRequest $request): void
    {
        try {
            $this->connector->send($request);
        } catch (Throwable) {
            // Nothing more can be done; Asset Bank clears temp chunked files on a schedule.
        }
    }
}
