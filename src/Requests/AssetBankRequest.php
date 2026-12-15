<?php

namespace FredBradley\AssetBank\Requests;

use BackedEnum;
use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Data\Data;
use FredBradley\AssetBank\Exceptions\FailedException;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use JsonException;
use Saloon\CachePlugin\Contracts\Cacheable;
use Saloon\CachePlugin\Contracts\Driver;
use Saloon\CachePlugin\Drivers\LaravelCacheDriver;
use Saloon\CachePlugin\Traits\HasCaching;
use Saloon\Enums\Method;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * What every request to Asset Bank shares: its query parameters, the shape of Asset Bank's answer and the model it
 * maps to (for $response->dto()), where its URL can be found in the API root (for discovery), and optional response
 * caching.
 *
 * Each endpoint has its own subclass, under Requests\{Area} for those both APIs share, Cloud\Requests\{Area} for the
 * hosted API's own and Legacy\Requests\{Area} for the on-premise API's own. Send one with any connector:
 *
 *     $asset = AssetBank::cloud()->send(new GetAssetRequest(464))->dto();
 *
 * or use the resources (AssetBank::assets()->get(464)), which send them for you.
 */
abstract class AssetBankRequest extends Request implements Cacheable
{
    use HasCaching;

    /** One object, as the request's model. */
    public const ONE = 'one';

    /** A JSON list of objects, as a Collection of the request's model. */
    public const LIST = 'list';

    /** A JSON list of resource URLs (Asset Bank's answer to GET /users, /attributes and the like), as a Collection of strings. */
    public const URLS = 'urls';

    /** The URL in the Location header of a 201 Created or 303 See Other, as the request's model (CreatedResource by default). */
    public const LOCATION = 'location';

    /** A plain-text body, as a string. */
    public const TEXT = 'text';

    /** A file's content, as a PSR-7 stream; null for 204 No Content. */
    public const BINARY = 'binary';

    /** The decoded JSON body. */
    public const RAW = 'raw';

    /** Nothing: dto() is null once Asset Bank said it succeeded. */
    public const NONE = 'none';

    /**
     * How Asset Bank answers this request: one of the constants above.
     */
    protected string $responseShape = self::NONE;

    /**
     * The model the answer maps to, for ONE, LIST and LOCATION.
     *
     * @var class-string<Data>|null
     */
    protected ?string $dto = null;

    /**
     * Whether a successful answer may be cached (when assetbank.cache.enabled is on). Only GETs ever are.
     */
    protected bool $cacheable = false;

    /**
     * Whether the request moves a file (an upload or a download), and so gets assetbank.timeouts.transfer.
     */
    protected bool $transfer = false;

    /**
     * The key of this request's base resource in the API root (assetsUrl, usersUrl…), for discovery.
     */
    protected ?string $rootKey = null;

    /**
     * The path the root key stands for (/assets, /users…): discovery swaps it for the URL the root gives.
     */
    protected ?string $rootPath = null;

    /**
     * The query string, as given; nulls are left out and booleans sent as "true" or "false".
     *
     * @var array<string, mixed>
     */
    protected array $queryParameters = [];

    /**
     * Set the query string the request is sent with.
     *
     * @param  array<string, mixed>  $query  Asset Bank's parameter names and values.
     */
    protected function setQuery(array $query): void
    {
        $this->queryParameters = $query;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        $query = [];

        foreach ($this->queryParameters as $name => $value) {
            $value = $value instanceof BackedEnum ? $value->value : $value;

            if ($value === null) {
                continue;
            }

            $query[$name] = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_array($value) => implode(',', array_map(fn (mixed $item) => $item instanceof BackedEnum ? $item->value : $item, $value)),
                default => $value,
            };
        }

        return $query;
    }

    /**
     * Redirects are followed (an asset's content answers with a 303 to where the file is stored), except for a
     * request whose answer is the redirect: the signed URL of /sign-url is in the Location header of a 303.
     *
     * @return array<string, mixed>
     */
    protected function defaultConfig(): array
    {
        $config = [];

        if ($this->responseShape === self::LOCATION) {
            $config['allow_redirects'] = false;
        }

        if ($this->transfer) {
            $config['timeout'] = self::seconds(config('assetbank.timeouts.transfer'), 300);
        }

        return $config;
    }

    public function resolveCacheDriver(): Driver
    {
        return new LaravelCacheDriver(Cache::store(config('assetbank.cache.store')));
    }

    public function cacheExpiryInSeconds(): int
    {
        return (int) config('assetbank.cache.seconds', 3600);
    }

    /**
     * @return array<Method>
     */
    protected function getCacheableMethods(): array
    {
        return $this->cacheable && config('assetbank.cache.enabled') ? [Method::GET] : [];
    }

    /**
     * One entry per Asset Bank and credentials, so what one user fetched is never served to another, and per query
     * as it is sent.
     */
    protected function cacheKey(PendingRequest $pendingRequest): string
    {
        $connector = $pendingRequest->getConnector();
        $identity = $connector instanceof AssetBankConnector ? $connector->identity() : $connector::class;
        $query = $pendingRequest->query()->all();
        ksort($query);

        return 'assetbank.response.'.sha1($identity.' '.$pendingRequest->getMethod()->value.' '.$pendingRequest->getUrl().' '.http_build_query($query));
    }

    /**
     * Whether the request can safely be sent again after a timeout or a server error: a GET, which changes nothing.
     */
    public function isSafe(): bool
    {
        return in_array($this->getMethod(), [Method::GET, Method::HEAD], true);
    }

    /**
     * Whether the request can be sent again after Asset Bank refused it with 429 (before acting on it). A request
     * whose body is a stream that has been read cannot.
     */
    public function isRepeatable(): bool
    {
        return true;
    }

    /**
     * The model the answer maps to.
     *
     * @return class-string<Data>|null
     */
    public function dtoClass(): ?string
    {
        return $this->dto;
    }

    /**
     * How Asset Bank answers: one of the shape constants.
     */
    public function responseShape(): string
    {
        return $this->responseShape;
    }

    /**
     * The key of the request's base resource in the API root, for discovery; null when the root doesn't list it.
     */
    public function rootKey(): ?string
    {
        return $this->rootKey;
    }

    /**
     * The path the root key stands for.
     */
    public function rootPath(): ?string
    {
        return $this->rootPath;
    }

    /**
     * Whether the request moves a file.
     */
    public function isTransfer(): bool
    {
        return $this->transfer;
    }

    /**
     * Asset Bank's answer as the request's model (or a Collection of them, URLs, text or a stream, by its shape),
     * null for an answer without a body.
     *
     * @throws AssetBankApiException For an error status, a Created or See Other without a Location, or a body that
     *                               is not the JSON Asset Bank documents.
     */
    public function createDtoFromResponse(Response $response): mixed
    {
        if (! $response->successful() && ! ($this->responseShape === self::LOCATION && $response->redirect())) {
            throw AssetBankApiException::fromResponse($response);
        }

        try {
            return $this->mapResponse($response);
        } catch (JsonException) {
            // A successful status with something other than JSON, such as a proxy's or maintenance page.
            throw new ServerErrorException($response);
        }
    }

    /**
     * @throws JsonException
     */
    protected function mapResponse(Response $response): mixed
    {
        if ($this->responseShape === self::LOCATION) {
            return $this->location($response);
        }

        if ($this->responseShape === self::BINARY) {
            return $response->status() === 204 ? null : $response->stream();
        }

        $body = trim($response->body());

        if ($body === '' || $this->responseShape === self::NONE) {
            return match ($this->responseShape) {
                self::LIST, self::URLS => new Collection,
                default => null,
            };
        }

        if ($this->responseShape === self::TEXT) {
            return $body;
        }

        $json = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        return match ($this->responseShape) {
            self::ONE => is_array($json) && $this->dto !== null ? $this->dto::from($json) : $json,
            self::LIST => $this->dto !== null ? $this->dto::collect(is_array($json) ? $json : []) : collect(is_array($json) ? $json : []),
            self::URLS => collect(is_array($json) ? $json : [])->filter(fn (mixed $url) => is_string($url))->values(),
            default => $json,
        };
    }

    /**
     * The Location header as the request's model.
     *
     * @throws FailedException When Asset Bank sent no Location.
     */
    protected function location(Response $response): Data
    {
        $location = $response->header('Location');

        if (! is_string($location) || trim($location) === '') {
            throw new FailedException($response, 'Asset Bank responded '.$response->status().' to '.$response->getPendingRequest()->getMethod()->value.' '.(parse_url($response->getPendingRequest()->getUrl(), PHP_URL_PATH) ?: '/').' without the Location header that says where the result is.');
        }

        $dto = $this->dto ?? CreatedResource::class;

        return $dto::from(['url' => trim($location)]);
    }

    /**
     * A timeout from config: seconds, or the default when the value is empty or not positive.
     */
    protected static function seconds(mixed $value, float $default): float
    {
        return is_numeric($value) && (float) $value > 0 ? (float) $value : $default;
    }
}
