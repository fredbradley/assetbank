<?php

namespace FredBradley\AssetBank\Requests\DisplayAttributeGroups;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every display attribute group: GET /display-attribute-groups.
 *
 * Asset Bank answers a JSON list of the groups' resource URLs.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Display Attribute Group
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.31 Display Attribute Group Base Resource
 */
class GetDisplayAttributeGroupsRequest extends UrlListRequest
{
    protected ?string $rootKey = 'displayAttributeGroupUrl';

    protected ?string $rootPath = '/display-attribute-groups';

    public function resolveEndpoint(): string
    {
        return '/display-attribute-groups';
    }
}
