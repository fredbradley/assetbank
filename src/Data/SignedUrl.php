<?php

namespace FredBradley\AssetBank\Data;

/**
 * A signed copy of an API URL from POST /sign-url: it can be handed to a third party (a browser, another system) and
 * used without any other authentication until it expires. Asset Bank appends a timestamp and key to the query string.
 */
readonly class SignedUrl extends Data
{
    /**
     * @param  string|null  $url  The signed URL.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public array $extra = [],
    ) {}
}
