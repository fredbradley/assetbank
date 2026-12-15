<?php

namespace FredBradley\AssetBank\Legacy\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\CheckoutStatus;
use FredBradley\AssetBank\Legacy\Requests\Checkout\GetCheckoutRequest;
use FredBradley\AssetBank\Legacy\Requests\Checkout\LookupCheckoutRequest;
use FredBradley\AssetBank\Legacy\Requests\Checkout\UpdateCheckoutRequest;
use FredBradley\AssetBank\Resources\BaseResource;

/**
 * Checking assets out to a user while they edit them, and back in, from AssetBank::legacy()->checkout(). The legacy
 * API only: the cloud has no checkout.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.7–8
 */
class CheckoutResource extends BaseResource
{
    /**
     * An asset's checkout, found by the asset's id: POST /checkout {assetId}, which redirects to the asset's checkout
     * resource (followed).
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function lookup(int|string $assetId): CheckoutStatus
    {
        return $this->fetch(new LookupCheckoutRequest($assetId));
    }

    /**
     * Who has an asset checked out (userId 0 when nobody does): GET /assets/{assetId}/checkout.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function status(int|string $assetId): CheckoutStatus
    {
        return $this->fetch(new GetCheckoutRequest($assetId));
    }

    /**
     * Whether anybody has an asset checked out.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function isCheckedOut(int|string $assetId): bool
    {
        return $this->status($assetId)->isCheckedOut();
    }

    /**
     * Check an asset out to a user: PUT /assets/{assetId}/checkout {userId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function checkOut(int|string $assetId, int $userId): CheckoutStatus
    {
        return $this->fetch(new UpdateCheckoutRequest($assetId, $userId));
    }

    /**
     * Check an asset back in: PUT /assets/{assetId}/checkout {userId: 0}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function checkIn(int|string $assetId): CheckoutStatus
    {
        return $this->fetch(new UpdateCheckoutRequest($assetId, 0));
    }
}
