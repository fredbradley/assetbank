<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\CreateAccessLevelRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\DeleteAccessLevelImageRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\DeleteAccessLevelRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\GetAccessLevelImageRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\GetAccessLevelRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\GetAccessLevelsRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\UpdateAccessLevelImageRequest;
use FredBradley\AssetBank\Cloud\Requests\AccessLevels\UpdateAccessLevelRequest;
use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Resources\FolderResource as BaseFolderResource;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Psr\Http\Message\StreamInterface;

/**
 * Folders (access levels) on the cloud: everything the shared FolderResource does, plus listing, creating, changing
 * and deleting folders and setting their images, from AssetBank::cloud()->folders().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class FolderResource extends BaseFolderResource
{
    /**
     * Every folder's resource URL: GET /access-levels.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetAccessLevelsRequest);
    }

    /**
     * Every folder's id, from GET /access-levels.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetAccessLevelsRequest);
    }

    /**
     * Every folder, fetched one at a time as the collection is iterated. tree()->flat() gets them all in one request.
     *
     * @return LazyCollection<int, AccessLevel>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetAccessLevelsRequest, AccessLevel::class);
    }

    /**
     * A folder, with its children: GET /access-levels/{accessLevelId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such folder.
     */
    public function get(int|string $accessLevelId): AccessLevel
    {
        return $this->fetch(new GetAccessLevelRequest($accessLevelId));
    }

    /**
     * As get(), but null when there is no such folder.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $accessLevelId): ?AccessLevel
    {
        return $this->fetchOrNull(new GetAccessLevelRequest($accessLevelId));
    }

    /**
     * Create a folder: POST /access-levels.
     *
     * @param  string  $name  Its name.
     * @param  int|string|null  $parent  The parent folder's id or resource URL; null for a top-level folder.
     * @param  array<string, mixed>  $fields  Other fields, by Asset Bank's names: description and the like.
     * @return CreatedResource The new folder's URL and id.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function create(string $name, int|string|null $parent = null, array $fields = []): CreatedResource
    {
        $body = ['name' => $name, ...$fields];

        if ($parent !== null) {
            $body['parent'] = $this->folderUrl($parent);
        }

        return $this->fetch(new CreateAccessLevelRequest($body));
    }

    /**
     * Change a folder: PUT /access-levels/{accessLevelId}. Send it back whole, as get() gave it, with your changes:
     * $folder->with(['name' => 'Archive']). Setting parent moves it.
     *
     * @param  AccessLevel|array<string, mixed>  $folder
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function update(int|string $accessLevelId, AccessLevel|array $folder): AccessLevel
    {
        return $this->fetch(new UpdateAccessLevelRequest($accessLevelId, $folder));
    }

    /**
     * Delete a folder: DELETE /access-levels/{accessLevelId}. Only an empty folder that isn't one of Asset Bank's own
     * can be; otherwise Asset Bank answers 400, thrown as InvalidRequestException.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function delete(int|string $accessLevelId): bool
    {
        return $this->perform(new DeleteAccessLevelRequest($accessLevelId));
    }

    /**
     * The folder's image, as a stream; null when it has none: GET /access-levels/{accessLevelId}/image.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function image(int|string $accessLevelId): ?StreamInterface
    {
        return $this->stream(new GetAccessLevelImageRequest($accessLevelId));
    }

    /**
     * Download the folder's image to a path or an open handle; false when it has none.
     *
     * @param  string|resource  $to  A file path, or a handle open for writing.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function downloadImage(int|string $accessLevelId, mixed $to): bool
    {
        return $this->downloadTo(new GetAccessLevelImageRequest($accessLevelId), $to);
    }

    /**
     * Set the folder's image: PUT /access-levels/{accessLevelId}/image.
     *
     * @param  string|resource|StreamInterface  $content  The image's bytes, an open handle or a stream.
     * @param  string|null  $filename  The image's file name.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function setImage(int|string $accessLevelId, mixed $content, ?string $filename = null): bool
    {
        return $this->perform(new UpdateAccessLevelImageRequest($accessLevelId, $content, $filename));
    }

    /**
     * Remove the folder's image: DELETE /access-levels/{accessLevelId}/image.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function deleteImage(int|string $accessLevelId): bool
    {
        return $this->perform(new DeleteAccessLevelImageRequest($accessLevelId));
    }

    /**
     * A folder's resource URL, from its id (or the URL itself).
     */
    protected function folderUrl(int|string $folder): string
    {
        return is_string($folder) && preg_match('#^https?://#i', $folder)
            ? $folder
            : $this->connector->resolveBaseUrl().(new GetAccessLevelRequest($folder))->resolveEndpoint();
    }
}
