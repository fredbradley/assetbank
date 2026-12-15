<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\Categories\GetCategoriesRequest;
use FredBradley\AssetBank\Cloud\Requests\Categories\GetCategoryRequest;
use FredBradley\AssetBank\Data\Category;
use FredBradley\AssetBank\Resources\CategoryResource as BaseCategoryResource;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Categories on the cloud: everything the shared CategoryResource does, plus listing and fetching categories, from
 * AssetBank::cloud()->categories().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Categories
 */
class CategoryResource extends BaseCategoryResource
{
    /**
     * Every category's resource URL: GET /categories.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetCategoriesRequest);
    }

    /**
     * Every category's id, from GET /categories.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetCategoriesRequest);
    }

    /**
     * Every category, fetched one at a time as the collection is iterated. tree()->flat() gets them all in one request.
     *
     * @return LazyCollection<int, Category>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetCategoriesRequest, Category::class);
    }

    /**
     * A category, with its children: GET /categories/{categoryId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such category.
     */
    public function get(int|string $categoryId): Category
    {
        return $this->fetch(new GetCategoryRequest($categoryId));
    }

    /**
     * As get(), but null when there is no such category.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $categoryId): ?Category
    {
        return $this->fetchOrNull(new GetCategoryRequest($categoryId));
    }
}
