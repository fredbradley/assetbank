<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\Lightbox;
use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Exceptions\FailedException;
use FredBradley\AssetBank\Query\UserSearch;
use FredBradley\AssetBank\Requests\Lightboxes\GetUserLightboxesRequest;
use FredBradley\AssetBank\Requests\Users\CreateUserRequest;
use FredBradley\AssetBank\Requests\Users\DeleteUserRequest;
use FredBradley\AssetBank\Requests\Users\GetUserRequest;
use FredBradley\AssetBank\Requests\Users\GetUsersRequest;
use FredBradley\AssetBank\Requests\Users\UpdateUserRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Users: listing, creating, changing, deleting and searching Asset Bank's users, and their lightboxes, from
 * AssetBank::users().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Users, User Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: pp.22–26
 */
class UserResource extends BaseResource
{
    /**
     * Every user's resource URL: GET /users.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function urls(): Collection
    {
        return $this->urlsOf(new GetUsersRequest);
    }

    /**
     * Every user's id, from GET /users.
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function ids(): Collection
    {
        return $this->idsOf(new GetUsersRequest);
    }

    /**
     * Every user, fetched one at a time as the collection is iterated: GET /users, then each URL. On a large Asset
     * Bank this is a request a user; search() is usually what you want.
     *
     * @return LazyCollection<int, User>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function all(): LazyCollection
    {
        return $this->each(new GetUsersRequest, User::class);
    }

    /**
     * A user: GET /users/{userId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such user.
     */
    public function get(int|string $userId): User
    {
        return $this->fetch(new GetUserRequest($userId));
    }

    /**
     * As get(), but null when there is no such user.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $userId): ?User
    {
        return $this->fetchOrNull(new GetUserRequest($userId));
    }

    /**
     * Create a user: POST /users?username=…, which makes an empty user; then, when details are given, GET the new
     * user and PUT them back with the details (forename, surname, emailAddress, groupIds…).
     *
     * @param  string  $username  The new user's username.
     * @param  array<string, mixed>  $details  Their other fields, by Asset Bank's names.
     * @return User The user as Asset Bank stored them.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function create(string $username, array $details = []): User
    {
        $response = $this->connector->send(new CreateUserRequest($username));

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        $userId = $response->dto()?->id() ?? throw new FailedException($response, 'Asset Bank created the user but the Location it gave has no id.');

        $user = $this->get($userId);

        return $details === [] ? $user : $this->update($userId, $user->with($details));
    }

    /**
     * Change a user: PUT /users/{userId}. Send them back whole, as get() gave them, with your changes:
     * $user->with(['surname' => 'Smith']).
     *
     * @param  User|array<string, mixed>  $user
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function update(int|string $userId, User|array $user): User
    {
        return $this->fetch(new UpdateUserRequest($userId, $user));
    }

    /**
     * Delete a user: DELETE /users/{userId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function delete(int|string $userId): bool
    {
        return $this->perform(new DeleteUserRequest($userId));
    }

    /**
     * A user search (GET /user-search), to narrow and then get(): ->search()->surname('Smith')->get(). Parameters
     * can also be given here, by Asset Bank's names.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function search(array $parameters = []): UserSearch
    {
        $search = new UserSearch($this->connector);

        foreach ($parameters as $name => $value) {
            $search->where($name, $value);
        }

        return $search;
    }

    /**
     * A user's lightboxes, in the order they chose: GET /users/{userId}/lightboxes.
     *
     * @return Collection<int, Lightbox>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function lightboxes(int|string $userId): Collection
    {
        return $this->fetch(new GetUserLightboxesRequest($userId));
    }
}
