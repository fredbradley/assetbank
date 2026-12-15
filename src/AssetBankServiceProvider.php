<?php

namespace FredBradley\AssetBank;

use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Registers config/assetbank.php, the assetbank:install command (which publishes it) and the AssetBankService
 * singleton the AssetBank facade resolves.
 */
class AssetBankServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('assetbank')
            ->hasConfigFile('assetbank')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command->publishConfigFile();
            });

        $this->app->singleton('assetbank', fn ($app) => new AssetBankService);
        $this->app->alias('assetbank', AssetBankService::class);
    }
}
