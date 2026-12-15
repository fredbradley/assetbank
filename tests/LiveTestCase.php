<?php

namespace FredBradley\AssetBank\Tests;

use Dotenv\Dotenv;
use FredBradley\AssetBank\AssetBankServiceProvider;
use FredBradley\AssetBank\Facades\AssetBank;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Saloon\Config;

/**
 * The base for the live smoke tests in tests/Live, which talk to a real Asset Bank. They read the package's own .env
 * (copied from .env.example) and only ever read: nothing is created, changed or deleted. They are not in the default
 * test suite, so `composer test` and CI never run them; run them with `composer test:live`.
 */
abstract class LiveTestCase extends BaseTestCase
{
    /** Hosts in .env.example, which mean the address hasn't been filled in. */
    private const array PLACEHOLDER_HOSTS = ['example.assetbank.app', 'assetbank.example.internal'];

    protected function setUp(): void
    {
        parent::setUp();

        // tests/Pest.php stops every request that has no mock client; these tests are meant to reach Asset Bank.
        Config::allowStrayRequests();
    }

    protected function tearDown(): void
    {
        Config::preventStrayRequests();

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [AssetBankServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['AssetBank' => AssetBank::class];
    }

    protected function defineEnvironment($app): void
    {
        Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

        // Read the package's config again now that .env is loaded, whichever order Testbench booted things in.
        $app['config']->set('assetbank', require dirname(__DIR__).'/config/assetbank.php');
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('cache.default', 'array');
    }

    /**
     * Skips the test unless .env gives a real address for this kind of Asset Bank.
     *
     * @param  'cloud'|'legacy'  $variant
     */
    protected function requireInstance(string $variant): void
    {
        $url = (string) config("assetbank.$variant.url");
        $host = (string) parse_url($url, PHP_URL_HOST);

        if ($host === '' || in_array($host, self::PLACEHOLDER_HOSTS, true)) {
            $this->markTestSkipped('Set ASSETBANK_'.strtoupper($variant).'_URL in .env to run the '.$variant.' smoke tests.');
        }

        if ($variant === 'cloud' && config('assetbank.cloud.auth') === 'authorization_code') {
            $this->markTestSkipped('The smoke tests sign in as the application: set ASSETBANK_CLOUD_AUTH to client_credentials or ip.');
        }
    }
}
