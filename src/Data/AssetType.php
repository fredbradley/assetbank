<?php

namespace FredBradley\AssetBank\Data;

use Illuminate\Support\Collection;

/**
 * An asset type (the cloud): a kind of asset with its own attributes and allowed files, from GET /asset-types/{id}.
 * When asset types are on, creating an asset needs one.
 */
readonly class AssetType extends Data
{
    protected const LISTS = ['allowableAttributes' => AssetTypeAttribute::class];

    /**
     * @param  string|null  $url  The asset type's resource URL.
     * @param  int|null  $id  Its id.
     * @param  string|null  $name  Its name.
     * @param  array<mixed>|null  $allowableMediaTypes  The kinds of file it allows: File, Image, Video, Audio.
     * @param  string|null  $includedFileFormats  The file formats it allows, if limited.
     * @param  string|null  $excludedFileFormats  The file formats it refuses.
     * @param  Collection<int, AssetTypeAttribute>|null  $allowableAttributes  The attributes it has.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?int $id = null,
        public ?string $name = null,
        public ?array $allowableMediaTypes = null,
        public ?string $includedFileFormats = null,
        public ?string $excludedFileFormats = null,
        public ?Collection $allowableAttributes = null,
        public array $extra = [],
    ) {}
}
