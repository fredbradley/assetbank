<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A GET for one object: an asset, a user, an attribute. Asset Bank answers with the object as JSON.
 */
abstract class ItemRequest extends AssetBankRequest
{
    protected Method $method = Method::GET;

    protected string $responseShape = self::ONE;

    protected bool $cacheable = true;
}
