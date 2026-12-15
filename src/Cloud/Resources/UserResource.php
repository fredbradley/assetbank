<?php

namespace FredBradley\AssetBank\Cloud\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Cloud\Requests\AuthenticatedUser\GetAuthenticatedUserRequest;
use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Resources\UserResource as BaseUserResource;

/**
 * Users on the cloud: everything the shared UserResource does, plus the user a request acts as, from
 * AssetBank::cloud()->users().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users, Authenticated User
 */
class UserResource extends BaseUserResource
{
    /**
     * The user requests act as: the token's user (OAuth2), or the application user (an allow-listed IP): GET
     * /authenticated-user.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function me(): User
    {
        return $this->fetch(new GetAuthenticatedUserRequest);
    }
}
