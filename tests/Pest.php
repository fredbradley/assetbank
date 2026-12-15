<?php

use FredBradley\AssetBank\Tests\LiveTestCase;
use FredBradley\AssetBank\Tests\TestCase;
use Saloon\Config;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Every test boots the package in Testbench with an array cache. No request may reach a real Asset Bank: anything
| sent without a mock client throws a StrayRequestException. Fake Asset Bank with Tests\Helpers\FakeAssetBank.
|
| The exception is tests/Live, which reads a real Asset Bank from .env and is only run by `composer test:live`.
|
*/

Config::preventStrayRequests();

pest()->extend(TestCase::class)->in('Feature', 'Spec');
pest()->extend(LiveTestCase::class)->in('Live');
