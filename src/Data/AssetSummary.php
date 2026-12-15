<?php

namespace FredBradley\AssetBank\Data;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * An asset as an asset search returns it: a summary read from the search index, not the whole asset. Fetch the whole
 * asset with $assets->get($summary->id) or AssetBank::follow($summary->assetUrl(), Asset::class).
 *
 * The cloud sends everything below; the legacy API sends id, url, thumbnailUrl and displayAttributes.
 */
readonly class AssetSummary extends Data
{
    protected const LISTS = ['displayAttributes' => DisplayAttribute::class];

    /**
     * @param  int|null  $id  The asset's id.
     * @param  string|null  $url  The asset's resource URL (the legacy API).
     * @param  string|null  $fullAssetUrl  The asset's resource URL (the cloud).
     * @param  string|null  $originalFilename  The name the file had when it was uploaded.
     * @param  string|null  $thumbnailUrl  Its thumbnail.
     * @param  string|null  $previewUrl  A larger preview.
     * @param  string|null  $unwatermarkedLargeImageUrl  The largest preview, without a watermark.
     * @param  CarbonImmutable|null  $dateLastModifiedTimestamp  When it was last changed.
     * @param  bool|null  $approved  Whether it has been approved.
     * @param  int|null  $typeId  Its asset type's id.
     * @param  string|null  $typeName  Its asset type's name.
     * @param  string|null  $accessLevelIds  The ids of the folders it is in, comma-separated.
     * @param  Collection<int, DisplayAttribute>|null  $displayAttributes  The attributes search results show, by label.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $id = null,
        public ?string $url = null,
        public ?string $fullAssetUrl = null,
        public ?string $originalFilename = null,
        public ?string $thumbnailUrl = null,
        public ?string $previewUrl = null,
        public ?string $unwatermarkedLargeImageUrl = null,
        public ?CarbonImmutable $dateLastModifiedTimestamp = null,
        public ?bool $approved = null,
        public ?int $typeId = null,
        public ?string $typeName = null,
        public ?string $accessLevelIds = null,
        public ?Collection $displayAttributes = null,
        public array $extra = [],
    ) {}

    /**
     * The asset's resource URL, whichever API sent it.
     */
    public function assetUrl(): ?string
    {
        return $this->fullAssetUrl ?? $this->url;
    }

    /**
     * The ids of the folders (access levels) the asset is in.
     *
     * @return list<int>
     */
    public function folderIds(): array
    {
        return array_values(array_map('intval', array_filter(explode(',', (string) $this->accessLevelIds), fn (string $id) => ctype_digit(trim($id)))));
    }

    /**
     * A display attribute's value, by its label (compared without regard to case).
     *
     * @param  string  $label  The attribute's label.
     */
    public function display(string $label): ?string
    {
        return $this->displayAttributes?->first(fn (DisplayAttribute $item) => strcasecmp((string) $item->label, $label) === 0)?->value;
    }
}
