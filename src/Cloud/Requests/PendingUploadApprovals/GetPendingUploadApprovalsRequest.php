<?php

namespace FredBradley\AssetBank\Cloud\Requests\PendingUploadApprovals;

use FredBradley\AssetBank\Data\PendingApproval;
use FredBradley\AssetBank\Requests\ListRequest;

/**
 * Uploads waiting for approval: GET /pending-upload-approvals.
 *
 * Each unapproved upload's asset URL and the URL that approves it.
 *
 * Query parameters:
 *  - userId: Only uploads this user can approve; without it, those the token's user can (OAuth2), or all of them
 *  (an allow-listed IP).
 *
 * Asset Bank answers a JSON list, mapped to a Collection of PendingApproval.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Pending Upload Approvals
 */
class GetPendingUploadApprovalsRequest extends ListRequest
{
    protected ?string $dto = PendingApproval::class;

    protected bool $cacheable = false;

    /**
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/pending-upload-approvals';
    }
}
