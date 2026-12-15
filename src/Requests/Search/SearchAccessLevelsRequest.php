<?php

namespace FredBradley\AssetBank\Requests\Search;

use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Requests\ListRequest;

/**
 * Search the folder (access level) tree: GET /access-level-search.
 *
 * The folders that match, each with its descendants, as a tree. Send Accept-Language with an Asset Bank language
 * code (fr, de…) for the folders' names in that language; an unknown code gets the default language.
 *
 * Query parameters:
 *  - parentId: The folder to start the tree from.
 *  - userId: Only folders this user may see; without it, those the token's user may see (OAuth2) or all.
 *  - count: Whether to include how many assets are in each folder (heavier on the server).
 *
 * Asset Bank answers a JSON tree of folders, mapped to a Collection of AccessLevel.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.19 Access Level Search Resource
 */
class SearchAccessLevelsRequest extends ListRequest
{
    protected ?string $dto = AccessLevel::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'accessLevelSearchUrl';

    protected ?string $rootPath = '/access-level-search';

    /**
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     * @param  string|null  $language  An Asset Bank language code (fr, de…) for names in that language, sent as Accept-Language.
     */
    public function __construct(array $query = [], public readonly ?string $language = null)
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/access-level-search';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return $this->language !== null && $this->language !== '' ? ['Accept-Language' => $this->language] : [];
    }
}
