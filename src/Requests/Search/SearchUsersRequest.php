<?php

namespace FredBradley\AssetBank\Requests\Search;

use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Requests\ListRequest;

/**
 * Search users: GET /user-search.
 *
 * Finds users much as the front end's user search does.
 *
 * Query parameters:
 *  - username: The username to match.
 *  - emailAddress: The email address to match.
 *  - forename: The forename to match.
 *  - surname: The surname to match.
 *  - includeHidden: Whether to include hidden users (false by default).
 *  - includeExpired: Whether to include expired users (false by default).
 *  - exactTextMatch: Whether the text must match exactly (the cloud).
 *
 * Asset Bank answers a JSON list of users, mapped to a Collection of User.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: User Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.26 User Search Resource
 */
class SearchUsersRequest extends ListRequest
{
    protected ?string $dto = User::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'userSearchUrl';

    protected ?string $rootPath = '/user-search';

    /**
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/user-search';
    }
}
