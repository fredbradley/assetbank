<?php

namespace FredBradley\AssetBank\Data;

use Illuminate\Support\Collection;

/**
 * What a publishing action has done since the sequence number asked for, from GET /publishing-actions/{id}/log: the
 * events, and the sequence number to ask from next time, so each call returns only what is new. Sequence numbers are
 * used rather than times so the server's and client's clocks needn't agree.
 */
readonly class PublishingLog extends Data
{
    protected const LISTS = ['events' => PublishingEvent::class];

    /**
     * @param  Collection<int, PublishingEvent>|null  $events  The assets published and unpublished, in order.
     * @param  int|null  $nextStartSequence  The startSequence to send next time (the legacy API's name).
     * @param  int|null  $startSequence  The startSequence to send next time (the cloud's name).
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?Collection $events = null,
        public ?int $nextStartSequence = null,
        public ?int $startSequence = null,
        public array $extra = [],
    ) {}

    /**
     * The startSequence to send next time, whichever name the API used.
     */
    public function next(): ?int
    {
        return $this->nextStartSequence ?? $this->startSequence;
    }
}
