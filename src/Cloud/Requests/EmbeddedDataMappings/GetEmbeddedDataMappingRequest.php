<?php

namespace FredBradley\AssetBank\Cloud\Requests\EmbeddedDataMappings;

use FredBradley\AssetBank\Data\EmbeddedDataMapping;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An embedded data mapping: GET /embedded-data-mappings/{mappingId}.
 *
 * Asset Bank answers the mapping, mapped to an EmbeddedDataMapping.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Embedded Data Mappings
 */
class GetEmbeddedDataMappingRequest extends ItemRequest
{
    protected ?string $dto = EmbeddedDataMapping::class;

    /**
     * @param  int|string  $mappingId  The mapping's id.
     */
    public function __construct(public readonly int|string $mappingId) {}

    public function resolveEndpoint(): string
    {
        return '/embedded-data-mappings/'.Path::segment($this->mappingId);
    }
}
