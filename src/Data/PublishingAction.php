<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * A publishing action: a rule that publishes assets' files somewhere (a lightbox's template, a folder), from
 * /publishing-actions. Its log lists the assets it has published and unpublished.
 */
readonly class PublishingAction extends Data
{
    /**
     * @param  string|null  $name  The action's name (the cloud).
     * @param  string|null  $logUrl  Where its log is.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $name = null,
        public ?string $logUrl = null,
        public array $extra = [],
    ) {}

    /**
     * The action's id, from its log URL (…/publishing-actions/2/log).
     */
    public function id(): ?int
    {
        if ($this->logUrl === null || ! preg_match('#/publishing-actions/(\d+)/log#', $this->logUrl, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }
}
