<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A GET for a list of objects, answered as a JSON array: a user's lightboxes, a search's results, a list attribute's
 * values.
 */
abstract class ListRequest extends AssetBankRequest
{
    protected Method $method = Method::GET;

    protected string $responseShape = self::LIST;

    protected bool $cacheable = true;
}
