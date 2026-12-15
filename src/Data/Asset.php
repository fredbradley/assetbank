<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Enums\AssetKind;
use Illuminate\Support\Collection;

/**
 * An asset: a file in Asset Bank and its metadata, from GET /assets/{id} (and a lightbox's contents).
 *
 * The cloud sends everything below; the legacy API sends url, contentUrl, displayUrl and attributes only.
 *
 * The metadata is in $attributes: a list of AssetAttribute (id, name, value). To change it, change the values and PUT
 * the asset back whole: $assets->update($id, $asset->withAttribute('title', 'An elm tree')). Read-only attributes
 * (original filename, size, dates, "added by") are ignored when sent back.
 */
readonly class Asset extends Data
{
    protected const LISTS = ['attributes' => AssetAttribute::class];

    /**
     * @param  bool|null  $submitted  Whether the asset has been submitted to live; until it is, only its uploader and admins see it. Once true it cannot be set back.
     * @param  bool|null  $approved  Whether the asset has been approved; until it is, only its uploader, admins and approvers see it.
     * @param  string|null  $type  The kind of file: Image, Video, Audio or File (not an asset type).
     * @param  Collection<int, string>|null  $parents  The resource URLs of the asset's parent assets; PUT an empty list to remove them all.
     * @param  string|null  $accessLevelIds  The ids of the folders (access levels) the asset is in, comma-separated.
     * @param  string|null  $url  The asset's resource URL.
     * @param  string|null  $contentUrl  Where its file is downloaded: a redirect to a signed URL on the cloud's file store.
     * @param  string|null  $contentUrlUrl  Where the signed URL of its file is read, rather than redirected to.
     * @param  string|null  $displayUrl  A direct link to its file in Asset Bank, without a redirect.
     * @param  string|null  $thumbnailUrl  Its thumbnail (at most 260×260).
     * @param  string|null  $previewUrl  A larger preview (at most 480×480).
     * @param  string|null  $previewClipUrl  A video's preview clip (at most 1466×1466).
     * @param  string|null  $conversionUrl  Where an on-the-fly converted copy is made.
     * @param  string|null  $unwatermarkedLargeImageUrl  The largest preview, without a watermark (at most 1300×1300).
     * @param  Collection<int, AssetAttribute>|null  $attributes  Its metadata: each attribute's id, name, label and value.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?bool $submitted = null,
        public ?bool $approved = null,
        public ?string $type = null,
        public ?Collection $parents = null,
        public ?string $accessLevelIds = null,
        public ?string $url = null,
        public ?string $contentUrl = null,
        public ?string $contentUrlUrl = null,
        public ?string $displayUrl = null,
        public ?string $thumbnailUrl = null,
        public ?string $previewUrl = null,
        public ?string $previewClipUrl = null,
        public ?string $conversionUrl = null,
        public ?string $unwatermarkedLargeImageUrl = null,
        public ?Collection $attributes = null,
        public array $extra = [],
    ) {}

    /**
     * The asset's id, from its URL.
     */
    public function id(): ?int
    {
        return $this->urlId();
    }

    /**
     * The kind of file, as an enum (Asset Bank sends Image, Video, Audio or File; any case is accepted).
     */
    public function kind(): ?AssetKind
    {
        return $this->type !== null ? AssetKind::tryFrom(ucfirst(strtolower($this->type))) : null;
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
     * One attribute, by its id, its name or its label (names and labels compared without regard to case).
     *
     * @param  int|string  $attribute  The id, name or label.
     */
    public function attribute(int|string $attribute): ?AssetAttribute
    {
        return $this->attributes?->first(fn (AssetAttribute $item) => is_int($attribute)
            ? $item->id === $attribute
            : strcasecmp((string) $item->name, $attribute) === 0 || strcasecmp((string) $item->label, $attribute) === 0);
    }

    /**
     * The asset's value for one attribute, by its id, name or label; null when it has no such attribute.
     *
     * @param  int|string  $attribute  The id, name or label.
     */
    public function value(int|string $attribute): mixed
    {
        return $this->attribute($attribute)?->value;
    }

    /**
     * The asset's title (its "title" or "Title" attribute), if it has one.
     */
    public function title(): ?string
    {
        $title = $this->value('title');

        return is_scalar($title) && (string) $title !== '' ? (string) $title : null;
    }

    /**
     * The name the file had when it was uploaded.
     */
    public function originalFilename(): ?string
    {
        $name = $this->value('originalFilename');

        return is_scalar($name) && (string) $name !== '' ? (string) $name : null;
    }

    /**
     * A copy of the asset with one attribute's value changed (by id, name or label), ready to PUT back.
     *
     * @param  int|string  $attribute  The id, name or label.
     * @param  mixed  $value  The new value.
     *
     * @throws \InvalidArgumentException When the asset has no such attribute.
     */
    public function withAttribute(int|string $attribute, mixed $value): static
    {
        if ($this->attribute($attribute) === null) {
            throw new \InvalidArgumentException('The asset has no attribute "'.$attribute.'".');
        }

        $attributes = $this->attributes?->map(function (AssetAttribute $item) use ($attribute, $value) {
            $matches = is_int($attribute) ? $item->id === $attribute : strcasecmp((string) $item->name, $attribute) === 0 || strcasecmp((string) $item->label, $attribute) === 0;

            return $matches ? $item->with(['value' => $value]) : $item;
        });

        return $this->with(['attributes' => $attributes?->map(fn (AssetAttribute $item) => $item->toArray())->all()]);
    }

    /**
     * A copy of the asset with several attributes' values changed, ready to PUT back.
     *
     * @param  array<int|string, mixed>  $values  Value by attribute id, name or label.
     *
     * @throws \InvalidArgumentException When the asset lacks one of the attributes.
     */
    public function withAttributes(array $values): static
    {
        $asset = $this;

        foreach ($values as $attribute => $value) {
            $asset = $asset->withAttribute($attribute, $value);
        }

        return $asset;
    }
}
