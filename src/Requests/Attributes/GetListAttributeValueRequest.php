<?php

namespace FredBradley\AssetBank\Requests\Attributes;

use FredBradley\AssetBank\Data\ListAttributeValue;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * One allowed value of a list attribute: GET /list-attribute-values/{valueId}.
 *
 * Asset Bank answers the value as JSON, mapped to a ListAttributeValue.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.17 List Attribute Value Instance Resource
 */
class GetListAttributeValueRequest extends ItemRequest
{
    protected ?string $dto = ListAttributeValue::class;

    /**
     * @param  int|string  $valueId  The value's id.
     */
    public function __construct(public readonly int|string $valueId) {}

    public function resolveEndpoint(): string
    {
        return '/list-attribute-values/'.Path::segment($this->valueId);
    }
}
