<?php

namespace FredBradley\AssetBank\Support;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Data\ApiRoot;
use FredBradley\AssetBank\Requests\Root\GetRootRequest;
use Illuminate\Support\Facades\Cache;

/**
 * Finds each resource's URL from the API root, as Asset Bank's documentation recommends.
 *
 * GET /rest answers with a dictionary of resource URLs for each version of the API ("api_version_1_3": {"assetsUrl":
 * "…/rest/assets", …}). When an upgrade changes a resource incompatibly, Asset Bank points the older versions'
 * entries at a backwards-compatible copy (api_version_1_2.assetsUrl becomes …/rest/v1.2/assets), so a client that
 * looks its URLs up keeps working where one that hard-codes them breaks.
 *
 * The connector uses this when assetbank.discovery.enabled is on: the root is fetched once, cached for
 * assetbank.discovery.seconds, and each request whose resource the root lists goes to the URL listed for the version
 * the package was written against (assetbank.discovery.version, api_version_1_3). A resource the root doesn't list
 * (most of the cloud's newer ones) keeps its known path.
 */
final class Discovery
{
    /**
     * The URLs, once read: key => URL.
     *
     * @var array<string, string>|null
     */
    private ?array $urls = null;

    /**
     * @param  AssetBankConnector  $connector  The connector whose root to read.
     * @param  string  $version  The version's key in the root, as in api_version_1_3.
     * @param  int  $seconds  How long the root is cached.
     */
    public function __construct(
        private readonly AssetBankConnector $connector,
        private readonly string $version,
        private readonly int $seconds,
    ) {}

    /**
     * The resource URLs the root lists for the version, keyed by name (assetsUrl, usersUrl, …), keeping only those on
     * this Asset Bank.
     *
     * @return array<string, string>
     *
     * @throws AssetBankApiException When the root cannot be fetched.
     */
    public function urls(): array
    {
        if ($this->urls !== null) {
            return $this->urls;
        }

        $cached = Cache::store(config('assetbank.cache.store'))->get($this->cacheKey());

        if (is_array($cached)) {
            return $this->urls = array_filter($cached, 'is_string');
        }

        $response = $this->connector->send(new GetRootRequest);

        if ($response->failed()) {
            throw AssetBankApiException::fromResponse($response);
        }

        /** @var ApiRoot $root */
        $root = $response->dto();
        $urls = array_filter($root->version($this->version), fn (string $url) => Url::sameOrigin($url, $this->connector->url()));

        Cache::store(config('assetbank.cache.store'))->put($this->cacheKey(), $urls, $this->seconds);

        return $this->urls = $urls;
    }

    /**
     * The URL the root lists for a resource, or null when it lists none.
     *
     * @param  string  $key  The resource's key, as in assetsUrl.
     *
     * @throws AssetBankApiException When the root cannot be fetched.
     */
    public function url(string $key): ?string
    {
        return $this->urls()[$key] ?? null;
    }

    /**
     * Forget the root, so the next request reads it again: after upgrading Asset Bank, say.
     */
    public function forget(): void
    {
        $this->urls = null;
        Cache::store(config('assetbank.cache.store'))->forget($this->cacheKey());
    }

    private function cacheKey(): string
    {
        return 'assetbank.discovery.'.sha1($this->connector->url().'|'.$this->version);
    }
}
