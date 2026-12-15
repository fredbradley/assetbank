<?php

namespace FredBradley\AssetBank\Data;

/**
 * The API root (GET /rest): the API's name and, for each version of the API, a dictionary of its resources' URLs
 * ("api_version_1_3": {"assetsUrl": "…/rest/assets", "usersUrl": "…/rest/users", …}). Asset Bank's documentation
 * asks clients to look URLs up here; the connector's discovery does so when assetbank.discovery.enabled is on.
 *
 * The versions are kept in $extra under their own keys.
 */
readonly class ApiRoot extends Data
{
    /**
     * @param  string|null  $api_name  The API's name, "AssetBank RESTful API".
     * @param  array<string, mixed>  $extra  Fields Asset Bank sent that the model has no property for.
     */
    public function __construct(
        public ?string $api_name = null,
        public array $extra = [],
    ) {}

    /**
     * The versions the root lists, as in ["api_version_1_1", "api_version_1_2", "api_version_1_3"].
     *
     * @return list<string>
     */
    public function versions(): array
    {
        return array_values(array_filter(array_keys($this->extra), fn (string $key) => str_starts_with($key, 'api_version_') && is_array($this->extra[$key])));
    }

    /**
     * One version's resource URLs, keyed by name (assetsUrl, usersUrl…); empty when the root doesn't list it.
     *
     * @param  string  $version  The version's key, as in api_version_1_3.
     * @return array<string, string>
     */
    public function version(string $version): array
    {
        $urls = $this->extra[$version] ?? [];

        return is_array($urls) ? array_filter($urls, fn (mixed $url, mixed $key) => is_string($key) && is_string($url), ARRAY_FILTER_USE_BOTH) : [];
    }

    /**
     * The URL of one resource in one version, or null.
     *
     * @param  string  $key  The resource's key, as in assetsUrl.
     * @param  string  $version  The version's key.
     */
    public function url(string $key, string $version = 'api_version_1_3'): ?string
    {
        return $this->version($version)[$key] ?? null;
    }
}
