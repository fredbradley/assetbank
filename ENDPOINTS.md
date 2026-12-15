# Endpoints

Every call the package makes to Asset Bank's REST API, for both kinds of Asset Bank:

- **Cloud**: the hosted Asset Bank (`https://….assetbank.app/…`), from Asset Bank's
  [Postman collection](https://documenter.getpostman.com/view/10518051/TVK8Zyxr) (a snapshot is in
  [docs/cloud](docs/cloud/asset-bank-api.postman_collection.json)): 61 requests, plus OAuth2 sign-in.
- **Legacy**: an on-premise Asset Bank running REST API v1.3.1, from
  [the PDF Asset Bank published](docs/legacy/Asset%20Bank%20REST%20API%20v1.3.1.pdf): 35 requests.

31 requests are shared: the two APIs agree on their method, path and answer, and one class serves both.
The rest belong to one API, under `Cloud\Requests` or `Legacy\Requests`.

## Contents

- [How to read the tables](#how-to-read-the-tables)
- [Support matrix](#support-matrix)
- [Cloud](#cloud), and [signing in](#signing-in-cloud)
- [Legacy](#legacy)
- [Not covered](#not-covered)

## How to read the tables

- **Call.** Resources hang off each connector: `AssetBank::cloud()->{resource}()->{call}()`,
  `AssetBank::legacy()->{resource}()->{call}()`, or `AssetBank::{resource}()` for the default kind. A connector
  only has the resources and calls its API supports, so `AssetBank::legacy()->assetTypes()` doesn't exist.
- **Request.** Each call sends one Saloon request class, which you can also send yourself:
  `AssetBank::cloud()->send(new GetAssetRequest(464))->dto()`. Shared requests are under
  `FredBradley\AssetBank\Requests\{Area}`, the cloud's own under `FredBradley\AssetBank\Cloud\Requests\{Area}` and the
  legacy API's own under `FredBradley\AssetBank\Legacy\Requests\{Area}`.
- **Ids.** `$assetId`, `$userId` and the like are Asset Bank's numeric ids; a temp chunked file's `$identifier` is a
  UUID. Every path segment is URL-encoded.
- **Returns.**
  - An object returns its model (`Asset`, `User`…); `find()` returns null instead of throwing for a 404.
  - A list returns a `Collection` of models.
  - A "base resource" that Asset Bank answers with resource URLs (`GET /users`) has `urls()`, `ids()` and `all()`,
    a `LazyCollection` that fetches each object only as it is iterated.
  - A create returns a `CreatedResource` (the `Location` header's `url`, and `id()`).
  - A file returns a PSR-7 stream, or `download($id, $to)` writes it to a path or handle.
  - Anything Asset Bank answers with an error throws an `AssetBankApiException` subclass.
- **Parameters.** Query parameters, and JSON body fields marked *(body)*. Calls take the common ones as arguments; the
  request classes take the rest as `$query` or `$body` arrays, by Asset Bank's names.
- **Writes.** Asset Bank's PUT replaces the object with what it is sent, so send it back whole, as GET gave it, with
  your changes (`$asset->withAttribute('title', 'Chapel')`, `$user->with([...])`). Read-only fields are ignored.

## Support matrix

A tick in both columns means both APIs have the path, not always that they answer it alike: on the legacy API
`GET /users/{userId}/lightboxes/{lightboxId}` is the lightbox's contents, on the cloud the lightbox itself (its
contents are at `…/contents`), and the cloud's `GET /assets/{assetId}/content` redirects to its file store. Each
difference is in [docs/DIFFERENCES.md](docs/DIFFERENCES.md).

| Method and path | Cloud | Legacy |
|---|:---:|:---:|
| `GET /` | ✓ | ✓ |
| `GET /access-level-search` | ✓ | ✓ |
| `GET /access-levels` | ✓ |  |
| `POST /access-levels` | ✓ |  |
| `GET /access-levels/{accessLevelId}` | ✓ |  |
| `PUT /access-levels/{accessLevelId}` | ✓ |  |
| `DELETE /access-levels/{accessLevelId}` | ✓ |  |
| `GET /access-levels/{accessLevelId}/image` | ✓ |  |
| `PUT /access-levels/{accessLevelId}/image` | ✓ |  |
| `DELETE /access-levels/{accessLevelId}/image` | ✓ |  |
| `GET /asset-search` | ✓ | ✓ |
| `GET /asset-types` | ✓ |  |
| `GET /asset-types/{assetTypeId}` | ✓ |  |
| `POST /assets` | ✓ | ✓ |
| `GET /assets/{assetId}` | ✓ | ✓ |
| `PUT /assets/{assetId}` | ✓ | ✓ |
| `DELETE /assets/{assetId}` | ✓ | ✓ |
| `POST /assets/{assetId}/approve` | ✓ |  |
| `GET /assets/{assetId}/checkout` |  | ✓ |
| `PUT /assets/{assetId}/checkout` |  | ✓ |
| `GET /assets/{assetId}/content` | ✓ | ✓ |
| `PUT /assets/{assetId}/content` | ✓ | ✓ |
| `GET /assets/{assetId}/content/url` | ✓ |  |
| `GET /assets/{assetId}/conversion` | ✓ |  |
| `GET /attributes` | ✓ | ✓ |
| `GET /attributes/{attributeId}` | ✓ | ✓ |
| `GET /attributes/{attributeId}/keywords` | ✓ |  |
| `GET /attributes/{attributeId}/keywords/{keywordId}` | ✓ |  |
| `GET /attributes/{attributeId}/list-attribute-values` | ✓ | ✓ |
| `POST /attributes/{attributeId}/list-attribute-values` | ✓ |  |
| `GET /authenticated-user` | ✓ |  |
| `GET /categories` | ✓ |  |
| `GET /categories/{categoryId}` | ✓ |  |
| `GET /category-search` | ✓ | ✓ |
| `POST /checkout` |  | ✓ |
| `GET /display-attribute-groups` | ✓ | ✓ |
| `GET /display-attribute-groups/{groupId}` | ✓ | ✓ |
| `GET /embedded-data-mappings` | ✓ |  |
| `GET /embedded-data-mappings/{mappingId}` | ✓ |  |
| `GET /list-attribute-values/{valueId}` | ✓ | ✓ |
| `DELETE /list-attribute-values/{valueId}` | ✓ |  |
| `GET /pending-upload-approvals` | ✓ |  |
| `POST /publishing-actions` | ✓ | ✓ |
| `GET /publishing-actions/{publishingActionId}` | ✓ | ✓ |
| `GET /publishing-actions/{publishingActionId}/log` | ✓ | ✓ |
| `POST /sign-url` | ✓ | ✓ |
| `POST /temp-chunked-files` | ✓ | ✓ |
| `GET /temp-chunked-files/{identifier}` | ✓ | ✓ |
| `DELETE /temp-chunked-files/{identifier}` | ✓ | ✓ |
| `PUT /temp-chunked-files/{identifier}/{chunk}` | ✓ | ✓ |
| `GET /user-search` | ✓ | ✓ |
| `GET /users` | ✓ | ✓ |
| `POST /users` | ✓ | ✓ |
| `GET /users/{userId}` | ✓ | ✓ |
| `PUT /users/{userId}` | ✓ | ✓ |
| `DELETE /users/{userId}` | ✓ | ✓ |
| `GET /users/{userId}/lightboxes` | ✓ | ✓ |
| `POST /users/{userId}/lightboxes` | ✓ |  |
| `GET /users/{userId}/lightboxes/{lightboxId}` | ✓ | ✓ |
| `DELETE /users/{userId}/lightboxes/{lightboxId}` | ✓ |  |
| `GET /users/{userId}/lightboxes/{lightboxId}/contents` | ✓ |  |
| `POST /users/{userId}/lightboxes/{lightboxId}/contents` | ✓ |  |
| `GET /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}` | ✓ |  |
| `DELETE /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}` | ✓ |  |

## Cloud

`AssetBank::cloud()`, or `AssetBank::` when `assetbank.default` is `cloud`.

### Signing in (cloud)

`AssetBank::cloud()->oauth()`: OAuth2 at `{url}/oauth/…`. See [docs/cloud/AUTHENTICATION.md](docs/cloud/AUTHENTICATION.md).

| Call | Does | Method and path | Returns | Request |
|---|---|---|---|---|
| `oauth()->authorizationUrl($state, $redirectUri)` | The URL to send a user to, to sign in and approve your application (authorization code grant) | `GET /oauth/authorize` (in the browser) | `string` | — |
| `oauth()->exchangeCode($code, $redirectUri)` | Swaps the code Asset Bank sent back (valid 30 seconds) for the user's token | `POST /oauth/token` `grant_type=authorization_code` | `AccessToken` | `GetTokenRequest` |
| `oauth()->refresh($token)` | A new token from a refresh token (the connector does this for you when a token is about to expire) | `POST /oauth/token` `grant_type=refresh_token` | `AccessToken` | `GetTokenRequest` |
| `oauth()->clientCredentials()` | A token for the application itself (the connector does this for you) | `POST /oauth/token` `grant_type=client_credentials` | `AccessToken` | `GetTokenRequest` |
| `oauth()->introspect($token)` | Whether a token is active, whose it is and when it expires | `POST /oauth/token_info` | `TokenInfo` | `IntrospectTokenRequest` |

### API root

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `root()` | The API root | `GET /` | `ApiRoot` | — | `GetRootRequest` |

### Assets

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->create($folderIds, $fields)` | Create an empty asset | `POST /assets` | `CreatedResource` (from `Location`) | `accessLevels` *(required)* (body), `assetTypeUrl` (body), `createAsUserId` (body), `submit` (body) | `CreateAssetRequest` |
| `assets()->get($assetId) / find($assetId)` | An asset, with its metadata | `GET /assets/{assetId}` | `Asset` | — | `GetAssetRequest` |
| `assets()->update($assetId, $asset, $userId) / updateAttributes($assetId, $values)` | Change an asset's metadata | `PUT /assets/{assetId}` | `Asset` | `userId`, `attributes` (body), `submitted` (body), `parents` (body) | `UpdateAssetRequest` |
| `assets()->delete($assetId, $userId)` | Delete an asset | `DELETE /assets/{assetId}` | `true` | `userId` | `DeleteAssetRequest` |

### Asset content

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->content($assetId) / download($assetId, $to)` | An asset's file | `GET /assets/{assetId}/content` | `StreamInterface` (`download()`: `bool`) | — | `GetAssetContentRequest` |
| `assets()->replaceContent($assetId, $file, …)` | Upload an asset's file | `PUT /assets/{assetId}/content` | `true` | `userId`, `extractEmbeddedData` | `UpdateAssetContentRequest` |
| `assets()->contentUrl($assetId)` | Where an asset's file can be downloaded | `GET /assets/{assetId}/content/url` | `string` | — | `GetAssetContentUrlRequest` |

### Asset conversion

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->conversion($assetId, $options) / downloadConversion($assetId, $to, $options)` | A converted copy of an asset's file | `GET /assets/{assetId}/conversion` | `StreamInterface` (`download()`: `bool`) | `width`, `height`, `preserveAspectRatio`, `preserveColorSpace`, `cropToFit`, `offsetX`, `offsetY`, `format`, `fillBackground`, `fillBackgroundColour` | `GetAssetConversionRequest` |

### Searching

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->search()->…->get() / lazy()` | Search assets | `GET /asset-search` | `Collection` of `AssetSummary` | `keywords`, `attribute_{id}`, `dateAddedLower,`, `dateModLower,`, `dateDownloadedLower,`, `assetIds`, `assetTypeId`, `filename`, `orientation`, `descriptiveCategoryForm.categoryIds`, `permissionCategoryForm.categoryIds`, `includeImplicitCategoryMembers`, `promoted`, `approvalStatuses`, `unsubmitted`, `userId`, `parentIds`, `attributeQueryConjunction`, `sortAttributeId,`, `page,` | `SearchAssetsRequest` |
| `users()->search()->…->get()` | Search users | `GET /user-search` | `Collection` of `User` | `username`, `emailAddress`, `forename`, `surname`, `includeHidden`, `includeExpired`, `exactTextMatch` | `SearchUsersRequest` |
| `folders()->tree()->…->get() / flat()` | Search the folder (access level) tree | `GET /access-level-search` | `Collection` of `AccessLevel` | `parentId`, `userId`, `count` | `SearchAccessLevelsRequest` |
| `categories()->tree()->…->get() / flat()` | Search the category tree | `GET /category-search` | `Collection` of `Category` | `parentId`, `userId`, `count` | `SearchCategoriesRequest` |

### Attributes

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `attributes()->urls() / ids() / all()` | Every attribute | `GET /attributes` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetAttributesRequest` |
| `attributes()->get($attributeId) / find($attributeId)` | An attribute | `GET /attributes/{attributeId}` | `Attribute` | — | `GetAttributeRequest` |
| `attributes()->values($attributeId)` | A list attribute's allowed values | `GET /attributes/{attributeId}/list-attribute-values` | `Collection` of `ListAttributeValue` | — | `GetListAttributeValuesRequest` |
| `attributes()->value($valueId)` | One allowed value of a list attribute | `GET /list-attribute-values/{valueId}` | `ListAttributeValue` | — | `GetListAttributeValueRequest` |
| `attributes()->addValue($attributeId, $value, $additionalValue)` | Add an allowed value to a list attribute | `POST /attributes/{attributeId}/list-attribute-values` | `CreatedResource` (from `Location`) | `value` *(required)* (body), `additionalValue` (body) | `CreateListAttributeValueRequest` |
| `attributes()->deleteValue($valueId)` | Remove an allowed value from a list attribute | `DELETE /list-attribute-values/{valueId}` | `true` | — | `DeleteListAttributeValueRequest` |

### Keywords

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `attributes()->keywordUrls($attributeId) / keywords($attributeId)` | A keyword picker's keywords | `GET /attributes/{attributeId}/keywords` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetKeywordsRequest` |
| `attributes()->keyword($attributeId, $keywordId)` | A keyword | `GET /attributes/{attributeId}/keywords/{keywordId}` | `Keyword` | — | `GetKeywordRequest` |

### Folders (access levels)

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `folders()->urls() / ids() / all()` | Every folder (access level) | `GET /access-levels` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetAccessLevelsRequest` |
| `folders()->create($name, $parent, $fields)` | Create a folder (access level) | `POST /access-levels` | `CreatedResource` (from `Location`) | `name` *(required)* (body), `parent` (body), `description` (body) | `CreateAccessLevelRequest` |
| `folders()->get($accessLevelId) / find(…)` | A folder (access level) | `GET /access-levels/{accessLevelId}` | `AccessLevel` | — | `GetAccessLevelRequest` |
| `folders()->update($accessLevelId, $folder)` | Change a folder (access level) | `PUT /access-levels/{accessLevelId}` | `AccessLevel` | `name,` (body), `parent` (body), `isAlwaysAssignable` (body), `hasPermissions` (body), `isSelectedOnLoad,` (body) | `UpdateAccessLevelRequest` |
| `folders()->delete($accessLevelId)` | Delete a folder (access level) | `DELETE /access-levels/{accessLevelId}` | `true` | — | `DeleteAccessLevelRequest` |
| `folders()->image($accessLevelId) / downloadImage(…)` | A folder's image | `GET /access-levels/{accessLevelId}/image` | `StreamInterface` (`download()`: `bool`) | — | `GetAccessLevelImageRequest` |
| `folders()->setImage($accessLevelId, $content, $filename)` | Set a folder's image | `PUT /access-levels/{accessLevelId}/image` | `true` | — | `UpdateAccessLevelImageRequest` |
| `folders()->deleteImage($accessLevelId)` | Remove a folder's image | `DELETE /access-levels/{accessLevelId}/image` | `true` | — | `DeleteAccessLevelImageRequest` |

### Categories

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `categories()->urls() / ids() / all()` | Every category | `GET /categories` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetCategoriesRequest` |
| `categories()->get($categoryId) / find(…)` | A category | `GET /categories/{categoryId}` | `Category` | — | `GetCategoryRequest` |

### Asset types

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assetTypes()->urls() / ids() / all()` | Every asset type | `GET /asset-types` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetAssetTypesRequest` |
| `assetTypes()->get($assetTypeId) / find(…)` | An asset type | `GET /asset-types/{assetTypeId}` | `AssetType` | — | `GetAssetTypeRequest` |

### Users

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `users()->urls() / ids() / all()` | Every user | `GET /users` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetUsersRequest` |
| `users()->create($username, $details)` | Create a user | `POST /users` | `CreatedResource` (from `Location`) | `username` *(required)* | `CreateUserRequest` |
| `users()->get($userId) / find($userId)` | A user | `GET /users/{userId}` | `User` | — | `GetUserRequest` |
| `users()->update($userId, $user)` | Change a user | `PUT /users/{userId}` | `User` | `username,` (body), `groupIds` (body), `isAdmin,` (body) | `UpdateUserRequest` |
| `users()->delete($userId)` | Delete a user | `DELETE /users/{userId}` | `true` | — | `DeleteUserRequest` |

### Authenticated user

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `users()->me()` | The user the request acts as | `GET /authenticated-user` | `User` | — | `GetAuthenticatedUserRequest` |

### Lightboxes

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `lightboxes()->all($userId) / users()->lightboxes($userId)` | A user's lightboxes | `GET /users/{userId}/lightboxes` | `Collection` of `Lightbox` | — | `GetUserLightboxesRequest` |
| `lightboxes()->create($userId, $name, $description)` | Create a lightbox | `POST /users/{userId}/lightboxes` | `CreatedResource` (from `Location`) | `name` *(required)* (body), `description` (body) | `CreateLightboxRequest` |
| `lightboxes()->get($userId, $lightboxId) / find(…)` | A lightbox | `GET /users/{userId}/lightboxes/{lightboxId}` | `Lightbox` | — | `GetLightboxRequest` |
| `lightboxes()->delete($userId, $lightboxId)` | Delete a lightbox | `DELETE /users/{userId}/lightboxes/{lightboxId}` | `true` | — | `DeleteLightboxRequest` |
| `lightboxes()->contents($userId, $lightboxId)` | The assets in a lightbox | `GET /users/{userId}/lightboxes/{lightboxId}/contents` | `Collection` of `Asset` | — | `GetLightboxContentsRequest` |
| `lightboxes()->add($userId, $lightboxId, $asset)` | Add an asset to a lightbox | `POST /users/{userId}/lightboxes/{lightboxId}/contents` | `CreatedResource` (from `Location`) | `url` *(required)* (body) | `AddLightboxAssetRequest` |
| `lightboxes()->item($userId, $lightboxId, $assetId) / has(…)` | An asset's entry in a lightbox | `GET /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}` | `LightboxItem` | — | `GetLightboxAssetRequest` |
| `lightboxes()->remove($userId, $lightboxId, $assetId)` | Take an asset out of a lightbox | `DELETE /users/{userId}/lightboxes/{lightboxId}/contents/{assetId}` | `true` | — | `RemoveLightboxAssetRequest` |

### Pending upload approvals

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `pendingApprovals()->all($userId)` | Uploads waiting for approval | `GET /pending-upload-approvals` | `Collection` of `PendingApproval` | `userId` | `GetPendingUploadApprovalsRequest` |
| `pendingApprovals()->approve($asset) / assets()->approve($assetId)` | Approve an upload | `POST /assets/{assetId}/approve` | `true` | — | `ApproveAssetRequest` |

### Publishing actions

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `publishingActions()->lookup($publishingActionId)` | Find a publishing action by id | `POST /publishing-actions` | `PublishingAction` | `publishingActionId` *(required)* (body) | `LookupPublishingActionRequest` |
| `publishingActions()->get($publishingActionId) / find(…)` | A publishing action | `GET /publishing-actions/{publishingActionId}` | `PublishingAction` | — | `GetPublishingActionRequest` |
| `publishingActions()->log($publishingActionId, $startSequence) / events(…)` | What a publishing action has published and unpublished | `GET /publishing-actions/{publishingActionId}/log` | `PublishingLog` | `startSequence` | `GetPublishingActionLogRequest` |

### Display attribute groups

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `displayAttributeGroups()->urls() / ids() / all()` | Every display attribute group | `GET /display-attribute-groups` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetDisplayAttributeGroupsRequest` |
| `displayAttributeGroups()->get($groupId) / find($groupId)` | A display attribute group | `GET /display-attribute-groups/{groupId}` | `DisplayAttributeGroup` | — | `GetDisplayAttributeGroupRequest` |

### Embedded data mappings

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `embeddedDataMappings()->all()` | Every embedded data mapping | `GET /embedded-data-mappings` | `Collection` of `EmbeddedDataMapping` | — | `GetEmbeddedDataMappingsRequest` |
| `embeddedDataMappings()->get($mappingId) / find(…)` | An embedded data mapping | `GET /embedded-data-mappings/{mappingId}` | `EmbeddedDataMapping` | — | `GetEmbeddedDataMappingRequest` |

### Signing URLs

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `signUrl($url, $expirySeconds)` | Sign an API URL | `POST /sign-url` | `SignedUrl` (from `Location`) | `url` *(required)* (body), `expirySeconds` *(required)* (body) | `SignUrlRequest` |

### Temp chunked files

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `tempChunkedFiles()->create()` | Start a chunked upload | `POST /temp-chunked-files` | `CreatedResource` (from `Location`) | — | `CreateTempChunkedFileRequest` |
| `tempChunkedFiles()->content($identifier)` | A temp chunked file's content so far | `GET /temp-chunked-files/{identifier}` | `StreamInterface` (`download()`: `bool`) | — | `GetTempChunkedFileRequest` |
| `tempChunkedFiles()->chunk($identifier, $chunk, $content)` | Upload one chunk of a file | `PUT /temp-chunked-files/{identifier}/{chunk}` | `true` | — | `UploadChunkRequest` |
| `tempChunkedFiles()->delete($identifier)` | Delete a temp chunked file | `DELETE /temp-chunked-files/{identifier}` | `true` | — | `DeleteTempChunkedFileRequest` |

## Legacy

`AssetBank::legacy()`, or `AssetBank::` when `assetbank.default` is `legacy`. The legacy API trusts allow-listed IP
addresses and takes no credentials.

### API root

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `root()` | The API root | `GET /` | `ApiRoot` | — | `GetRootRequest` |

### Assets

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->create($folderIds, $fields)` | Create an empty asset | `POST /assets` | `CreatedResource` (from `Location`) | `accessLevels` *(required)* (body), `assetTypeUrl` (body), `createAsUserId` (body), `submit` (body) | `CreateAssetRequest` |
| `assets()->get($assetId) / find($assetId)` | An asset, with its metadata | `GET /assets/{assetId}` | `Asset` | — | `GetAssetRequest` |
| `assets()->update($assetId, $asset, $userId) / updateAttributes($assetId, $values)` | Change an asset's metadata | `PUT /assets/{assetId}` | `Asset` | `userId`, `attributes` (body), `submitted` (body), `parents` (body) | `UpdateAssetRequest` |
| `assets()->delete($assetId, $userId)` | Delete an asset | `DELETE /assets/{assetId}` | `true` | `userId` | `DeleteAssetRequest` |

### Asset content

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->content($assetId) / download($assetId, $to)` | An asset's file | `GET /assets/{assetId}/content` | `StreamInterface` (`download()`: `bool`) | — | `GetAssetContentRequest` |
| `assets()->replaceContent($assetId, $file, …)` | Upload an asset's file | `PUT /assets/{assetId}/content` | `true` | `userId`, `extractEmbeddedData` | `UpdateAssetContentRequest` |

### Searching

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `assets()->search()->…->get() / lazy()` | Search assets | `GET /asset-search` | `Collection` of `AssetSummary` | `keywords`, `attribute_{id}`, `dateAddedLower,`, `dateModLower,`, `dateDownloadedLower,`, `assetIds`, `assetTypeId`, `filename`, `orientation`, `descriptiveCategoryForm.categoryIds`, `permissionCategoryForm.categoryIds`, `includeImplicitCategoryMembers`, `promoted`, `approvalStatuses`, `unsubmitted`, `userId`, `parentIds`, `attributeQueryConjunction`, `sortAttributeId,`, `page,` | `SearchAssetsRequest` |
| `users()->search()->…->get()` | Search users | `GET /user-search` | `Collection` of `User` | `username`, `emailAddress`, `forename`, `surname`, `includeHidden`, `includeExpired`, `exactTextMatch` | `SearchUsersRequest` |
| `folders()->tree()->…->get() / flat()` | Search the folder (access level) tree | `GET /access-level-search` | `Collection` of `AccessLevel` | `parentId`, `userId`, `count` | `SearchAccessLevelsRequest` |
| `categories()->tree()->…->get() / flat()` | Search the category tree | `GET /category-search` | `Collection` of `Category` | `parentId`, `userId`, `count` | `SearchCategoriesRequest` |

### Attributes

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `attributes()->urls() / ids() / all()` | Every attribute | `GET /attributes` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetAttributesRequest` |
| `attributes()->get($attributeId) / find($attributeId)` | An attribute | `GET /attributes/{attributeId}` | `Attribute` | — | `GetAttributeRequest` |
| `attributes()->values($attributeId)` | A list attribute's allowed values | `GET /attributes/{attributeId}/list-attribute-values` | `Collection` of `ListAttributeValue` | — | `GetListAttributeValuesRequest` |
| `attributes()->value($valueId)` | One allowed value of a list attribute | `GET /list-attribute-values/{valueId}` | `ListAttributeValue` | — | `GetListAttributeValueRequest` |

### Users

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `users()->urls() / ids() / all()` | Every user | `GET /users` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetUsersRequest` |
| `users()->create($username, $details)` | Create a user | `POST /users` | `CreatedResource` (from `Location`) | `username` *(required)* | `CreateUserRequest` |
| `users()->get($userId) / find($userId)` | A user | `GET /users/{userId}` | `User` | — | `GetUserRequest` |
| `users()->update($userId, $user)` | Change a user | `PUT /users/{userId}` | `User` | `username,` (body), `groupIds` (body), `isAdmin,` (body) | `UpdateUserRequest` |
| `users()->delete($userId)` | Delete a user | `DELETE /users/{userId}` | `true` | — | `DeleteUserRequest` |

### Lightboxes

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `lightboxes()->all($userId) / users()->lightboxes($userId)` | A user's lightboxes | `GET /users/{userId}/lightboxes` | `Collection` of `Lightbox` | — | `GetUserLightboxesRequest` |
| `lightboxes()->contents($userId, $lightboxId)` | The assets in a lightbox | `GET /users/{userId}/lightboxes/{lightboxId}` | `Collection` of `Asset` | — | `GetLightboxContentsRequest` |

### Publishing actions

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `publishingActions()->lookup($publishingActionId)` | Find a publishing action by id | `POST /publishing-actions` | `PublishingAction` | `publishingActionId` *(required)* (body) | `LookupPublishingActionRequest` |
| `publishingActions()->get($publishingActionId) / find(…)` | A publishing action | `GET /publishing-actions/{publishingActionId}` | `PublishingAction` | — | `GetPublishingActionRequest` |
| `publishingActions()->log($publishingActionId, $startSequence) / events(…)` | What a publishing action has published and unpublished | `GET /publishing-actions/{publishingActionId}/log` | `PublishingLog` | `startSequence` | `GetPublishingActionLogRequest` |

### Display attribute groups

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `displayAttributeGroups()->urls() / ids() / all()` | Every display attribute group | `GET /display-attribute-groups` | `Collection` of URLs (`all()`: `LazyCollection`) | — | `GetDisplayAttributeGroupsRequest` |
| `displayAttributeGroups()->get($groupId) / find($groupId)` | A display attribute group | `GET /display-attribute-groups/{groupId}` | `DisplayAttributeGroup` | — | `GetDisplayAttributeGroupRequest` |

### Signing URLs

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `signUrl($url, $expirySeconds)` | Sign an API URL | `POST /sign-url` | `SignedUrl` (from `Location`) | `url` *(required)* (body), `expirySeconds` *(required)* (body) | `SignUrlRequest` |

### Temp chunked files

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `tempChunkedFiles()->create()` | Start a chunked upload | `POST /temp-chunked-files` | `CreatedResource` (from `Location`) | — | `CreateTempChunkedFileRequest` |
| `tempChunkedFiles()->content($identifier)` | A temp chunked file's content so far | `GET /temp-chunked-files/{identifier}` | `StreamInterface` (`download()`: `bool`) | — | `GetTempChunkedFileRequest` |
| `tempChunkedFiles()->chunk($identifier, $chunk, $content)` | Upload one chunk of a file | `PUT /temp-chunked-files/{identifier}/{chunk}` | `true` | — | `UploadChunkRequest` |
| `tempChunkedFiles()->delete($identifier)` | Delete a temp chunked file | `DELETE /temp-chunked-files/{identifier}` | `true` | — | `DeleteTempChunkedFileRequest` |

### Checkout

| Call | Does | Method and path | Returns | Parameters | Request |
|---|---|---|---|---|---|
| `checkout()->lookup($assetId)` | Find an asset's checkout | `POST /checkout` | `CheckoutStatus` | `assetId` *(required)* (body) | `LookupCheckoutRequest` |
| `checkout()->status($assetId) / isCheckedOut($assetId)` | Who has an asset checked out | `GET /assets/{assetId}/checkout` | `CheckoutStatus` | — | `GetCheckoutRequest` |
| `checkout()->checkOut($assetId, $userId) / checkIn($assetId)` | Check an asset out, or in | `PUT /assets/{assetId}/checkout` | `CheckoutStatus` | `userId` *(required)* (body) | `UpdateCheckoutRequest` |

## Not covered

- **Legacy internal resources.** The v1.3.1 root also lists `contentSaveStatusUrl` and `editorDependenciesUrl`, which
  Asset Bank's documentation marks for its own use, liable to change or disappear. Reach them, if you must, with
  `AssetBank::legacy()->get($path)`.
- **XML.** Both APIs can answer in XML; the package asks for JSON everywhere.
- **The password grant.** The cloud's OAuth2 also offers `grant_type=password`; the package doesn't, as it would mean
  handling users' passwords. Use the authorization code grant.
- **Anything newer.** For an endpoint Asset Bank adds later, use `get()`, `post()`, `put()` and `delete()` on a
  connector (paths below `/rest`, or full URLs on the same Asset Bank), and `follow($url, Model::class)` for any URL
  Asset Bank gives out.
