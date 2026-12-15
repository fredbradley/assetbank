<?php

namespace FredBradley\AssetBank\Requests\DisplayAttributeGroups;

use FredBradley\AssetBank\Data\DisplayAttributeGroup;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A display attribute group: GET /display-attribute-groups/{groupId}.
 *
 * Asset Bank answers the group's name and attributes, mapped to a DisplayAttributeGroup.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Display Attribute Group
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.31 Display Attribute Group Instance Resource
 */
class GetDisplayAttributeGroupRequest extends ItemRequest
{
    protected ?string $dto = DisplayAttributeGroup::class;

    protected ?string $rootKey = 'displayAttributeGroupUrl';

    protected ?string $rootPath = '/display-attribute-groups';

    /**
     * @param  int|string  $groupId  The group's id.
     */
    public function __construct(public readonly int|string $groupId) {}

    public function resolveEndpoint(): string
    {
        return '/display-attribute-groups/'.Path::segment($this->groupId);
    }
}
