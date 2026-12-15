<?php

namespace FredBradley\AssetBank\Cloud\Requests\EmbeddedDataMappings;

use FredBradley\AssetBank\Data\EmbeddedDataMapping;
use FredBradley\AssetBank\Requests\ListRequest;

/**
 * Every embedded data mapping: GET /embedded-data-mappings.
 *
 * Asset Bank answers a JSON list of mappings, mapped to a Collection of EmbeddedDataMapping.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Embedded Data Mappings
 */
class GetEmbeddedDataMappingsRequest extends ListRequest
{
    protected ?string $dto = EmbeddedDataMapping::class;

    public function resolveEndpoint(): string
    {
        return '/embedded-data-mappings';
    }
}
