<?php

namespace FredBradley\AssetBank\Requests\Users;

use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Requests\WriteRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Change a user: PUT /users/{userId}.
 *
 * GET the user, change what you need and PUT them back whole: their personal details, and the groups they are in
 * (groupIds).
 *
 * Body (JSON):
 *  - username, forename, surname, emailAddress: their details
 *  - groupIds: the ids of the groups they are in
 *  - isAdmin, isOrgUnitAdmin: whether they administer Asset Bank or an organisational unit (the cloud)
 *
 * Asset Bank answers the user as stored, mapped to a User.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.23 User Instance Resource
 */
class UpdateUserRequest extends WriteRequest
{
    protected ?string $dto = User::class;

    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $userId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId);
    }
}
