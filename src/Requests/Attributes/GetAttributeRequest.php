<?php

namespace FredBradley\AssetBank\Requests\Attributes;

use FredBradley\AssetBank\Data\Attribute;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * An attribute: GET /attributes/{attributeId}.
 *
 * Its label, its static name (when it is a system attribute), its type (AttributeType) and, for a list attribute or
 * keyword picker, where its values are.
 *
 * Asset Bank answers the attribute as JSON, mapped to an Attribute.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Attributes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.15 Attribute Instance Resource
 */
class GetAttributeRequest extends ItemRequest
{
    protected ?string $dto = Attribute::class;

    protected ?string $rootKey = 'attributesUrl';

    protected ?string $rootPath = '/attributes';

    /**
     * @param  int|string  $attributeId  The attribute's id.
     */
    public function __construct(public readonly int|string $attributeId) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.Path::segment($this->attributeId);
    }
}
