<?php

namespace FredBradley\AssetBank\Data;

use Illuminate\Support\Collection;

/**
 * A keyword of a keyword picker attribute (the cloud), from GET /attributes/{id}/keywords/{keywordId}. Keywords can be
 * hierarchical: parent and children are resource URLs.
 */
readonly class Keyword extends Data
{
    /**
     * @param  string|null  $url  The keyword's resource URL.
     * @param  int|null  $id  Its id.
     * @param  string|null  $name  The keyword.
     * @param  mixed  $synonyms  Its synonyms, if any.
     * @param  string|null  $parent  Its parent keyword's URL.
     * @param  Collection<int, string>|null  $children  Its child keywords' URLs.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?int $id = null,
        public ?string $name = null,
        public mixed $synonyms = null,
        public ?string $parent = null,
        public ?Collection $children = null,
        public array $extra = [],
    ) {}
}
