<?php

namespace FredBradley\AssetBank\Query;

use BackedEnum;
use DateTimeInterface;
use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\AssetBankPaginator;
use FredBradley\AssetBank\Data\AssetSummary;
use FredBradley\AssetBank\Enums\Orientation;
use FredBradley\AssetBank\Enums\Promoted;
use FredBradley\AssetBank\Requests\Search\SearchAssetsRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use LogicException;

/**
 * The parameters of an asset search (GET /asset-search), written fluently:
 *
 *     $results = AssetBank::assets()->search()
 *         ->keywords('cricket')
 *         ->inFolders(12)
 *         ->addedBetween('2024-09-01', now())
 *         ->sortBy(5, descending: true)
 *         ->get();                     // the first page
 *
 *     AssetBank::assets()->search()->keywords('cricket')->lazy()->each(…);   // every page, as needed
 *
 * The search is a wrapper around the front end's, so its parameters are much the same and Asset Bank may change them
 * more readily than the rest of the API. Anything this builder doesn't name can be set with where(). Asset Bank's
 * behaviour with no parameters at all is undefined, so get() and lazy() refuse an empty search.
 *
 * Dates are sent as Asset Bank's front end writes them, assetbank.search.date_format ('d/m/Y' unless set); a string
 * is sent as it is.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Asset Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.27 Asset Search Resource
 */
class AssetSearch
{
    /** @var array<string, mixed> */
    protected array $parameters = [];

    /**
     * @param  AssetBankConnector|null  $connector  The connector get() and lazy() send with; without one, the builder only builds.
     */
    public function __construct(protected ?AssetBankConnector $connector = null) {}

    /**
     * A search with no connector, for building parameters or a request.
     */
    public static function make(): self
    {
        return new self;
    }

    /**
     * Words to search for, as the front end's search box takes them.
     */
    public function keywords(string $keywords): static
    {
        return $this->where('keywords', $keywords);
    }

    /**
     * A value to find in an attribute (attribute_{id}).
     */
    public function attribute(int $attributeId, string|int|float|bool $value): static
    {
        return $this->where('attribute_'.$attributeId, $value);
    }

    /**
     * Whether every attribute search must match (AND, the default) or any of them (OR). The cloud only.
     */
    public function matchAnyAttribute(bool $any = true): static
    {
        return $this->where('attributeQueryConjunction', $any ? 'OR' : 'AND');
    }

    /**
     * Assets added between two dates (either may be null for an open end).
     */
    public function addedBetween(DateTimeInterface|string|null $from, DateTimeInterface|string|null $to = null): static
    {
        return $this->between('dateAdded', $from, $to);
    }

    /**
     * Assets last changed between two dates (either may be null for an open end).
     */
    public function modifiedBetween(DateTimeInterface|string|null $from, DateTimeInterface|string|null $to = null): static
    {
        return $this->between('dateMod', $from, $to);
    }

    /**
     * Assets last downloaded between two dates (either may be null for an open end).
     */
    public function downloadedBetween(DateTimeInterface|string|null $from, DateTimeInterface|string|null $to = null): static
    {
        return $this->between('dateDownloaded', $from, $to);
    }

    /**
     * Only this asset, or a range of them: assetIds(5), assetIds(1, 10) for 1-10.
     */
    public function assetIds(int $from, ?int $to = null): static
    {
        return $this->where('assetIds', $to === null ? (string) $from : $from.'-'.$to);
    }

    /**
     * Only assets of this asset type. The cloud only.
     */
    public function assetType(int $assetTypeId): static
    {
        return $this->where('assetTypeId', $assetTypeId);
    }

    /**
     * Only assets with this file name.
     */
    public function filename(string $filename): static
    {
        return $this->where('filename', $filename);
    }

    /**
     * Only images of this orientation.
     */
    public function orientation(Orientation $orientation): static
    {
        return $this->where('orientation', $orientation);
    }

    /**
     * Only assets in these categories (descriptiveCategoryForm.categoryIds).
     */
    public function inCategories(int ...$categoryIds): static
    {
        return $this->where('descriptiveCategoryForm.categoryIds', $categoryIds);
    }

    /**
     * Only assets in these folders, which the API calls access levels (permissionCategoryForm.categoryIds).
     */
    public function inFolders(int ...$accessLevelIds): static
    {
        return $this->where('permissionCategoryForm.categoryIds', $accessLevelIds);
    }

    /**
     * Whether assets in sub-categories and sub-folders of those asked for count too.
     */
    public function includeSubfolders(bool $include = true): static
    {
        return $this->where('includeImplicitCategoryMembers', $include);
    }

    /**
     * Promoted assets only, unpromoted only, or both.
     */
    public function promoted(Promoted|bool $promoted = true): static
    {
        return $this->where('promoted', is_bool($promoted) ? ($promoted ? Promoted::Yes : Promoted::No) : $promoted);
    }

    /**
     * Which approval statuses to include, as Asset Bank names them. The cloud only.
     */
    public function approvalStatuses(string ...$statuses): static
    {
        return $this->where('approvalStatuses', $statuses);
    }

    /**
     * Whether to include unsubmitted assets. The cloud only.
     */
    public function unsubmitted(bool $include = true): static
    {
        return $this->where('unsubmitted', $include);
    }

    /**
     * Only what this user may see: a user id, or a username.
     */
    public function asUser(int|string $user): static
    {
        unset($this->parameters['userId'], $this->parameters['username']);

        return $this->where(is_int($user) ? 'userId' : 'username', $user);
    }

    /**
     * Only the children of these parent assets. The cloud only.
     */
    public function childrenOf(int ...$parentIds): static
    {
        return $this->where('parentIds', $parentIds);
    }

    /**
     * Sort by an attribute, ascending unless asked otherwise.
     */
    public function sortBy(int $attributeId, bool $descending = false): static
    {
        return $this->where('sortAttributeId', $attributeId)->where('sortDescending', $descending);
    }

    /**
     * Which page get() fetches, counting from 0.
     */
    public function page(int $page): static
    {
        return $this->where('page', max(0, $page));
    }

    /**
     * How many results a page holds (100 unless set).
     */
    public function pageSize(int $pageSize): static
    {
        return $this->where('pageSize', max(1, $pageSize));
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
        return array_map(fn (mixed $value): mixed => match (true) {
            $value instanceof DateTimeInterface => $value->format((string) config('assetbank.search.date_format', 'd/m/Y')),
            $value instanceof BackedEnum => $value->value,
            default => $value,
        }, $this->parameters);
    }

    /**
     * The request this search sends.
     */
    public function request(): SearchAssetsRequest
    {
        return new SearchAssetsRequest($this->toArray());
    }

    /**
     * One page of results: the page set with page() (the first unless set).
     *
     * @return Collection<int, AssetSummary>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws LogicException When the search has no connector or no parameters.
     */
    public function get(): Collection
    {
        $response = $this->connector()->send($this->guarded()->request());

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        /** @var Collection<int, AssetSummary> $results */
        $results = $response->dto();

        return $results;
    }

    /**
     * The first result, or null when nothing matched.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function first(): ?AssetSummary
    {
        return (clone $this)->page(0)->pageSize(1)->get()->first();
    }

    /**
     * A paginator over every page, from the page set with page() (the first unless set).
     *
     * @throws LogicException When the search has no connector or no parameters.
     */
    public function paginate(?int $perPage = null): AssetBankPaginator
    {
        $parameters = $this->guarded()->toArray();
        $perPage ??= isset($parameters['pageSize']) ? (int) $parameters['pageSize'] : null;
        $startPage = (int) ($parameters['page'] ?? 0);
        unset($parameters['page'], $parameters['pageSize']);

        $paginator = $this->connector()->paginate(new SearchAssetsRequest($parameters), $perPage);
        $paginator->setStartPage($startPage);

        return $paginator;
    }

    /**
     * Every result on every page, fetched a page at a time as it is iterated.
     *
     * @return LazyCollection<int, AssetSummary>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function lazy(?int $perPage = null): LazyCollection
    {
        /** @var LazyCollection<int, AssetSummary> $results */
        $results = $this->paginate($perPage)->dtos();

        return $results;
    }

    protected function between(string $name, DateTimeInterface|string|null $from, DateTimeInterface|string|null $to): static
    {
        return $this->where($name.'Lower', $from)->where($name.'Upper', $to);
    }

    protected function connector(): AssetBankConnector
    {
        return $this->connector ?? throw new LogicException('This search has no connector: start it from AssetBank::assets()->search().');
    }

    protected function guarded(): static
    {
        if (array_diff(array_keys($this->parameters), ['page', 'pageSize']) === []) {
            throw new LogicException('An asset search needs at least one parameter: Asset Bank\'s answer to an empty one is undefined.');
        }

        return $this;
    }
}
