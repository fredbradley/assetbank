<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Query\AssetSearch;
use FredBradley\AssetBank\Requests\Assets\CreateAssetRequest;
use FredBradley\AssetBank\Requests\Assets\DeleteAssetRequest;
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use FredBradley\AssetBank\Requests\Assets\UpdateAssetRequest;
use FredBradley\AssetBank\Requests\Content\GetAssetContentRequest;
use FredBradley\AssetBank\Upload\Uploader;
use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use SplFileInfo;

/**
 * Assets: the files in Asset Bank and their metadata. Fetch, search, upload, change, download and delete them, from
 * AssetBank::assets().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Assets, Asset Content, Asset Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.6–13, 27
 */
class AssetResource extends BaseResource
{
    /**
     * An asset, with its attributes and links: GET /assets/{assetId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such asset.
     */
    public function get(int|string $assetId): Asset
    {
        return $this->fetch(new GetAssetRequest($assetId));
    }

    /**
     * As get(), but null when there is no such asset.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $assetId): ?Asset
    {
        return $this->fetchOrNull(new GetAssetRequest($assetId));
    }

    /**
     * An asset search (GET /asset-search), to narrow and then get() a page or lazy() every result:
     * ->search()->keywords('chapel')->inFolders(3)->get(). Parameters can also be given here, by Asset Bank's names.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function search(array $parameters = []): AssetSearch
    {
        $search = new AssetSearch($this->connector);

        foreach ($parameters as $name => $value) {
            $search->where($name, $value);
        }

        return $search;
    }

    /**
     * Upload a file as a new asset: create it, upload its file (in chunks when it is large), set its attributes,
     * and return it as stored. A failed upload deletes the empty asset again. See Uploader and docs/UPLOADS.md.
     *
     *     $asset = AssetBank::assets()->upload(storage_path('chapel.jpg'), folderIds: [3], attributes: ['title' => 'Chapel']);
     *
     * @param  string|resource|StreamInterface|SplFileInfo  $file  A file path, an open handle, a stream or an SplFileInfo.
     * @param  list<int>|int  $folderIds  The folders (access levels) to put it in; at least one.
     * @param  string|null  $filename  The file's name (the path's own name unless given).
     * @param  array<int|string, mixed>  $attributes  Attribute values by attribute id, name or label.
     * @param  array<string, mixed>  $fields  Other fields for POST /assets: assetTypeUrl, createAsUserId, submit (the cloud).
     * @param  array<string, mixed>  $query  userId, extractEmbeddedData (the cloud).
     *
     * @throws AssetBankApiException When Asset Bank refuses a step.
     * @throws InvalidArgumentException When the file can't be read or no folder is given.
     */
    public function upload(mixed $file, array|int $folderIds, ?string $filename = null, array $attributes = [], array $fields = [], array $query = []): Asset
    {
        return $this->uploader()->upload($file, $folderIds, $filename, $attributes, $fields, $query);
    }

    /**
     * The uploader upload() and replaceContent() use, for a different chunk size.
     */
    public function uploader(?int $chunkSize = null): Uploader
    {
        return new Uploader($this->connector, $chunkSize);
    }

    /**
     * Create an empty asset: POST /assets. Its file and metadata are PUT afterwards (upload() does all three).
     *
     * @param  list<int>|int  $folderIds  The folders (access levels) to put it in; at least one.
     * @param  array<string, mixed>  $fields  Other fields, by Asset Bank's names: assetTypeUrl, createAsUserId, submit (the cloud).
     * @return CreatedResource The new asset's URL and id.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function create(array|int $folderIds, array $fields = []): CreatedResource
    {
        return $this->fetch(new CreateAssetRequest([
            'accessLevels' => array_map(fn (int|string $id): array => ['id' => (int) $id], (array) $folderIds),
            ...$fields,
        ]));
    }

    /**
     * Change an asset's metadata: PUT /assets/{assetId}. Send it back whole, as get() gave it, with your changes;
     * read-only attributes are ignored.
     *
     * @param  Asset|array<string, mixed>  $asset
     * @param  int|null  $userId  Change it as this user (the cloud); with edit-with-approval permission only, the change waits for approval.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function update(int|string $assetId, Asset|array $asset, ?int $userId = null): Asset
    {
        return $this->fetch(new UpdateAssetRequest($assetId, $asset, ['userId' => $userId]));
    }

    /**
     * Change some of an asset's attributes: GET it, set the values and PUT it back.
     *
     * @param  array<int|string, mixed>  $values  Value by attribute id, name or label: ['title' => 'Chapel at dusk'].
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws InvalidArgumentException When the asset has no such attribute.
     */
    public function updateAttributes(int|string $assetId, array $values, ?int $userId = null): Asset
    {
        return $this->update($assetId, $this->get($assetId)->withAttributes($values), $userId);
    }

    /**
     * Delete an asset: DELETE /assets/{assetId}.
     *
     * @param  int|null  $userId  Delete it as this user, who needs delete permission (the cloud).
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function delete(int|string $assetId, ?int $userId = null): bool
    {
        return $this->perform(new DeleteAssetRequest($assetId, ['userId' => $userId]));
    }

    /**
     * The asset's file, as a stream: GET /assets/{assetId}/content (the cloud redirects to its file store, which is
     * followed). For a large file, download() writes it to disk instead of holding it in memory.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function content(int|string $assetId): ?StreamInterface
    {
        return $this->stream(new GetAssetContentRequest($assetId));
    }

    /**
     * Download the asset's file to a path or an open handle, as it arrives: GET /assets/{assetId}/content. A file
     * that was being written is deleted when the download fails.
     *
     * @param  string|resource  $to  A file path, or a handle open for writing.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function download(int|string $assetId, mixed $to): bool
    {
        return $this->downloadTo(new GetAssetContentRequest($assetId), $to);
    }

    /**
     * Replace the asset's file (PUT /assets/{assetId}/content), in chunks when it is large.
     *
     * @param  string|resource|StreamInterface|SplFileInfo  $file  A file path, an open handle, a stream or an SplFileInfo.
     * @param  string|null  $filename  The file's name (the path's own name unless given).
     * @param  bool|null  $asNewVersion  Keep the old file as a previous version (Upload-As-New-Version; the cloud).
     * @param  array<string, mixed>  $query  userId, extractEmbeddedData (the cloud).
     *
     * @throws AssetBankApiException When Asset Bank refuses a step.
     * @throws InvalidArgumentException When the file can't be read.
     */
    public function replaceContent(int|string $assetId, mixed $file, ?string $filename = null, ?bool $asNewVersion = null, array $query = []): bool
    {
        return $this->uploader()->putContent($assetId, $file, $filename, $asNewVersion, $query);
    }
}
