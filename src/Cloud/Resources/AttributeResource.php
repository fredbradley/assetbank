<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\Attributes\CreateListAttributeValueRequest;
use FredBradley\AssetBank\Cloud\Requests\Attributes\DeleteListAttributeValueRequest;
use FredBradley\AssetBank\Cloud\Requests\Keywords\GetKeywordRequest;
use FredBradley\AssetBank\Cloud\Requests\Keywords\GetKeywordsRequest;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Data\Keyword;
use FredBradley\AssetBank\Resources\AttributeResource as BaseAttributeResource;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Attributes on the cloud: everything the shared AttributeResource does, plus adding and removing a list attribute's
 * values and reading a keyword picker's keywords, from AssetBank::cloud()->attributes().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 */
class AttributeResource extends BaseAttributeResource
{
    /**
     * Add an allowed value to a list attribute: POST /attributes/{attributeId}/list-attribute-values.
     *
     * @param  string  $value  The value; it cannot be empty.
     * @param  string|null  $additionalValue  Text shown instead of the value on an asset's page.
     * @return CreatedResource The new value's URL and id.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function addValue(int|string $attributeId, string $value, ?string $additionalValue = null): CreatedResource
    {
        return $this->fetch(new CreateListAttributeValueRequest($attributeId, array_filter([
            'value' => $value,
            'additionalValue' => $additionalValue,
        ], fn (?string $item) => $item !== null)));
    }

    /**
     * Remove an allowed value from a list attribute: DELETE /list-attribute-values/{valueId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function deleteValue(int|string $valueId): bool
    {
        return $this->perform(new DeleteListAttributeValueRequest($valueId));
    }

    /**
     * A keyword picker's keywords' resource URLs, alphabetically: GET /attributes/{attributeId}/keywords.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function keywordUrls(int|string $attributeId): Collection
    {
        return $this->urlsOf(new GetKeywordsRequest($attributeId));
    }

    /**
     * A keyword picker's keywords, fetched one at a time as the collection is iterated.
     *
     * @return LazyCollection<int, Keyword>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function keywords(int|string $attributeId): LazyCollection
    {
        return $this->each(new GetKeywordsRequest($attributeId), Keyword::class);
    }

    /**
     * A keyword, with its synonyms, parent and children: GET /attributes/{attributeId}/keywords/{keywordId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function keyword(int|string $attributeId, int|string $keywordId): Keyword
    {
        return $this->fetch(new GetKeywordRequest($attributeId, $keywordId));
    }
}
