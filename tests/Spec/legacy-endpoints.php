<?php

use FredBradley\AssetBank\Data;
use FredBradley\AssetBank\Legacy\Requests as LegacyRequests;
use FredBradley\AssetBank\Requests;

/*
 * Every request the legacy connector can send: its arguments, then the method, path, response shape, model,
 * whether it carries a body, and whether it pages.
 */
return [
    'Root\\GetRootRequest' => [Requests\Root\GetRootRequest::class, [], 'GET', '/', 'one', Data\ApiRoot::class, false, false],
    'Assets\\CreateAssetRequest' => [Requests\Assets\CreateAssetRequest::class, [['accessLevels' => [['id' => 5]]]], 'POST', '/assets', 'location', Data\CreatedResource::class, true, false],
    'Assets\\GetAssetRequest' => [Requests\Assets\GetAssetRequest::class, [464], 'GET', '/assets/464', 'one', Data\Asset::class, false, false],
    'Assets\\UpdateAssetRequest' => [Requests\Assets\UpdateAssetRequest::class, [100, ['attributes' => []]], 'PUT', '/assets/100', 'one', Data\Asset::class, true, false],
    'Assets\\DeleteAssetRequest' => [Requests\Assets\DeleteAssetRequest::class, [100], 'DELETE', '/assets/100', 'none', null, false, false],
    'Content\\GetAssetContentRequest' => [Requests\Content\GetAssetContentRequest::class, [1], 'GET', '/assets/1/content', 'binary', null, false, false],
    'Content\\UpdateAssetContentRequest' => [Requests\Content\UpdateAssetContentRequest::class, ['5', 'bytes', 'logo.jpg'], 'PUT', '/assets/5/content', 'none', null, true, false],
    'Search\\SearchAssetsRequest' => [Requests\Search\SearchAssetsRequest::class, [['keywords' => 'test']], 'GET', '/asset-search', 'list', Data\AssetSummary::class, false, true],
    'Search\\SearchUsersRequest' => [Requests\Search\SearchUsersRequest::class, [['username' => 'admin']], 'GET', '/user-search', 'list', Data\User::class, false, false],
    'Search\\SearchAccessLevelsRequest' => [Requests\Search\SearchAccessLevelsRequest::class, [['count' => true], 'fr'], 'GET', '/access-level-search', 'list', Data\AccessLevel::class, false, false],
    'Search\\SearchCategoriesRequest' => [Requests\Search\SearchCategoriesRequest::class, [['userId' => 1], null], 'GET', '/category-search', 'list', Data\Category::class, false, false],
    'Attributes\\GetAttributesRequest' => [Requests\Attributes\GetAttributesRequest::class, [], 'GET', '/attributes', 'urls', null, false, false],
    'Attributes\\GetAttributeRequest' => [Requests\Attributes\GetAttributeRequest::class, [3], 'GET', '/attributes/3', 'one', Data\Attribute::class, false, false],
    'Attributes\\GetListAttributeValuesRequest' => [Requests\Attributes\GetListAttributeValuesRequest::class, [21], 'GET', '/attributes/21/list-attribute-values', 'list', Data\ListAttributeValue::class, false, false],
    'Attributes\\GetListAttributeValueRequest' => [Requests\Attributes\GetListAttributeValueRequest::class, [1], 'GET', '/list-attribute-values/1', 'one', Data\ListAttributeValue::class, false, false],
    'SignUrl\\SignUrlRequest' => [Requests\SignUrl\SignUrlRequest::class, ['https://example.assetbank.app/assetbank-example/rest/assets/17/content', 0], 'POST', '/sign-url', 'location', Data\SignedUrl::class, true, false],
    'Users\\GetUsersRequest' => [Requests\Users\GetUsersRequest::class, [], 'GET', '/users', 'urls', null, false, false],
    'Users\\CreateUserRequest' => [Requests\Users\CreateUserRequest::class, ['example_user'], 'POST', '/users', 'location', Data\CreatedResource::class, false, false],
    'Users\\GetUserRequest' => [Requests\Users\GetUserRequest::class, [1], 'GET', '/users/1', 'one', Data\User::class, false, false],
    'Users\\UpdateUserRequest' => [Requests\Users\UpdateUserRequest::class, [238, ['forename' => 'x']], 'PUT', '/users/238', 'one', Data\User::class, true, false],
    'Users\\DeleteUserRequest' => [Requests\Users\DeleteUserRequest::class, [238], 'DELETE', '/users/238', 'none', null, false, false],
    'Lightboxes\\GetUserLightboxesRequest' => [Requests\Lightboxes\GetUserLightboxesRequest::class, [1], 'GET', '/users/1/lightboxes', 'list', Data\Lightbox::class, false, false],
    'Legacy\\Lightboxes\\GetLightboxContentsRequest' => [LegacyRequests\Lightboxes\GetLightboxContentsRequest::class, [1, 1], 'GET', '/users/1/lightboxes/1', 'list', Data\Asset::class, false, false],
    'PublishingActions\\LookupPublishingActionRequest' => [Requests\PublishingActions\LookupPublishingActionRequest::class, [2], 'POST', '/publishing-actions', 'one', Data\PublishingAction::class, true, false],
    'PublishingActions\\GetPublishingActionRequest' => [Requests\PublishingActions\GetPublishingActionRequest::class, [1], 'GET', '/publishing-actions/1', 'one', Data\PublishingAction::class, false, false],
    'PublishingActions\\GetPublishingActionLogRequest' => [Requests\PublishingActions\GetPublishingActionLogRequest::class, [2, ['startSequence' => 0]], 'GET', '/publishing-actions/2/log', 'one', Data\PublishingLog::class, false, false],
    'DisplayAttributeGroups\\GetDisplayAttributeGroupsRequest' => [Requests\DisplayAttributeGroups\GetDisplayAttributeGroupsRequest::class, [], 'GET', '/display-attribute-groups', 'urls', null, false, false],
    'DisplayAttributeGroups\\GetDisplayAttributeGroupRequest' => [Requests\DisplayAttributeGroups\GetDisplayAttributeGroupRequest::class, [1], 'GET', '/display-attribute-groups/1', 'one', Data\DisplayAttributeGroup::class, false, false],
    'TempChunkedFiles\\CreateTempChunkedFileRequest' => [Requests\TempChunkedFiles\CreateTempChunkedFileRequest::class, [], 'POST', '/temp-chunked-files', 'location', Data\CreatedResource::class, false, false],
    'TempChunkedFiles\\GetTempChunkedFileRequest' => [Requests\TempChunkedFiles\GetTempChunkedFileRequest::class, ['067e6162-3b6f'], 'GET', '/temp-chunked-files/067e6162-3b6f', 'binary', null, false, false],
    'TempChunkedFiles\\UploadChunkRequest' => [Requests\TempChunkedFiles\UploadChunkRequest::class, ['067e6162-3b6f', 0, 'bytes'], 'PUT', '/temp-chunked-files/067e6162-3b6f/0', 'none', null, true, false],
    'TempChunkedFiles\\DeleteTempChunkedFileRequest' => [Requests\TempChunkedFiles\DeleteTempChunkedFileRequest::class, ['067e6162-3b6f'], 'DELETE', '/temp-chunked-files/067e6162-3b6f', 'none', null, false, false],
    'Legacy\\Checkout\\LookupCheckoutRequest' => [LegacyRequests\Checkout\LookupCheckoutRequest::class, [5], 'POST', '/checkout', 'one', Data\CheckoutStatus::class, true, false],
    'Legacy\\Checkout\\GetCheckoutRequest' => [LegacyRequests\Checkout\GetCheckoutRequest::class, [5], 'GET', '/assets/5/checkout', 'one', Data\CheckoutStatus::class, false, false],
    'Legacy\\Checkout\\UpdateCheckoutRequest' => [LegacyRequests\Checkout\UpdateCheckoutRequest::class, [5, 8], 'PUT', '/assets/5/checkout', 'one', Data\CheckoutStatus::class, true, false],
];
