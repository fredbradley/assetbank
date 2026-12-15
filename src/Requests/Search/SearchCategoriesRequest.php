<?php

namespace FredBradley\AssetBank\Requests\Search;

use FredBradley\AssetBank\Data\Category;
use FredBradley\AssetBank\Requests\ListRequest;

/**
 * Search the category tree: GET /category-search.
 *
 * The categories that match, each with its descendants, as a tree. Send Accept-Language with an Asset Bank language
 * code for the categories' names in that language.
 *
 * Query parameters:
 *  - parentId: The category to start the tree from.
 *  - userId: Only categories this user may see.
 *  - count: Whether to include how many assets are in each category (heavier on the server).
 *
 * Asset Bank answers a JSON tree of categories, mapped to a Collection of Category.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Category Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.20 Category Search Resource
 */
class SearchCategoriesRequest extends ListRequest
{
    protected ?string $dto = Category::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'categorySearchUrl';

    protected ?string $rootPath = '/category-search';

    /**
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     * @param  string|null  $language  An Asset Bank language code (fr, de…) for names in that language, sent as Accept-Language.
     */
    public function __construct(array $query = [], public readonly ?string $language = null)
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/category-search';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return $this->language !== null && $this->language !== '' ? ['Accept-Language' => $this->language] : [];
    }
}
