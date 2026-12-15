<?php

namespace FredBradley\AssetBank\Legacy\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\ApiRoot;
use FredBradley\AssetBank\Data\SignedUrl;
use FredBradley\AssetBank\Requests\Root\GetRootRequest;
use FredBradley\AssetBank\Requests\SignUrl\SignUrlRequest;
use FredBradley\AssetBank\Resources\AssetResource;
use FredBradley\AssetBank\Resources\AttributeResource;
use FredBradley\AssetBank\Resources\CategoryResource;
use FredBradley\AssetBank\Resources\DisplayAttributeGroupResource;
use FredBradley\AssetBank\Resources\FolderResource;
use FredBradley\AssetBank\Resources\PublishingActionResource;
use FredBradley\AssetBank\Resources\TempChunkedFileResource;
use FredBradley\AssetBank\Resources\UserResource;

/**
 * A resource for every part of the legacy (on-premise, v1.3.1) API, on LegacyConnector and so on AssetBank::legacy()
 * (and the AssetBank facade itself, when legacy is the default). Only what the legacy API has is here: there is no
 * folder or category CRUD, no asset types, keywords or conversions, but there is checkout.
 */
trait HasResources
{
    /**
     * Assets: fetching, searching, uploading, changing, downloading and deleting them.
     */
    public function assets(): AssetResource
    {
        return new AssetResource($this);
    }

    /**
     * Checking assets out and back in.
     */
    public function checkout(): CheckoutResource
    {
        return new CheckoutResource($this);
    }

    /**
     * Attributes and their list values.
     */
    public function attributes(): AttributeResource
    {
        return new AttributeResource($this);
    }

    /**
     * Folders (access levels): searching the tree.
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
     * Categories: searching the tree.
     */
    public function categories(): CategoryResource
    {
        return new CategoryResource($this);
    }

    /**
     * Users: listing, creating, changing, deleting and searching them.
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
     * A copy of an API URL a third party can use without other authentication, for a time: POST /sign-url.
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
