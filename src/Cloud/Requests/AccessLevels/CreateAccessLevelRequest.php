<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\CreateRequest;
use JsonSerializable;

/**
 * Create a folder (access level): POST /access-levels.
 *
 * Asset Bank's API calls folders access levels; most Asset Banks show them as "Folders".
 *
 * Body (JSON):
 *  - name (required): the folder's name
 *  - parent: the parent folder's resource URL; leave it out for a top-level folder
 *  - description: its description
 *
 * Asset Bank answers 201 Created with the new folder's URL in the Location header, mapped to a CreatedResource.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class CreateAccessLevelRequest extends CreateRequest
{
    /**
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/access-levels';
    }
}
