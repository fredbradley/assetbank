<?php

namespace FredBradley\AssetBank;

use BadMethodCallException;
use FredBradley\AssetBank\Cloud\Auth\AuthMode;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Enums\Variant;
use FredBradley\AssetBank\Legacy\LegacyConnector;
use InvalidArgumentException;

/**
 * What the AssetBank facade resolves: a cloud and a legacy connector for the default Asset Bank and for each named
 * connection, each built from config('assetbank') the first time it is needed. Methods the service doesn't have go to
 * the default kind's connector (assetbank.default).
 *
 * @mixin CloudConnector
 */
class AssetBankService
{
    /** @var array<string, CloudConnector> */
    protected array $cloud = [];

    /** @var array<string, LegacyConnector> */
    protected array $legacy = [];

    /**
     * The hosted Asset Bank's connector: the default one (assetbank.cloud), or a named connection's
     * (assetbank.connections.{name}.cloud).
     *
     * @param  string|null  $connection  A connection's name, or null for the default.
     *
     * @throws InvalidArgumentException When the connection isn't configured or lacks a setting it needs.
     */
    public function cloud(?string $connection = null): CloudConnector
    {
        return $this->cloud[$connection ?? ''] ??= self::connectCloud($this->settings(Variant::Cloud, $connection), $this->describe(Variant::Cloud, $connection));
    }

    /**
     * The on-premise Asset Bank's connector: the default one (assetbank.legacy), or a named connection's
     * (assetbank.connections.{name}.legacy).
     *
     * @param  string|null  $connection  A connection's name, or null for the default.
     *
     * @throws InvalidArgumentException When the connection isn't configured or lacks a url.
     */
    public function legacy(?string $connection = null): LegacyConnector
    {
        return $this->legacy[$connection ?? ''] ??= self::connectLegacy($this->settings(Variant::Legacy, $connection), $this->describe(Variant::Legacy, $connection));
    }

    /**
     * The default kind of Asset Bank's connector (assetbank.default: "cloud" or "legacy").
     *
     * @param  string|null  $connection  A connection's name, or null for the default.
     *
     * @throws InvalidArgumentException When assetbank.default is neither.
     */
    public function connector(?string $connection = null): CloudConnector|LegacyConnector
    {
        return match ($this->defaultVariant()) {
            Variant::Cloud => $this->cloud($connection),
            Variant::Legacy => $this->legacy($connection),
        };
    }

    /**
     * The kind of Asset Bank the facade talks to by default.
     *
     * @throws InvalidArgumentException When assetbank.default is neither "cloud" nor "legacy".
     */
    public function defaultVariant(): Variant
    {
        $default = config('assetbank.default', 'cloud');

        return Variant::tryFrom(is_string($default) ? strtolower($default) : '')
            ?? throw new InvalidArgumentException('assetbank.default must be "cloud" or "legacy".');
    }

    /**
     * @param  array<mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        $connector = $this->connector();

        if (method_exists($connector, $method)) {
            return $connector->{$method}(...$parameters);
        }

        throw new BadMethodCallException("Method {$method} does not exist on the {$connector->variant()->value} Asset Bank connector.");
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(Variant $variant, ?string $connection): array
    {
        if ($connection === null) {
            return (array) config('assetbank.'.$variant->value);
        }

        $settings = config("assetbank.connections.$connection");

        if (! is_array($settings)) {
            throw new InvalidArgumentException('No Asset Bank connection named "'.$connection.'" is configured in assetbank.connections.');
        }

        return is_array($settings[$variant->value] ?? null) ? $settings[$variant->value] : [];
    }

    private function describe(Variant $variant, ?string $connection): string
    {
        return $connection === null ? "The default {$variant->value} Asset Bank connection" : "The {$variant->value} Asset Bank connection \"$connection\"";
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function connectCloud(#[\SensitiveParameter] array $config, string $connection): CloudConnector
    {
        $url = self::string($config, 'url');

        if ($url === null) {
            throw new InvalidArgumentException("$connection needs a url (ASSETBANK_CLOUD_URL), as in https://example.assetbank.app/assetbank-example.");
        }

        $mode = AuthMode::tryFrom(strtolower(self::string($config, 'auth') ?? 'client_credentials'))
            ?? throw new InvalidArgumentException("$connection has an auth of \"{$config['auth']}\": use client_credentials, authorization_code or ip.");

        if ($mode !== AuthMode::Ip && (self::string($config, 'client_id') === null || self::string($config, 'client_secret') === null)) {
            throw new InvalidArgumentException("$connection signs in with OAuth2 ({$mode->value}), so it needs a client_id and client_secret (ASSETBANK_CLIENT_ID, ASSETBANK_CLIENT_SECRET).");
        }

        return new CloudConnector(
            url: $url,
            mode: $mode,
            clientId: self::string($config, 'client_id'),
            clientSecret: self::string($config, 'client_secret'),
            redirectUri: self::string($config, 'redirect_uri'),
            rateLimit: is_numeric($config['rate_limit'] ?? null) ? (float) $config['rate_limit'] : 2.0,
        );
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function connectLegacy(array $config, string $connection): LegacyConnector
    {
        $url = self::string($config, 'url');

        if ($url === null) {
            throw new InvalidArgumentException("$connection needs a url (ASSETBANK_LEGACY_URL), as in http://assetbank.example.internal:8080/asset-bank.");
        }

        return new LegacyConnector($url, is_numeric($config['rate_limit'] ?? null) ? (float) $config['rate_limit'] : 0.0);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function string(array $config, string $key): ?string
    {
        $value = $config[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
