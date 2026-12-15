<?php

namespace FredBradley\AssetBank\Tests;

use FredBradley\AssetBank\AssetBankServiceProvider;
use FredBradley\AssetBank\Facades\AssetBank;
use FredBradley\AssetBank\Support\Throttle;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Saloon\Http\Faking\MockClient;

abstract class TestCase extends BaseTestCase
{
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
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('assetbank.default', 'cloud');
        $app['config']->set('assetbank.cloud.url', FakeAssetBank::CLOUD);
        $app['config']->set('assetbank.cloud.auth', 'client_credentials');
        $app['config']->set('assetbank.cloud.client_id', FakeAssetBank::CLIENT_ID);
        $app['config']->set('assetbank.cloud.client_secret', FakeAssetBank::CLIENT_SECRET);
        $app['config']->set('assetbank.cloud.redirect_uri', 'https://app.test/assetbank/callback');
        $app['config']->set('assetbank.cloud.rate_limit', 0);
        $app['config']->set('assetbank.legacy.url', FakeAssetBank::LEGACY);
        $app['config']->set('assetbank.retries.times', 0);
    }

    protected function tearDown(): void
    {
        MockClient::destroyGlobal();
        Throttle::sleepUsing(null);

        parent::tearDown();
    }
}
