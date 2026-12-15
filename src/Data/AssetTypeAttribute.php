<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * One attribute an asset type allows, and how it behaves when an asset of the type is added.
 */
readonly class AssetTypeAttribute extends Data
{
    /**
     * @param  string|null  $attributeUrl  The attribute's resource URL.
     * @param  bool|null  $visibleOnAdd  Whether it is shown when an asset is added.
     * @param  mixed  $valueIfNotVisible  The value it gets when it is not shown.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $attributeUrl = null,
        public ?bool $visibleOnAdd = null,
        public mixed $valueIfNotVisible = null,
        public array $extra = [],
    ) {}

    /**
     * The attribute's id.
     */
    public function attributeId(): ?int
    {
        return $this->attributeUrl !== null ? Url::id($this->attributeUrl) : null;
    }
}
