<?php

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Legacy\Requests\Checkout\GetCheckoutRequest;
use FredBradley\AssetBank\Legacy\Requests\Checkout\LookupCheckoutRequest;
use FredBradley\AssetBank\Legacy\Requests\Checkout\UpdateCheckoutRequest;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockResponse;

it('checks an asset out and back in', function () {
    $connector = FakeAssetBank::legacy([
        LookupCheckoutRequest::class => MockResponse::make(['userId' => 0]),
        GetCheckoutRequest::class => MockResponse::make(['userId' => 0]),
        UpdateCheckoutRequest::class => MockResponse::make(['userId' => 8]),
    ]);

    expect($connector->checkout()->lookup(5)->isCheckedOut())->toBeFalse()
        ->and($connector->checkout()->isCheckedOut(5))->toBeFalse()
        ->and($connector->checkout()->checkOut(5, 8)->userId)->toBe(8);

    $connector->checkout()->checkIn(5);

    $mock = $connector->getMockClient();
    $mock->assertSent(fn ($request, $response) => $request instanceof LookupCheckoutRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true) === ['assetId' => 5]);
    $mock->assertSent(fn ($request, $response) => $request instanceof UpdateCheckoutRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true) === ['userId' => 0]
        && (string) $response->getPsrRequest()->getUri() === FakeAssetBank::LEGACY.'/rest/assets/5/checkout');
});

it('reads a lightbox\'s contents from the lightbox\'s own URL', function () {
    $connector = FakeAssetBank::legacy([MockResponse::make([
        ['url' => FakeAssetBank::LEGACY.'/rest/assets/1', 'attributes' => [['id' => 1, 'label' => 'title', 'value' => 'One']]],
    ])]);

    $contents = $connector->lightboxes()->contents(1, 2);

    expect($contents->first())->toBeInstanceOf(Asset::class)
        ->and($contents->first()->id())->toBe(1)
        ->and($contents->first()->value('title'))->toBe('One')
        ->and((string) $connector->getMockClient()->getLastPendingRequest()->getUrl())->toBe(FakeAssetBank::LEGACY.'/rest/users/1/lightboxes/2');
});

it('sends no credentials at all', function () {
    $connector = FakeAssetBank::legacy([MockResponse::make(['id' => 1])]);

    $connector->users()->get(1);

    expect($connector->getMockClient()->getLastPendingRequest()->headers()->get('Authorization'))->toBeNull();
});

it('finds a publishing action through the legacy redirect, and reads its log', function () {
    $connector = FakeAssetBank::legacy([
        MockResponse::make(['name' => 'Website', 'logUrl' => FakeAssetBank::LEGACY.'/rest/publishing-actions/2/log']),
        MockResponse::make(['events' => [['assetId' => 5, 'type' => 'PUBLISH']], 'nextStartSequence' => 3]),
        MockResponse::make(['events' => [['assetId' => 6, 'type' => 'UNPUBLISH']], 'nextStartSequence' => 4]),
        MockResponse::make(['events' => [], 'nextStartSequence' => 4]),
    ]);

    expect($connector->publishingActions()->lookup(2)->name)->toBe('Website')
        ->and($connector->publishingActions()->events(2)->pluck('assetId')->all())->toBe([5, 6]);

    expect($connector->getMockClient()->getLastPendingRequest()->query()->get('startSequence'))->toBe(4);
});
