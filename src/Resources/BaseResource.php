<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\Data;
use FredBradley\AssetBank\Exceptions\NotFoundException;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use FredBradley\AssetBank\Requests\AssetBankRequest;
use FredBradley\AssetBank\Requests\DownloadRequest;
use FredBradley\AssetBank\Requests\UrlListRequest;
use FredBradley\AssetBank\Support\Url;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use JsonException;
use Psr\Http\Message\StreamInterface;
use Throwable;

/**
 * What every resource shares: its connector, and sending a request and returning Asset Bank's answer as the request's
 * model, throwing an AssetBankApiException for an error status.
 *
 * Asset Bank answers many "base resources" (GET /users, /attributes, /asset-types…) with a list of resource URLs
 * rather than the objects; urlsOf() returns those URLs, idsOf() the ids in them, and each() fetches the objects one
 * by one, lazily, so the throttle keeps the requests within the rate limit.
 */
abstract class BaseResource
{
    public function __construct(protected AssetBankConnector $connector) {}

    /**
     * The connector this resource sends its requests with.
     */
    public function connector(): AssetBankConnector
    {
        return $this->connector;
    }

    /**
     * Send a request and return Asset Bank's answer as the request's model (or list, URL, stream…, as its shape says).
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, or with a body that isn't what it should be.
     */
    protected function fetch(AssetBankRequest $request): mixed
    {
        $response = $this->connector->send($request);

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        try {
            return $response->dto();
        } catch (JsonException) {
            throw new ServerErrorException($response, 'Asset Bank answered with a body that is not JSON.');
        }
    }

    /**
     * As fetch(), but null when Asset Bank has no such object (404).
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    protected function fetchOrNull(AssetBankRequest $request): mixed
    {
        try {
            return $this->fetch($request);
        } catch (NotFoundException) {
            return null;
        }
    }

    /**
     * As fetch(), for a request whose answer has no body: true once Asset Bank said it succeeded.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function perform(AssetBankRequest $request): bool
    {
        $this->fetch($request);

        return true;
    }

    /**
     * The resource URLs a base resource lists.
     *
     * @return Collection<int, string>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function urlsOf(UrlListRequest $request): Collection
    {
        /** @var Collection<int, string> $urls */
        $urls = $this->fetch($request);

        return $urls;
    }

    /**
     * The ids in the resource URLs a base resource lists (the last segment of each URL).
     *
     * @return Collection<int, int>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function idsOf(UrlListRequest $request): Collection
    {
        return $this->urlsOf($request)
            ->map(fn (string $url): ?int => Url::id($url))
            ->filter(fn (?int $id): bool => $id !== null)
            ->values();
    }

    /**
     * Every object a base resource lists, fetched one URL at a time as it is iterated.
     *
     * @template TModel of Data
     *
     * @param  class-string<TModel>  $model
     * @return LazyCollection<int, TModel>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function each(UrlListRequest $request, string $model): LazyCollection
    {
        $urls = $this->urlsOf($request);

        return LazyCollection::make(function () use ($urls, $model) {
            foreach ($urls as $url) {
                yield $this->connector->follow($url, $model);
            }
        });
    }

    /**
     * Send a download request, writing the content to a file path or an open handle as it arrives rather than holding
     * it in memory. A file that was being written is deleted when the download fails.
     *
     * @param  string|resource  $to  A file path, or a handle open for writing.
     * @return bool True once written; false when Asset Bank had nothing to send (204 No Content).
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     * @throws InvalidArgumentException When $to is neither a path nor a handle.
     */
    protected function downloadTo(DownloadRequest $request, mixed $to): bool
    {
        if (! is_string($to) && ! is_resource($to)) {
            throw new InvalidArgumentException('Download to a file path or a handle open for writing.');
        }

        $request->config()->add('sink', $to);

        try {
            $response = $this->connector->send($request);
        } catch (Throwable $exception) {
            $this->discard($to);

            throw $exception;
        }

        if ($response->failed()) {
            $this->discard($to);

            throw AssetBankApiException::fromResponse($response);
        }

        if ($response->status() === 204) {
            $this->discard($to);

            return false;
        }

        return true;
    }

    /**
     * The content of a download, as a stream.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    protected function stream(DownloadRequest $request): ?StreamInterface
    {
        /** @var StreamInterface|null $stream */
        $stream = $this->fetch($request);

        return $stream;
    }

    /**
     * Remove a part-written download file (a handle belongs to the caller and is left alone).
     *
     * @param  string|resource  $to
     */
    private function discard(mixed $to): void
    {
        if (is_string($to) && is_file($to)) {
            @unlink($to);
        }
    }
}
