<?php

namespace FredBradley\AssetBank\Requests\Users;

use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use Saloon\Enums\Method;

/**
 * Create a user: POST /users.
 *
 * Creates an empty user with the given username, which is the only parameter it takes. GET the new user, set their
 * details and PUT them back to finish.
 *
 * Query parameters:
 *  - username (required): The new user's username.
 *
 * Asset Bank answers 201 Created with the new user's URL in the Location header, mapped to a CreatedResource.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.22 Users Base Resource
 */
class CreateUserRequest extends AssetBankRequest
{
    protected Method $method = Method::POST;

    protected string $responseShape = self::LOCATION;

    protected ?string $dto = CreatedResource::class;

    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  string  $username  The new user's username.
     */
    public function __construct(public readonly string $username)
    {
        $this->setQuery(['username' => $username]);
    }

    public function resolveEndpoint(): string
    {
        return '/users';
    }
}
