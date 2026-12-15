<?php

namespace FredBradley\AssetBank\Requests\Users;

use FredBradley\AssetBank\Requests\DeleteRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * Delete a user: DELETE /users/{userId}.
 *
 * Asset Bank answers 204 No Content.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.3 Resource Summary
 */
class DeleteUserRequest extends DeleteRequest
{
    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     */
    public function __construct(public readonly int|string $userId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId);
    }
}
