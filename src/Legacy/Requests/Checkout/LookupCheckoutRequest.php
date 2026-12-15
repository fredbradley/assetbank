<?php

namespace FredBradley\AssetBank\Legacy\Requests\Checkout;

use FredBradley\AssetBank\Data\CheckoutStatus;
use FredBradley\AssetBank\Requests\WriteRequest;
use Saloon\Enums\Method;

/**
 * Find an asset's checkout: POST /checkout.
 *
 * POSTing an asset's id finds the resource that checks it in or out: Asset Bank answers 303 See Other to it, which
 * is followed.
 *
 * Body (JSON):
 *  - assetId (required): the asset's id
 *
 * Asset Bank answers the asset's checkout status, mapped to a CheckoutStatus.
 *
 * The legacy API (v1.3.1) only.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.7 Asset Checkout Base Resource
 */
class LookupCheckoutRequest extends WriteRequest
{
    protected Method $method = Method::POST;

    protected ?string $dto = CheckoutStatus::class;

    protected ?string $rootKey = 'checkoutUrl';

    protected ?string $rootPath = '/checkout';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId)
    {
        $this->setBody(['assetId' => (int) $assetId]);
    }

    public function resolveEndpoint(): string
    {
        return '/checkout';
    }
}
