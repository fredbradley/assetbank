<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * One asset in a lightbox, from GET /users/{id}/lightboxes/{lightboxId}/contents/{assetId} (the cloud): links to the
 * asset and the lightbox.
 */
readonly class LightboxItem extends Data
{
    /**
     * @param  string|null  $assetInstanceUrl  The asset's resource URL.
     * @param  string|null  $lightboxInstanceUrl  The lightbox's resource URL.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $assetInstanceUrl = null,
        public ?string $lightboxInstanceUrl = null,
        public array $extra = [],
    ) {}

    /**
     * The asset's id.
     */
    public function assetId(): ?int
    {
        return $this->assetInstanceUrl !== null ? Url::id($this->assetInstanceUrl) : null;
    }
}
