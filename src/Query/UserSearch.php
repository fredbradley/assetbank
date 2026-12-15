<?php

namespace FredBradley\AssetBank\Query;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Requests\Search\SearchUsersRequest;
use Illuminate\Support\Collection;
use LogicException;

/**
 * The parameters of a user search (GET /user-search), written fluently:
 *
 *     $users = AssetBank::users()->search()->surname('Bradley')->includeHidden()->get();
 *
 * Text matches part of a name unless exactMatch() is set (the cloud). Anything this builder doesn't name can be set
 * with where().
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: User Search
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.26 User Search Resource
 */
class UserSearch
{
    /** @var array<string, mixed> */
    protected array $parameters = [];

    /**
     * @param  AssetBankConnector|null  $connector  The connector get() sends with; without one, the builder only builds.
     */
    public function __construct(protected ?AssetBankConnector $connector = null) {}

    public static function make(): self
    {
        return new self;
    }

    /**
     * Users whose username matches.
     */
    public function username(string $username): static
    {
        return $this->where('username', $username);
    }

    /**
     * Users whose email address matches.
     */
    public function emailAddress(string $emailAddress): static
    {
        return $this->where('emailAddress', $emailAddress);
    }

    /**
     * Users whose forename matches.
     */
    public function forename(string $forename): static
    {
        return $this->where('forename', $forename);
    }

    /**
     * Users whose surname matches.
     */
    public function surname(string $surname): static
    {
        return $this->where('surname', $surname);
    }

    /**
     * Whether to include hidden users (they are left out unless asked for).
     */
    public function includeHidden(bool $include = true): static
    {
        return $this->where('includeHidden', $include);
    }

    /**
     * Whether to include users whose accounts have expired (they are left out unless asked for).
     */
    public function includeExpired(bool $include = true): static
    {
        return $this->where('includeExpired', $include);
    }

    /**
     * Whether text must match exactly rather than in part. The cloud only.
     */
    public function exactMatch(bool $exact = true): static
    {
        return $this->where('exactTextMatch', $exact);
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
    public function request(): SearchUsersRequest
    {
        return new SearchUsersRequest($this->toArray());
    }

    /**
     * The users that match.
     *
     * @return Collection<int, User>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws LogicException When the search has no connector.
     */
    public function get(): Collection
    {
        $connector = $this->connector ?? throw new LogicException('This search has no connector: start it from AssetBank::users()->search().');
        $response = $connector->send($this->request());

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        /** @var Collection<int, User> $users */
        $users = $response->dto();

        return $users;
    }

    /**
     * The first user that matches, or null.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function first(): ?User
    {
        return $this->get()->first();
    }
}
