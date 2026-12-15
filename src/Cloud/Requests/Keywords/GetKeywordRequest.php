<?php

namespace FredBradley\AssetBank\Cloud\Requests\Keywords;

use FredBradley\AssetBank\Data\Keyword;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A keyword: GET /attributes/{attributeId}/keywords/{keywordId}.
 *
 * Its name, its synonyms and, for hierarchical keywords, its parent and children.
 *
 * Asset Bank answers the keyword as JSON, mapped to a Keyword.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 */
class GetKeywordRequest extends ItemRequest
{
    protected ?string $dto = Keyword::class;

    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    /**
     * @param  int|string  $attributeId  The keyword picker attribute's id.
     * @param  int|string  $keywordId  The keyword's id.
     */
    public function __construct(public readonly int|string $attributeId, public readonly int|string $keywordId) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.Path::segment($this->attributeId).'/keywords/'.Path::segment($this->keywordId);
    }
}
