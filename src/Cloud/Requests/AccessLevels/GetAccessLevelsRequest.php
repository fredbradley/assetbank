<?php

namespace FredBradley\AssetBank\Cloud\Requests\AccessLevels;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every folder (access level): GET /access-levels.
 *
 * Asset Bank's API calls folders access levels; most Asset Banks show them as "Folders".
 *
 * Asset Bank answers a JSON list of the folders' resource URLs.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 */
class GetAccessLevelsRequest extends UrlListRequest
{
    public function resolveEndpoint(): string
    {
        return '/access-levels';
    }
}
