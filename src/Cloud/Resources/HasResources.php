<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\ApiRoot;
use FredBradley\AssetBank\Data\SignedUrl;
use FredBradley\AssetBank\Requests\Root\GetRootRequest;
use FredBradley\AssetBank\Requests\SignUrl\SignUrlRequest;
use FredBradley\AssetBank\Resources\DisplayAttributeGroupResource;
use FredBradley\AssetBank\Resources\PublishingActionResource;
use FredBradley\AssetBank\Resources\TempChunkedFileResource;

/**
 * A resource for every part of the cloud API, on CloudConnector and so on AssetBank::cloud() (and the AssetBank
 * facade itself, when the cloud is the default).
 */
trait HasResources
{
    /**
     * Assets: fetching, searching, uploading, changing, downloading, converting, approving and deleting them.
     */
    public function assets(): AssetResource
    {
        return new AssetResource($this);
    }

    /**
     * Attributes, their list values and keyword pickers' keywords.
     */
    public function attributes(): AttributeResource
    {
        return new AttributeResource($this);
    }

    /**
     * Folders, which the API calls access levels: the tree, and creating, changing and deleting them.
     */
    public function folders(): FolderResource
    {
        return new FolderResource($this);
    }

    /**
     * Folders, by the API's own name for them; the same as folders().
     */
    public function accessLevels(): FolderResource
    {
        return $this->folders();
    }

    /**
     * Categories: the tree, and listing and fetching them.
     */
    public function categories(): CategoryResource
    {
        return new CategoryResource($this);
    }

    /**
     * Users: listing, creating, changing, deleting and searching them, and the user requests act as.
     */
    public function users(): UserResource
    {
        return new UserResource($this);
    }

    /**
     * Lightboxes: a user's lightboxes and the assets in them.
     */
    public function lightboxes(): LightboxResource
    {
        return new LightboxResource($this);
    }

    /**
     * Asset types and their attributes.
     */
    public function assetTypes(): AssetTypeResource
    {
        return new AssetTypeResource($this);
    }

    /**
     * Which embedded metadata fields fill which attributes on upload.
     */
    public function embeddedDataMappings(): EmbeddedDataMappingResource
    {
        return new EmbeddedDataMappingResource($this);
    }

    /**
     * Uploads waiting for approval, and approving them.
     */
    public function pendingApprovals(): PendingApprovalResource
    {
        return new PendingApprovalResource($this);
    }

    /**
     * Publishing actions and their logs.
     */
    public function publishingActions(): PublishingActionResource
    {
        return new PublishingActionResource($this);
    }

    /**
     * Display attribute groups.
     */
    public function displayAttributeGroups(): DisplayAttributeGroupResource
    {
        return new DisplayAttributeGroupResource($this);
    }

    /**
     * Temp chunked files, for uploading a large file by hand.
     */
    public function tempChunkedFiles(): TempChunkedFileResource
    {
        return new TempChunkedFileResource($this);
    }

    /**
     * The API root: its name and the URLs of its resources for each version: GET /rest.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function root(): ApiRoot
    {
        return $this->send(new GetRootRequest)->throw()->dto();
    }

    /**
     * A copy of an API URL a third party can use without other authentication, for a time: POST /sign-url. Needs a
     * signing secret set in Admin > System > API.
     *
     * @param  string  $url  The API URL to sign, as in an asset's contentUrl.
     * @param  int  $expirySeconds  How long it works; 0 for ever.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function signUrl(string $url, int $expirySeconds = 0): SignedUrl
    {
        return $this->send(new SignUrlRequest($url, $expirySeconds))->throw()->dto();
    }
}
