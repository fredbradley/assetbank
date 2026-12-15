<?php

namespace FredBradley\AssetBank\Requests\Users;

use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A user: GET /users/{userId}.
 *
 * Asset Bank answers the user as JSON, mapped to a User.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.23 User Instance Resource
 */
class GetUserRequest extends ItemRequest
{
    protected ?string $dto = User::class;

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
