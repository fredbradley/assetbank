<?php

namespace FredBradley\AssetBank\Requests\Users;

use FredBradley\AssetBank\Requests\UrlListRequest;

/**
 * Every user: GET /users.
 *
 * Asset Bank answers a JSON list of the users' resource URLs.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.22 Users Base Resource
 */
class GetUsersRequest extends UrlListRequest
{
    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    public function resolveEndpoint(): string
    {
        return '/users';
    }
}
