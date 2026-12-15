<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * A user's lightbox (a named collection of assets), from GET /users/{id}/lightboxes or GET
 * /users/{id}/lightboxes/{lightboxId}.
 *
 * The legacy API sends name, size, lightboxContentsUrl and lightboxPublicUrl; the cloud adds id, description and
 * lightboxInstanceUrl.
 */
readonly class Lightbox extends Data
{
    /**
     * @param  int|null  $id  The lightbox's id (the cloud).
     * @param  string|null  $name  Its name.
     * @param  int|null  $size  How many assets are in it.
     * @param  string|null  $description  Its description (the cloud).
     * @param  string|null  $lightboxContentsUrl  Where its assets are listed.
     * @param  string|null  $lightboxInstanceUrl  Its own resource URL (the cloud).
     * @param  string|null  $lightboxPublicUrl  Its public link, when it has been shared.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public ?int $size = null,
        public ?string $description = null,
        public ?string $lightboxContentsUrl = null,
        public ?string $lightboxInstanceUrl = null,
        public ?string $lightboxPublicUrl = null,
        public array $extra = [],
    ) {}

    /**
     * The lightbox's id: as sent (the cloud), or from its contents URL (the legacy API, whose contents URL is the
     * lightbox's own: …/users/1/lightboxes/30).
     */
    public function lightboxId(): ?int
    {
        if ($this->id !== null) {
            return $this->id;
        }

        if ($this->lightboxInstanceUrl !== null) {
            return Url::id($this->lightboxInstanceUrl);
        }

        if ($this->lightboxContentsUrl !== null && preg_match('#/lightboxes/(\d+)#', $this->lightboxContentsUrl, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
