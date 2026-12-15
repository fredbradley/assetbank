<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\Query\TreeSearch;

/**
 * Categories: the descriptive tree assets can be filed in alongside their folders, from AssetBank::categories().
 *
 * Both APIs can search the category tree; the cloud's categories() adds listing and fetching them.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Categories, Category Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.20 Category Search Resource
 */
class CategoryResource extends BaseResource
{
    /**
     * A search of the category tree (GET /category-search), to narrow and then get():
     * ->tree()->visibleTo(8)->get().
     */
    public function tree(): TreeSearch
    {
        return new TreeSearch(TreeSearch::CATEGORIES, $this->connector);
    }
}
