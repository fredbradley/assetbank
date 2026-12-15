<?php

use FredBradley\AssetBank\AssetBankService;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Cloud\Resources\AssetResource as CloudAssetResource;
use FredBradley\AssetBank\Enums\Variant;
use FredBradley\AssetBank\Facades\AssetBank;
use FredBradley\AssetBank\Legacy\LegacyConnector;
use FredBradley\AssetBank\Legacy\Resources\CheckoutResource;
use FredBradley\AssetBank\Resources\AssetResource;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;

it('registers the service and the facade', function () {
    expect(app('assetbank'))->toBeInstanceOf(AssetBankService::class)
        ->and(app(AssetBankService::class))->toBe(app('assetbank'))
        ->and(AssetBank::cloud())->toBeInstanceOf(CloudConnector::class)
        ->and(AssetBank::legacy())->toBeInstanceOf(LegacyConnector::class);
});

it('builds each connector from config', function () {
    expect(AssetBank::cloud()->url())->toBe(FakeAssetBank::CLOUD)
        ->and(AssetBank::cloud()->resolveBaseUrl())->toBe(FakeAssetBank::CLOUD.'/rest')
        ->and(AssetBank::cloud()->clientId())->toBe(FakeAssetBank::CLIENT_ID)
        ->and(AssetBank::legacy()->url())->toBe(FakeAssetBank::LEGACY)
        ->and(AssetBank::legacy()->variant())->toBe(Variant::Legacy);
});

it('forwards calls to the default variant', function () {
    expect(AssetBank::assets())->toBeInstanceOf(CloudAssetResource::class);

    config()->set('assetbank.default', 'legacy');
    app()->forgetInstance('assetbank');
    AssetBank::clearResolvedInstances();

    expect(AssetBank::assets())->toBeInstanceOf(AssetResource::class)->not->toBeInstanceOf(CloudAssetResource::class)
        ->and(AssetBank::checkout())->toBeInstanceOf(CheckoutResource::class);
});

it('offers only what each API has', function () {
    expect(method_exists(AssetBank::legacy(), 'assetTypes'))->toBeFalse()
        ->and(method_exists(AssetBank::legacy()->folders(), 'create'))->toBeFalse()
        ->and(method_exists(AssetBank::cloud(), 'checkout'))->toBeFalse()
        ->and(fn () => AssetBank::cloud()->checkout())->toThrow(BadMethodCallException::class);
});

it('connects to a named connection', function () {
    config()->set('assetbank.connections.archive', [
        'legacy' => ['url' => 'http://archive.test/asset-bank/rest/'],
        'cloud' => ['url' => 'https://archive.assetbank.app/ab', 'auth' => 'ip'],
    ]);

    expect(AssetBank::legacy('archive')->url())->toBe('http://archive.test/asset-bank')
        ->and(AssetBank::cloud('archive')->url())->toBe('https://archive.assetbank.app/ab');
});

it('explains a missing or wrong setting', function () {
    config()->set('assetbank.cloud.url', null);
    expect(fn () => AssetBank::cloud())->toThrow(InvalidArgumentException::class, 'ASSETBANK_CLOUD_URL');

    config()->set('assetbank.cloud.url', FakeAssetBank::CLOUD);
    config()->set('assetbank.cloud.client_secret', null);
    expect(fn () => AssetBank::cloud())->toThrow(InvalidArgumentException::class, 'ASSETBANK_CLIENT_SECRET');

    config()->set('assetbank.cloud.auth', 'password');
    expect(fn () => AssetBank::cloud())->toThrow(InvalidArgumentException::class, 'client_credentials, authorization_code or ip');

    expect(fn () => AssetBank::legacy('nope'))->toThrow(InvalidArgumentException::class, 'nope')
        ->and(fn () => new LegacyConnector('not a url'))->toThrow(InvalidArgumentException::class);
});

it('never prints or serialises its secrets', function () {
    $connector = AssetBank::cloud();

    expect(print_r($connector, true))->not->toContain(FakeAssetBank::CLIENT_SECRET)
        ->and(fn () => serialize($connector))->toThrow(LogicException::class);
});
