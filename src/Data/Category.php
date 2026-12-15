<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;
use Illuminate\Support\Collection;

/**
 * A category: a descriptive grouping of assets, unlike folders, which decide who may see them. The cloud's
 * GET /categories/{id}, and a node of the tree a category search returns (both APIs).
 */
readonly class Category extends Data
{
    protected const LISTS = ['children' => Category::class];

    /**
     * @param  string|null  $url  The category's resource URL (the cloud).
     * @param  int|null  $id  The category's id.
     * @param  string|null  $name  Its name (translated when a search was asked for another language).
     * @param  string|null  $description  Its description, which may hold HTML.
     * @param  string|null  $parent  Its parent's resource URL; null at the top level (the cloud).
     * @param  Collection<int, Category>|null  $children  Its child categories.
     * @param  int|null  $count  How many assets are in it, when asked for.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?int $id = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $parent = null,
        public ?Collection $children = null,
        public ?int $count = null,
        public array $extra = [],
    ) {}

    /**
     * The parent category's id, from its URL; null at the top level.
     */
    public function parentId(): ?int
    {
        return $this->parent !== null ? Url::id($this->parent) : null;
    }

    /**
     * The category and every category below it, depth first.
     *
     * @return Collection<int, Category>
     */
    public function flatten(): Collection
    {
        return collect([$this])->merge(($this->children ?? collect())->flatMap(fn (Category $child) => $child->flatten()))->values();
    }
}
