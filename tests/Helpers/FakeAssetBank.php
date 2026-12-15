<?php

namespace FredBradley\AssetBank\Tests\Helpers;

use FredBradley\AssetBank\Cloud\Auth\AuthMode;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Legacy\LegacyConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * Fakes of both Asset Banks for the tests: their addresses, a token response, and connectors with a mock client.
 */
final class FakeAssetBank
{
    public const CLOUD = 'https://example.assetbank.app/assetbank-example';

    public const LEGACY = 'http://assetbank.test:8080/asset-bank';

    public const CLIENT_ID = '0123456789abcdef0123456789abcdef';

    public const CLIENT_SECRET = 'secret-0123456789abcdef0123456789abcdef0123456789abcdef0123456789';

    /**
     * A token endpoint's answer.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function token(string $accessToken = 'access-1', array $overrides = []): MockResponse
    {
        return MockResponse::make([
            'access_token' => $accessToken,
            'token_type' => 'bearer',
            'expires_in' => 3600,
            'scope' => 'read write',
            ...$overrides,
        ]);
    }

    /**
     * A 201 Created with a Location header.
     */
    public static function created(string $path): MockResponse
    {
        return MockResponse::make('', 201, ['Location' => self::CLOUD.'/rest'.$path]);
    }

    /**
     * A cloud connector authorised by IP, so no token request is needed.
     *
     * @param  array<int|string, mixed>  $responses
     */
    public static function cloud(array $responses = []): CloudConnector
    {
        return (new CloudConnector(self::CLOUD, AuthMode::Ip, rateLimit: 0))->withMockClient(new MockClient($responses));
    }

    /**
     * A legacy connector.
     *
     * @param  array<int|string, mixed>  $responses
     */
    public static function legacy(array $responses = []): LegacyConnector
    {
        return (new LegacyConnector(self::LEGACY))->withMockClient(new MockClient($responses));
    }

    /**
     * The URL of an API path on the cloud.
     */
    public static function rest(string $path, string $base = self::CLOUD): string
    {
        return $base.'/rest'.$path;
    }
}
