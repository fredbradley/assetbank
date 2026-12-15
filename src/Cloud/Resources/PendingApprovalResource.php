<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\PendingUploadApprovals\ApproveAssetRequest;
use FredBradley\AssetBank\Cloud\Requests\PendingUploadApprovals\GetPendingUploadApprovalsRequest;
use FredBradley\AssetBank\Data\PendingApproval;
use FredBradley\AssetBank\Resources\BaseResource;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Uploads waiting for approval, and approving them, from AssetBank::cloud()->pendingApprovals().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Pending Upload Approvals
 */
class PendingApprovalResource extends BaseResource
{
    /**
     * Uploads waiting for approval: GET /pending-upload-approvals.
     *
     * @param  int|null  $userId  Only those this user can approve; without it, those the token's user can (OAuth2), or all of them (an allow-listed IP).
     * @return Collection<int, PendingApproval>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(?int $userId = null): Collection
    {
        return $this->fetch(new GetPendingUploadApprovalsRequest(['userId' => $userId]));
    }

    /**
     * Approve an upload: POST /assets/{assetId}/approve.
     *
     * @param  int|string|PendingApproval  $asset  The asset's id, or the pending approval from all().
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws InvalidArgumentException When a pending approval has no asset id.
     */
    public function approve(int|string|PendingApproval $asset): bool
    {
        $assetId = $asset instanceof PendingApproval
            ? ($asset->assetId() ?? throw new InvalidArgumentException('The pending approval has no asset URL to approve.'))
            : $asset;

        return $this->perform(new ApproveAssetRequest($assetId));
    }
}
