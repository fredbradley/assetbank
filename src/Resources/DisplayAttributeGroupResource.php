<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\DisplayAttributeGroup;
use FredBradley\AssetBank\Requests\DisplayAttributeGroups\GetDisplayAttributeGroupRequest;
use FredBradley\AssetBank\Requests\DisplayAttributeGroups\GetDisplayAttributeGroupsRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Display attribute groups: the sets of attributes the front end shows together on an asset's page, from
 * AssetBank::displayAttributeGroups().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Display Attribute Group
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.31
 */
class DisplayAttributeGroupResource extends BaseResource
{
    /**
     * Every group's resource URL: GET /display-attribute-groups.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetDisplayAttributeGroupsRequest);
    }

    /**
     * Every group's id, from GET /display-attribute-groups.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetDisplayAttributeGroupsRequest);
    }

    /**
     * Every group, fetched one at a time as the collection is iterated.
     *
     * @return LazyCollection<int, DisplayAttributeGroup>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetDisplayAttributeGroupsRequest, DisplayAttributeGroup::class);
    }

    /**
     * A group, with its attributes: GET /display-attribute-groups/{groupId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such group.
     */
    public function get(int|string $groupId): DisplayAttributeGroup
    {
        return $this->fetch(new GetDisplayAttributeGroupRequest($groupId));
    }

    /**
     * As get(), but null when there is no such group.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $groupId): ?DisplayAttributeGroup
    {
        return $this->fetchOrNull(new GetDisplayAttributeGroupRequest($groupId));
    }
}
