<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A DELETE of one object. Asset Bank answers 204 No Content.
 */
abstract class DeleteRequest extends AssetBankRequest
{
    protected Method $method = Method::DELETE;

    protected string $responseShape = self::NONE;
}
