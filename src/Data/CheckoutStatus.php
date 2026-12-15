<?php

namespace FredBradley\AssetBank\Data;

/**
 * Whether an asset is checked out, and to whom (the legacy API), from GET /assets/{id}/checkout: the id of the user who
 * has it, or 0 (or less) when nobody does.
 */
readonly class CheckoutStatus extends Data
{
    /**
     * @param  int|null  $userId  The id of the user who has the asset checked out; 0 or less when nobody does.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?int $userId = null,
        public array $extra = [],
    ) {}

    /**
     * Whether somebody has the asset checked out.
     */
    public function isCheckedOut(): bool
    {
        return $this->userId !== null && $this->userId > 0;
    }
}
