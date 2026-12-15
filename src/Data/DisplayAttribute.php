<?php

namespace FredBradley\AssetBank\Data;

/**
 * One attribute of an asset as a search result shows it: its label and the value as displayed (which may hold HTML,
 * such as "16.81MB<br/>7360 x 4912px"). Which attributes a search returns is set in Admin > Attributes > Display
 * Attributes.
 */
readonly class DisplayAttribute extends Data
{
    /**
     * @param  string|null  $label  The attribute's label.
     * @param  string|null  $value  The value as displayed.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $label = null,
        public ?string $value = null,
        public array $extra = [],
    ) {}
}
