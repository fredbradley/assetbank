<?php

namespace FredBradley\AssetBank\Query;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Data\Category;
use FredBradley\AssetBank\Requests\Search\SearchAccessLevelsRequest;
use FredBradley\AssetBank\Requests\Search\SearchCategoriesRequest;
use Illuminate\Support\Collection;
use LogicException;

/**
 * The parameters of a search of the folder (access level) tree, GET /access-level-search, or of the category tree,
 * GET /category-search, written fluently:
 *
 *     $folders = AssetBank::folders()->tree()->under(12)->withCounts()->in('fr')->get();
 *
 * Each result carries its descendants in children; flatten() on a result lists the whole branch.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Access Levels, Category Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.19 Access Level Search Resource, p.20 Category Search Resource
 */
class TreeSearch
{
    /** Search the folder (access level) tree. */
    public const FOLDERS = 'folders';

    /** Search the category tree. */
    public const CATEGORIES = 'categories';

    /** @var array<string, mixed> */
    protected array $parameters = [];

    protected ?string $language = null;

    /**
     * @param  string  $tree  self::FOLDERS or self::CATEGORIES.
     * @param  AssetBankConnector|null  $connector  The connector get() sends with; without one, the builder only builds.
     */
    public function __construct(protected string $tree = self::FOLDERS, protected ?AssetBankConnector $connector = null) {}

    /**
     * Start the tree from this folder or category, rather than the top.
     */
    public function under(int $parentId): static
    {
        return $this->where('parentId', $parentId);
    }

    /**
     * Only what this user may see.
     */
    public function visibleTo(int $userId): static
    {
        return $this->where('userId', $userId);
    }

    /**
     * Include how many assets are in each (heavier for Asset Bank to answer).
     */
    public function withCounts(bool $count = true): static
    {
        return $this->where('count', $count);
    }

    /**
     * Names in this Asset Bank language (fr, de…), sent as Accept-Language; an unknown code gets the default language.
     */
    public function in(?string $language): static
    {
        $this->language = $language;

        return $this;
    }

    /**
     * Any parameter, by Asset Bank's name for it; null removes it.
     */
    public function where(string $name, mixed $value): static
    {
        if ($value === null) {
            unset($this->parameters[$name]);
        } else {
            $this->parameters[$name] = $value;
        }

        return $this;
    }

    /**
     * The parameters as they will be sent.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->parameters;
    }

    /**
     * The request this search sends.
     */
    public function request(): SearchAccessLevelsRequest|SearchCategoriesRequest
    {
        return $this->tree === self::CATEGORIES
            ? new SearchCategoriesRequest($this->parameters, $this->language)
            : new SearchAccessLevelsRequest($this->parameters, $this->language);
    }

    /**
     * The folders or categories that match, each with its descendants.
     *
     * @return Collection<int, AccessLevel|Category>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws LogicException When the search has no connector.
     */
    public function get(): Collection
    {
        $connector = $this->connector ?? throw new LogicException('This search has no connector: start it from AssetBank::folders()->tree() or AssetBank::categories()->tree().');
        $response = $connector->send($this->request());

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        /** @var Collection<int, AccessLevel|Category> $tree */
        $tree = $response->dto();

        return $tree;
    }

    /**
     * Every folder or category in the tree, the whole of each branch, in one flat list.
     *
     * @return Collection<int, AccessLevel|Category>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function flat(): Collection
    {
        /** @var Collection<int, AccessLevel|Category> $nodes */
        $nodes = collect();

        foreach ($this->get() as $node) {
            $nodes = $nodes->merge($node->flatten());
        }

        return $nodes->values();
    }
}
