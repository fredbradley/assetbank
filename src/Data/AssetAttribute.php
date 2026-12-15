<?php

namespace FredBradley\AssetBank\Data;

use Carbon\CarbonImmutable;

/**
 * One attribute of an asset, as it is listed in the asset's attributes: the attribute's id, its name (the static name
 * of a system attribute such as "dateAdded", or the label of one you added), its label (the cloud only) and the
 * asset's value for it, as text.
 *
 * Dates come as "dd/mm/yyyy hh:mm:ss" text, as Asset Bank formats them; asDate() reads one.
 */
readonly class AssetAttribute extends Data
{
    /**
     * @param  int|null  $id  The attribute's id.
     * @param  string|null  $name  The attribute's name.
     * @param  mixed  $value  The asset's value, usually text.
     * @param  string|null  $label  The attribute's label (the cloud only).
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $id = null,
        public ?string $name = null,
        public mixed $value = null,
        public ?string $label = null,
        public array $extra = [],
    ) {}

    /**
     * The value as a date, for a date or date/time attribute: dd/mm/yyyy, with or without the time.
     */
    public function asDate(): ?CarbonImmutable
    {
        return static::date($this->value);
    }
}
