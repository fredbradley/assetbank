<?php

namespace FredBradley\AssetBank;

use FredBradley\AssetBank\Data\Data;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use Illuminate\Support\LazyCollection;
use LogicException;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Paginator;

/**
 * Pages through an asset search with Asset Bank's page (counted from 0) and pageSize parameters. Asset Bank gives no
 * total, so a page with fewer assets than were asked for (or none) is the last.
 *
 *     foreach (AssetBank::assets()->search()->keywords('rowing')->lazy() as $asset) { … }
 *
 * The connector's paginate() builds one; the AssetSearch builder's lazy() and all() use it for you.
 */
class AssetBankPaginator extends Paginator
{
    protected int $startPage = 0;

    protected int $page = 0;

    protected ?int $perPageLimit = 100;

    /**
     * @param  Connector  $connector  The connector to send each page with.
     * @param  Request  $request  The search request; page and pageSize are set on it for each page.
     * @param  int|null  $perPage  Assets a page (100 unless given).
     *
     * @throws LogicException When $perPage is less than 1.
     */
    public function __construct(Connector $connector, Request $request, ?int $perPage = null)
    {
        parent::__construct($connector, $request);

        if ($perPage !== null) {
            if ($perPage < 1) {
                throw new LogicException('A page needs at least one asset.');
            }

            $this->perPageLimit = $perPage;
        }
    }

    /**
     * How many assets each page asks for.
     */
    public function perPage(): int
    {
        return $this->perPageLimit ?? 100;
    }

    /**
     * Every result on every page, as the request's model.
     *
     * @return LazyCollection<int, Data>
     */
    public function dtos(): LazyCollection
    {
        $request = $this->getOriginalRequest();
        $dto = $request instanceof AssetBankRequest ? $request->dtoClass() : null;

        if ($dto === null) {
            throw new LogicException('The request has no model; use collect() for its results as arrays.');
        }

        return $this->collect()->map(fn (array $item) => $dto::from($item));
    }

    protected function applyPagination(Request $request): Request
    {
        $request->query()->add('page', $this->page);
        $request->query()->add('pageSize', $this->perPage());

        return $request;
    }

    protected function isLastPage(Response $response): bool
    {
        return count($this->getPageItems($response, $response->getRequest())) < $this->perPage();
    }

    /**
     * @return list<mixed>
     */
    protected function getPageItems(Response $response, Request $request): array
    {
        if (! $response->successful()) {
            throw AssetBankApiException::fromResponse($response);
        }

        $items = json_decode($response->body() === '' ? '[]' : $response->body(), true);

        if (! is_array($items) || ! array_is_list($items)) {
            throw new ServerErrorException($response);
        }

        return $items;
    }
}
