<?php

namespace FredBradley\AssetBank\Requests\Attributes;

use FredBradley\AssetBank\Data\ListAttributeValue;
use FredBradley\AssetBank\Requests\ListRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A list attribute's allowed values: GET /attributes/{attributeId}/list-attribute-values.
 *
 * The values a dropdown, checkbox list or option list attribute allows.
 *
 * Asset Bank answers a JSON list of values, mapped to a Collection of ListAttributeValue.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.16 List Attribute Values Base Resource
 */
class GetListAttributeValuesRequest extends ListRequest
{
    protected ?string $dto = ListAttributeValue::class;

    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    /**
     * @param  int|string  $attributeId  The list attribute's id.
     */
    public function __construct(public readonly int|string $attributeId) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.Path::segment($this->attributeId).'/list-attribute-values';
    }
}
