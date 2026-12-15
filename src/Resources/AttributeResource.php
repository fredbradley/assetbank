<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\Attribute;
use FredBradley\AssetBank\Data\ListAttributeValue;
use FredBradley\AssetBank\Requests\Attributes\GetAttributeRequest;
use FredBradley\AssetBank\Requests\Attributes\GetAttributesRequest;
use FredBradley\AssetBank\Requests\Attributes\GetListAttributeValueRequest;
use FredBradley\AssetBank\Requests\Attributes\GetListAttributeValuesRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Attributes: the fields an asset's metadata is made of (title, description, keywords, dates, dropdowns…), and the
 * values a list attribute allows, from AssetBank::attributes().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.14–17
 */
class AttributeResource extends BaseResource
{
    /**
     * Every attribute's resource URL: GET /attributes.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetAttributesRequest);
    }

    /**
     * Every attribute's id, from GET /attributes.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetAttributesRequest);
    }

    /**
     * Every attribute, fetched one at a time as the collection is iterated: GET /attributes, then each URL.
     *
     * @return LazyCollection<int, Attribute>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetAttributesRequest, Attribute::class);
    }

    /**
     * An attribute: GET /attributes/{attributeId}. Its label, static name, type and, for a list attribute or keyword
     * picker, where its values are.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such attribute.
     */
    public function get(int|string $attributeId): Attribute
    {
        return $this->fetch(new GetAttributeRequest($attributeId));
    }

    /**
     * As get(), but null when there is no such attribute.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $attributeId): ?Attribute
    {
        return $this->fetchOrNull(new GetAttributeRequest($attributeId));
    }

    /**
     * The values a list attribute (dropdown, checkbox list, option list) allows: GET
     * /attributes/{attributeId}/list-attribute-values.
     *
     * @return Collection<int, ListAttributeValue>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function values(int|string $attributeId): Collection
    {
        return $this->fetch(new GetListAttributeValuesRequest($attributeId));
    }

    /**
     * One allowed value of a list attribute: GET /list-attribute-values/{valueId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such value.
     */
    public function value(int|string $valueId): ListAttributeValue
    {
        return $this->fetch(new GetListAttributeValueRequest($valueId));
    }
}
