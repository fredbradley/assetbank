<?php

namespace FredBradley\AssetBank;

use FredBradley\AssetBank\Data\Data;
use FredBradley\AssetBank\Enums\Variant;
use FredBradley\AssetBank\Requests\AdhocBodyRequest;
use FredBradley\AssetBank\Requests\AdhocRequest;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use FredBradley\AssetBank\Requests\Root\GetRootRequest;
use FredBradley\AssetBank\Support\Discovery;
use FredBradley\AssetBank\Support\Throttle;
use FredBradley\AssetBank\Support\Url;
use GuzzleHttp\Promise\PromiseInterface;
use InvalidArgumentException;
use JsonSerializable;
use LogicException;
use Saloon\Config;
use Saloon\Enums\Method;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Connector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasPagination;
use Saloon\Traits\Plugins\HasTimeout;
use Throwable;

/**
 * What a connection to either Asset Bank shares: its address, timeouts and retries from config, spacing requests
 * out to stay within the rate limit, finding resources from the API root (discovery), paging asset searches, and
 * ad-hoc calls and follow() for anything the package has no request for.
 *
 * The two kinds of Asset Bank have their own connectors: Cloud\CloudConnector for the hosted service (OAuth2 or an
 * allow-listed IP) and Legacy\LegacyConnector for an on-premise server running REST API v1.3.1 (an allow-listed IP
 * only). Each offers a resource for every part of its API, and only those, so code written for one cannot call an
 * endpoint the other lacks without noticing.
 */
abstract class AssetBankConnector extends Connector implements HasPagination
{
    use HasTimeout;

    protected float $connectTimeout;

    protected float $requestTimeout;

    protected ?Discovery $discovery = null;

    /**
     * @param  string  $url  The Asset Bank's address with its context path and without /rest, as in
     *                       https://example.assetbank.app/assetbank-example.
     * @param  float  $rateLimit  The most requests a second this process sends to it; 0 for no limit.
     *
     * @throws InvalidArgumentException When the URL is not an http(s) URL.
     */
    public function __construct(protected string $url, protected float $rateLimit = 0)
    {
        $this->url = rtrim(trim($url), '/');

        if (str_ends_with($this->url, '/rest')) {
            $this->url = substr($this->url, 0, -5);
        }

        if (! preg_match('#^https?://[^/]+#i', $this->url) || filter_var($this->url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('An Asset Bank connector needs the Asset Bank\'s address, as in https://example.assetbank.app/assetbank-example ("'.$url.'" is not one).');
        }

        $this->connectTimeout = self::timeout(config('assetbank.timeouts.connect'), Config::$defaultConnectionTimeout);
        $this->requestTimeout = self::timeout(config('assetbank.timeouts.request'), Config::$defaultRequestTimeout);

        if ((int) config('assetbank.retries.times') > 0) {
            $this->tries = (int) config('assetbank.retries.times') + 1;
            $this->retryInterval = (int) config('assetbank.retries.interval_ms', 500);
            $this->useExponentialBackoff = true;
            $this->throwOnMaxTries = false;
        }
    }

    /**
     * Which kind of Asset Bank this connects to.
     */
    abstract public function variant(): Variant;

    /**
     * Who the connector's requests act as, hashed: its Asset Bank and credentials. The response cache keys on it,
     * so what one user fetched is never served to another.
     */
    abstract public function identity(): string;

    /**
     * The API root: {url}/rest. Every request's path is relative to it.
     */
    public function resolveBaseUrl(): string
    {
        return $this->url.'/rest';
    }

    /**
     * The Asset Bank's address as configured, with its context path and without /rest.
     */
    public function url(): string
    {
        return $this->url;
    }

    /**
     * The most requests a second this process sends to the Asset Bank; 0 for no limit.
     */
    public function rateLimit(): float
    {
        return $this->rateLimit;
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
        ];
    }

    /**
     * Send a request, holding valid credentials first and, after a 401, fetching new ones and sending it once more.
     */
    public function send(Request $request, ?MockClient $mockClient = null, ?callable $handleRetry = null): Response
    {
        $this->guardUrl($request);
        $this->ensureAuthenticated($request);

        $response = parent::send($request, $mockClient, $handleRetry);

        if ($response->status() === 401 && config('assetbank.reauthenticate', true) && $this->canReauthenticate() && ! $this->isTokenRequest($request)) {
            $this->reauthenticate();

            return parent::send($request, $mockClient, $handleRetry);
        }

        return $response;
    }

    public function sendAsync(Request $request, ?MockClient $mockClient = null): PromiseInterface
    {
        $this->guardUrl($request);
        $this->ensureAuthenticated($request);

        return parent::sendAsync($request, $mockClient);
    }

    /**
     * Before each attempt: discovery (when on) points the request at the URL the API root gives for its resource,
     * and the throttle waits until the request may go.
     */
    public function boot(PendingRequest $pendingRequest): void
    {
        $request = $pendingRequest->getRequest();

        if ($request instanceof AssetBankRequest && $this->discoveryEnabled()) {
            $this->applyDiscovery($pendingRequest, $request);
        }

        $pendingRequest->middleware()->onRequest(function (PendingRequest $pendingRequest): void {
            Throttle::wait($this->url, $this->rateLimit);
        }, 'assetbankThrottle');
    }

    /**
     * The exception for a failed response, wherever Saloon throws one ($response->throw(), the paginator, retries).
     */
    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        return AssetBankApiException::fromResponse($response);
    }

    /**
     * Send again a request Asset Bank refused with 429 (it did nothing with it), and one that changes nothing after
     * a timeout, a server error or a failure on the way there.
     */
    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        $isSafe = $request instanceof AssetBankRequest ? $request->isSafe() : $request->getMethod() === Method::GET;
        $repeatable = ! $request instanceof AssetBankRequest || $request->isRepeatable();

        if ($exception instanceof FatalRequestException) {
            return $isSafe;
        }

        $status = $exception->getResponse()->status();

        if ($status === 429) {
            return $repeatable;
        }

        return $isSafe && ($status === 408 || $exception->getResponse()->serverError());
    }

    /**
     * Page through an asset search, $perPage assets at a time (assetbank.pagination.per_page by default).
     */
    public function paginate(Request $request, ?int $perPage = null): AssetBankPaginator
    {
        return new AssetBankPaginator($this, $request, $perPage ?? (int) config('assetbank.pagination.per_page', 100));
    }

    /**
     * Fetch any URL Asset Bank gave out (a user's URL from GET /users, a folder's parent, an asset's conversionUrl),
     * as the given model, or as decoded JSON without one. The URL must be on this Asset Bank.
     *
     * @template TModel of Data
     *
     * @param  string  $url  A full URL on this Asset Bank, or a path below /rest.
     * @param  class-string<TModel>|null  $model  The model to map the answer to.
     * @param  array<string, mixed>  $query  Query parameters.
     * @return ($model is null ? mixed : TModel)
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function follow(string $url, ?string $model = null, array $query = []): mixed
    {
        $response = $this->send(new AdhocRequest(Method::GET, $url, $query, $model));

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        return $response->dto();
    }

    /**
     * A GET to any path below /rest, or any URL on this Asset Bank.
     *
     * @param  array<string, mixed>  $query
     */
    public function get(string $path, array $query = []): Response
    {
        return $this->send(new AdhocRequest(Method::GET, $path, $query));
    }

    /**
     * A POST with a JSON body to any path below /rest, or any URL on this Asset Bank.
     *
     * @param  array<mixed>|JsonSerializable  $body
     * @param  array<string, mixed>  $query
     */
    public function post(string $path, array|JsonSerializable $body = [], array $query = []): Response
    {
        return $this->send(new AdhocBodyRequest(Method::POST, $path, $body, $query));
    }

    /**
     * A PUT with a JSON body to any path below /rest, or any URL on this Asset Bank.
     *
     * @param  array<mixed>|JsonSerializable  $body
     * @param  array<string, mixed>  $query
     */
    public function put(string $path, array|JsonSerializable $body = [], array $query = []): Response
    {
        return $this->send(new AdhocBodyRequest(Method::PUT, $path, $body, $query));
    }

    /**
     * A DELETE of any path below /rest, or any URL on this Asset Bank.
     *
     * @param  array<string, mixed>  $query
     */
    public function delete(string $path, array $query = []): Response
    {
        return $this->send(new AdhocRequest(Method::DELETE, $path, $query));
    }

    /**
     * Finding resources from the API root: its URLs, the one for a key, and forgetting them after an upgrade.
     */
    public function discovery(): Discovery
    {
        return $this->discovery ??= new Discovery($this, (string) config('assetbank.discovery.version', 'api_version_1_3'), (int) config('assetbank.discovery.seconds', 86400));
    }

    /**
     * Whether requests are pointed at the URLs the API root gives (assetbank.discovery.enabled).
     */
    public function discoveryEnabled(): bool
    {
        return (bool) filter_var(config('assetbank.discovery.enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Hold valid credentials before sending a request that needs them. Nothing to do without credentials.
     */
    protected function ensureAuthenticated(Request $request): void {}

    /**
     * Whether a 401 can be cured by fetching new credentials.
     */
    protected function canReauthenticate(): bool
    {
        return false;
    }

    /**
     * Fetch new credentials after Asset Bank refused the ones held.
     */
    protected function reauthenticate(): void {}

    /**
     * Whether the request is the one that fetches credentials, which needs none itself.
     */
    protected function isTokenRequest(Request $request): bool
    {
        return false;
    }

    /**
     * What a dump shows: no secrets.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'variant' => $this->variant()->value,
            'url' => $this->url,
            'rateLimit' => $this->rateLimit,
        ];
    }

    /**
     * A connector may hold secrets, so it is never written out with a queued job or a session; resolve it from the
     * AssetBank facade (or build it from config) where it is used.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        throw new LogicException('An Asset Bank connector cannot be serialised; resolve it from the AssetBank facade where it is used.');
    }

    /**
     * Refuse a request for a full URL that is not on this Asset Bank, so credentials (or the trust Asset Bank gives
     * an allow-listed IP) never go anywhere else.
     */
    protected function guardUrl(Request $request): void
    {
        $endpoint = $request->resolveEndpoint();

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $endpoint)) {
            Url::assertSameOrigin($endpoint, $this->url);
        }
    }

    /**
     * Point the request at the URL the API root gives for its resource, keeping the rest of its path: with the root
     * saying assetsUrl is …/rest/v1.2/assets, /assets/464/content goes to …/rest/v1.2/assets/464/content.
     */
    protected function applyDiscovery(PendingRequest $pendingRequest, AssetBankRequest $request): void
    {
        $key = $request->rootKey();
        $rootPath = $request->rootPath();

        if ($key === null || $rootPath === null || $request instanceof GetRootRequest) {
            return;
        }

        $path = '/'.ltrim($request->resolveEndpoint(), '/');

        if ($path !== $rootPath && ! str_starts_with($path, rtrim($rootPath, '/').'/')) {
            return;
        }

        $base = $this->discovery()->url($key);

        if ($base !== null) {
            $pendingRequest->setUrl(rtrim($base, '/').substr($path, strlen(rtrim($rootPath, '/'))));
        }
    }

    /**
     * A timeout from config: seconds, or the default when the value is empty or not positive (a zero would mean
     * waiting forever).
     */
    protected static function timeout(mixed $value, float $default): float
    {
        return is_numeric($value) && (float) $value > 0 ? (float) $value : $default;
    }
}
