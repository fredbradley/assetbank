<?php

namespace FredBradley\AssetBank\Legacy\Requests\Checkout;

use FredBradley\AssetBank\Data\CheckoutStatus;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Who has an asset checked out: GET /assets/{assetId}/checkout.
 *
 * Asset Bank answers the id of the user who has it, or 0 when nobody does, mapped to a CheckoutStatus.
 *
 * The legacy API (v1.3.1) only.
 *
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.7 Asset Checkout Resource
 */
class GetCheckoutRequest extends ItemRequest
{
    protected ?string $dto = CheckoutStatus::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'assetsUrl';

    protected ?string $rootPath = '/assets';

    /**
     * @param  int|string  $assetId  The asset's id.
     */
    public function __construct(public readonly int|string $assetId) {}

    public function resolveEndpoint(): string
    {
        return '/assets/'.Path::segment($this->assetId).'/checkout';
    }
}
