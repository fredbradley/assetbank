<?php

namespace FredBradley\AssetBank\Legacy\Requests\Checkout;

use FredBradley\AssetBank\Data\CheckoutStatus;
use FredBradley\AssetBank\Requests\WriteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Check an asset out, or in: PUT /assets/{assetId}/checkout.
 *
 * Body (JSON):
 *  - userId (required): the user to check it out to; 0 checks it in
 *
 * Asset Bank answers the new checkout status, mapped to a CheckoutStatus.
 *
 * The legacy API (v1.3.1) only.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.8 Asset Checkout Resource
 */
class UpdateCheckoutRequest extends WriteRequest
{
    protected ?string $dto = CheckoutStatus::class;

    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     * @param  int  $userId  The user to check the asset out to; 0 checks it in.
     */
    public function __construct(public readonly int|string $assetId, public readonly int $userId)
    {
        $this->setBody(['userId' => $userId]);
    }

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/checkout';
    }
}
