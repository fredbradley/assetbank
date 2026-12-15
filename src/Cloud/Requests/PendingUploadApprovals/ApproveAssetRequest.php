<?php

namespace FredBradley\AssetBank\Cloud\Requests\PendingUploadApprovals;

use FredBradley\AssetBank\Requests\ActionRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Approve an upload: POST /assets/{assetId}/approve.
 *
 * POSTing to an unapproved upload's approval URL (assetApprovalUrl) approves it.
 *
 * Asset Bank answers a success status with no body.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Pending Upload Approvals
 */
class ApproveAssetRequest extends ActionRequest
{
    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/approve';
    }
}
