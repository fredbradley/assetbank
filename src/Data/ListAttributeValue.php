<?php

namespace FredBradley\AssetBank\Data;

/**
 * One allowed value of a list attribute (a dropdown, checkbox list or option list), from
 * GET /attributes/{id}/list-attribute-values or GET /list-attribute-values/{id}. The additional value, when there is
 * one, is shown instead of the value on an asset's page (the cloud).
 */
readonly class ListAttributeValue extends Data
{
    /**
     * @param  string|null  $url  The value's resource URL.
     * @param  string|null  $value  The value.
     * @param  string|null  $additionalValue  Text shown instead of the value on an asset's page (the cloud).
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $url = null,
        public ?string $value = null,
        public ?string $additionalValue = null,
        public array $extra = [],
    ) {}

    /**
     * The value's id, from its URL.
     */
    public function id(): ?int
    {
        return $this->urlId();
    }
}
