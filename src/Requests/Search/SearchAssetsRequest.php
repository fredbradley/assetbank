<?php

namespace FredBradley\AssetBank\Requests\Search;

use FredBradley\AssetBank\Data\AssetSummary;
use FredBradley\AssetBank\Requests\ListRequest;
use Saloon\PaginationPlugin\Contracts\Paginatable;

/**
 * Search assets: GET /asset-search.
 *
 * A wrapper around the front end's search, so its parameters are much the same and more likely to change than the
 * rest of the API. Pass at least one: with none the behaviour is undefined (a 500, say). Use the AssetSearch
 * builder (AssetBank::assets()->search()) to write them.
 *
 * Results are paged, 100 to a page by default; page counts from 0. Each result is a summary from the search index,
 * with the attributes set in Admin > Attributes > Display Attributes > Searching; fetch an asset for the whole of
 * it.
 *
 * Query parameters:
 *  - keywords: Words to search for.
 *  - attribute_{id}: A value to find in the attribute with that id.
 *  - dateAddedLower, dateAddedUpper: When the asset was added, between (ISO 8601 on the cloud).
 *  - dateModLower, dateModUpper: When it was last changed, between.
 *  - dateDownloadedLower, dateDownloadedUpper: When it was last downloaded, between.
 *  - assetIds: An id, or a range such as 1-10.
 *  - assetTypeId: Its asset type's id (the cloud).
 *  - filename: Its file name.
 *  - orientation: 0 any, 1 landscape, 2 portrait, 3 square.
 *  - descriptiveCategoryForm.categoryIds: Category ids it is in, comma-separated.
 *  - permissionCategoryForm.categoryIds: Folder (access level) ids it is in, comma-separated.
 *  - includeImplicitCategoryMembers: Whether assets in subcategories count.
 *  - promoted: true, false or both.
 *  - approvalStatuses: Which approval statuses to include (the cloud).
 *  - unsubmitted: Whether to include unsubmitted assets (the cloud).
 *  - userId or username: Only what this user may see.
 *  - parentIds: The children of these parent assets (the cloud).
 *  - attributeQueryConjunction: AND or OR between attribute searches (the cloud).
 *  - sortAttributeId, sortDescending: Sort by this attribute, descending or not (the cloud).
 *  - page, pageSize: Which page (from 0) and how many to a page (100 by default).
 *
 * Asset Bank answers a JSON list of results, mapped to a Collection of AssetSummary.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.27 Asset Search Resource
 */
class SearchAssetsRequest extends ListRequest implements Paginatable
{
    protected ?string $dto = AssetSummary::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'assetSearchUrl';

    protected ?string $rootPath = '/asset-search';

    /**
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/asset-search';
    }
}
