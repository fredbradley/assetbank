<?php

namespace FredBradley\AssetBank\Cloud\Requests\Categories;

use FredBradley\AssetBank\Data\Category;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A category: GET /categories/{categoryId}.
 *
 * Asset Bank answers the category, with its children, mapped to a Category.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Categories
 */
class GetCategoryRequest extends ItemRequest
{
    protected ?string $dto = Category::class;

    /**
     * @param  int|string  $categoryId  The category's id.
     */
    public function __construct(public readonly int|string $categoryId) {}

    public function resolveEndpoint(): string
    {
        return '/categories/'.Path::segment($this->categoryId);
    }
}
