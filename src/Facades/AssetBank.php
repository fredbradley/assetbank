<?php

namespace FredBradley\AssetBank\Facades;

use FredBradley\AssetBank\AssetBankService;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Legacy\LegacyConnector;
use Illuminate\Support\Facades\Facade;

/**
 * The Asset Banks configured in config/assetbank.php.
 *
 *     AssetBank::cloud()->assets()->get(464);       // the hosted Asset Bank
 *     AssetBank::legacy()->users()->search(...);     // the on-premise one
 *     AssetBank::assets()->get(464);                 // the default (assetbank.default)
 *
 * Methods the service doesn't have go to the default connector, so every resource and method of CloudConnector (or
 * LegacyConnector, when assetbank.default is "legacy") is available here.
 *
 * @method static CloudConnector cloud(?string $connection = null) The hosted Asset Bank: the default one, or a named connection's.
 * @method static LegacyConnector legacy(?string $connection = null) The on-premise Asset Bank: the default one, or a named connection's.
 * @method static CloudConnector|LegacyConnector connector(?string $connection = null) The default kind of Asset Bank (assetbank.default).
 *
 * @mixin CloudConnector
 *
 * @see AssetBankService
 * @see CloudConnector
 * @see LegacyConnector
 */
class AssetBank extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'assetbank';
    }
}
