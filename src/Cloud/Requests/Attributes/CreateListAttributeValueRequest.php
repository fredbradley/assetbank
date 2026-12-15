<?php

namespace FredBradley\AssetBank\Cloud\Requests\Attributes;

use FredBradley\AssetBank\Requests\CreateRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Add an allowed value to a list attribute: POST /attributes/{attributeId}/list-attribute-values.
 *
 * Body (JSON):
 *  - value (required): the value; it cannot be empty
 *  - additionalValue: text shown instead of the value on an asset's page
 *
 * Asset Bank answers 201 Created with the new value's URL in the Location header, mapped to a CreatedResource.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 */
class CreateListAttributeValueRequest extends CreateRequest
{
    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    /**
     * @param  int|string  $attributeId  The list attribute's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $attributeId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/attributes/'.Path::segment($this->attributeId).'/list-attribute-values';
    }
}
