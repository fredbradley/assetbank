<?php

namespace FredBradley\AssetBank\Requests;

use Saloon\Enums\Method;

/**
 * A GET of a "base resource" that Asset Bank answers with the resource URLs of everything in it, not the objects
 * themselves: GET /users gives ["…/rest/users/1", "…/rest/users/3", …]. The resources fetch each URL for you when
 * you ask for the objects (->all()).
 */
abstract class UrlListRequest extends AssetBankRequest
{
    protected Method $method = Method::GET;

    protected string $responseShape = self::URLS;

    protected bool $cacheable = true;
}
