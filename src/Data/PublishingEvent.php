<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Enums\PublishingEventType;

/**
 * One entry in a publishing action's log: an asset whose file was published or unpublished.
 */
readonly class PublishingEvent extends Data
{
    /**
     * @param  int|null  $assetId  The asset's id.
     * @param  PublishingEventType|null  $type  PUBLISH or UNPUBLISH.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $assetId = null,
        public ?PublishingEventType $type = null,
        public array $extra = [],
    ) {}
}
