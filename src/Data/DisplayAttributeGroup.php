<?php

namespace FredBradley\AssetBank\Data;

use Illuminate\Support\Collection;

/**
 * A display attribute group: the attributes shown together in one place of the front end (search results, the asset
 * page…), from GET /display-attribute-groups/{id}.
 */
readonly class DisplayAttributeGroup extends Data
{
    protected const LISTS = ['attributes' => Attribute::class];

    /**
     * @param  string|null  $url  The group's resource URL.
     * @param  int|null  $id  Its id (the cloud).
     * @param  string|null  $name  Its name, as in "Search Result" or "View / Edit".
     * @param  int|null  $displayAreaId  Where it is shown (the cloud).
     * @param  int|null  $entityId  The asset type it is for, or 0 for all (the cloud).
     * @param  Collection<int, Attribute>|null  $attributes  Its attributes, in order.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?int $id = null,
        public ?string $name = null,
        public ?int $displayAreaId = null,
        public ?int $entityId = null,
        public ?Collection $attributes = null,
        public array $extra = [],
    ) {}

    /**
     * The group's id: as sent, or from its URL.
     */
    public function groupId(): ?int
    {
        return $this->id ?? $this->urlId();
    }
}
