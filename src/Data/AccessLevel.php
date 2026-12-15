<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;
use Illuminate\Support\Collection;

/**
 * A folder, which Asset Bank's API calls an access level (permission category): the cloud's GET /access-levels/{id},
 * and a node of the folder tree an access level search returns (both APIs).
 *
 * Most of the fields come from the cloud's instance resource; a search returns id, name and children, with count when
 * asked for, and the cloud adds parent. Folders hold assets and decide who may see them; every asset is in at least
 * one.
 */
readonly class AccessLevel extends Data
{
    protected const LISTS = ['children' => AccessLevel::class];

    /**
     * @param  string|null  $url  The folder's resource URL (the cloud).
     * @param  int|null  $id  The folder's id.
     * @param  string|null  $name  Its name (translated when a search was asked for another language).
     * @param  string|null  $description  Its description.
     * @param  string|null  $parent  Its parent folder's resource URL; null at the top level.
     * @param  string|null  $imageUrl  Where its image is.
     * @param  bool|null  $isAlwaysAssignable  Whether assets can always be put in it.
     * @param  bool|null  $hasPermissions  Whether it has permissions of its own (not inherited).
     * @param  bool|null  $isSelectedOnLoad  Whether it is selected by default when uploading.
     * @param  bool|null  $isBrowsable  Whether it is shown when browsing.
     * @param  bool|null  $showPromotedItems  Whether it shows promoted assets.
     * @param  bool|null  $showRecentItems  Whether it shows recent assets.
     * @param  Collection<int, AccessLevel>|null  $children  Its child folders.
     * @param  int|null  $count  How many assets are in it, when asked for.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?int $id = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $parent = null,
        public ?string $imageUrl = null,
        public ?bool $isAlwaysAssignable = null,
        public ?bool $hasPermissions = null,
        public ?bool $isSelectedOnLoad = null,
        public ?bool $isBrowsable = null,
        public ?bool $showPromotedItems = null,
        public ?bool $showRecentItems = null,
        public ?Collection $children = null,
        public ?int $count = null,
        public array $extra = [],
    ) {}

    /**
     * The parent folder's id, from its URL; null at the top level.
     */
    public function parentId(): ?int
    {
        return $this->parent !== null ? Url::id($this->parent) : null;
    }

    /**
     * The folder and every folder below it, depth first.
     *
     * @return Collection<int, AccessLevel>
     */
    public function flatten(): Collection
    {
        return collect([$this])->merge(($this->children ?? collect())->flatMap(fn (AccessLevel $child) => $child->flatten()))->values();
    }
}
