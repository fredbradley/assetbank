<?php

namespace FredBradley\AssetBank\Cloud\Requests\Attributes;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Remove an allowed value from a list attribute: DELETE /list-attribute-values/{valueId}.
 *
 * Asset Bank answers 204 No Content.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 */
class DeleteListAttributeValueRequest extends DeleteRequest
{
    /**
     * @param  int|string  $valueId  The value's id.
     */
    public function __construct(public readonly int|string $valueId) {}

    public function resolveEndpoint(): string
    {
        return '/list-attribute-values/'.Path::segment($this->valueId);
    }
}
