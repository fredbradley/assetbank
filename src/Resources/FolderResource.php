<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\Query\TreeSearch;

/**
 * Folders, which Asset Bank's API calls access levels, from AssetBank::folders() (or accessLevels()).
 *
 * Both APIs can search the folder tree; the cloud's folders() adds listing, creating, changing and deleting them.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.19 Access Level Search Resource
 */
class FolderResource extends BaseResource
{
    /**
     * A search of the folder tree (GET /access-level-search), to narrow and then get():
     * ->tree()->under(12)->withCounts()->get().
     */
    public function tree(): TreeSearch
    {
        return new TreeSearch(TreeSearch::FOLDERS, $this->connector);
    }
}
