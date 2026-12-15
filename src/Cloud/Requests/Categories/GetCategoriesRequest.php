<?php

namespace FredBradley\AssetBank\Cloud\Requests\Categories;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every category: GET /categories.
 *
 * Asset Bank answers a JSON list of the categories' resource URLs.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Categories
 */
class GetCategoriesRequest extends UrlListRequest
{
    public function resolveEndpoint(): string
    {
        return '/categories';
    }
}
