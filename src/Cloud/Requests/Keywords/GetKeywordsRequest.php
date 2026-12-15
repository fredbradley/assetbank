<?php

namespace FredBradley\AssetBank\Cloud\Requests\Keywords;

use FredBradley\AssetBank\Requests\UrlListRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A keyword picker's keywords: GET /attributes/{attributeId}/keywords.
 *
 * Asset Bank answers a JSON list of the keywords' resource URLs, alphabetically.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 */
class GetKeywordsRequest extends UrlListRequest
{
    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    /**
     * @param  int|string  $attributeId  The keyword picker attribute's id.
     */
    public function __construct(public readonly int|string $attributeId) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.Path::segment($this->attributeId).'/keywords';
    }
}
