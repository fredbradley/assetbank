<?php

namespace FredBradley\AssetBank\Data;

use FredBradley\AssetBank\Support\Url;

/**
 * An uploaded asset waiting for approval (the cloud), from GET /pending-upload-approvals: the asset's URL, and the URL
 * that approves it when POSTed to ($approvals->approve($pending)).
 */
readonly class PendingApproval extends Data
{
    /**
     * @param  string|null  $assetInstanceUrl  The asset's resource URL.
     * @param  string|null  $assetApprovalUrl  POST here to approve it.
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $assetInstanceUrl = null,
        public ?string $assetApprovalUrl = null,
        public array $extra = [],
    ) {}

    /**
     * The asset's id.
     */
    public function assetId(): ?int
    {
        return $this->assetInstanceUrl !== null ? Url::id($this->assetInstanceUrl) : null;
    }
}
