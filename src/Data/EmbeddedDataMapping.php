<?php

namespace FredBradley\AssetBank\Data;

/**
 * An embedded data mapping (the cloud): which embedded metadata tag (EXIF, IPTC, XMP…) is read into, or written from,
 * which attribute, from GET /embedded-data-mappings.
 */
readonly class EmbeddedDataMapping extends Data
{
    /**
     * @param  string|null  $url  The mapping's resource URL.
     * @param  string|null  $type  The kind of embedded data: EXIF, IPTC, XMP, [Other], [System]…
     * @param  string|null  $displayName  The tag's display name.
     * @param  string|null  $tagName  The tag's name.
     * @param  string|null  $mappingDirection  Which way values go: Upload, Download or both.
     * @param  string|null  $attributeUrl  The attribute's resource URL.
     * @param  string|null  $attributeLabel  The attribute's label.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?string $type = null,
        public ?string $displayName = null,
        public ?string $tagName = null,
        public ?string $mappingDirection = null,
        public ?string $attributeUrl = null,
        public ?string $attributeLabel = null,
        public array $extra = [],
    ) {}

    /**
     * The mapping's id, from its URL.
     */
    public function id(): ?int
    {
        return $this->urlId();
    }
}
