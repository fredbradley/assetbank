<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\EmbeddedDataMappings\GetEmbeddedDataMappingRequest;
use FredBradley\AssetBank\Cloud\Requests\EmbeddedDataMappings\GetEmbeddedDataMappingsRequest;
use FredBradley\AssetBank\Data\EmbeddedDataMapping;
use FredBradley\AssetBank\Resources\BaseResource;
use Illuminate\Support\Collection;

/**
 * Embedded data mappings: which of a file's embedded metadata fields (EXIF, IPTC, XMP) fill which attributes when it
 * is uploaded, from AssetBank::cloud()->embeddedDataMappings().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Embedded Data Mappings
 */
class EmbeddedDataMappingResource extends BaseResource
{
    /**
     * Every mapping: GET /embedded-data-mappings.
     *
     * @return Collection<int, EmbeddedDataMapping>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): Collection
    {
        return $this->fetch(new GetEmbeddedDataMappingsRequest);
    }

    /**
     * A mapping: GET /embedded-data-mappings/{mappingId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such mapping.
     */
    public function get(int|string $mappingId): EmbeddedDataMapping
    {
        return $this->fetch(new GetEmbeddedDataMappingRequest($mappingId));
    }

    /**
     * As get(), but null when there is no such mapping.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $mappingId): ?EmbeddedDataMapping
    {
        return $this->fetchOrNull(new GetEmbeddedDataMappingRequest($mappingId));
    }
}
