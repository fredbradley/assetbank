<?php

namespace FredBradley\AssetBank\Cloud\Requests\AuthenticatedUser;

use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Requests\ItemRequest;

/**
 * The user the request acts as: GET /authenticated-user.
 *
 * The user whose token the request carries (OAuth2), or the application user (an allow-listed IP).
 *
 * Asset Bank answers the user, mapped to a User.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Authenticated User
 */
class GetAuthenticatedUserRequest extends ItemRequest
{
    protected ?string $dto = User::class;

    protected bool $cacheable = false;

    public function resolveEndpoint(): string
    {
        return '/authenticated-user';
    }
}
