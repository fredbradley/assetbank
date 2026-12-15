<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A POST that does something to an existing object and answers with no body of its own, such as approving an upload.
 */
abstract class ActionRequest extends AssetBankRequest
{
    protected Method $method = Method::POST;

    protected string $responseShape = self::NONE;
}
