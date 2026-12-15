<?php

use FredBradley\AssetBank\Cloud\Auth\AuthMode;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Data\SignedUrl;
use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Exceptions\RateLimitedException;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use FredBradley\AssetBank\Legacy\LegacyConnector;
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use FredBradley\AssetBank\Requests\Content\GetAssetContentRequest;
use FredBradley\AssetBank\Requests\Root\GetRootRequest;
use FredBradley\AssetBank\Requests\SignUrl\SignUrlRequest;
use FredBradley\AssetBank\Requests\Users\CreateUserRequest;
use FredBradley\AssetBank\Requests\Users\GetUserRequest;
use FredBradley\AssetBank\Support\Throttle;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('strips a trailing /rest from the address and sends JSON headers', function () {
    $connector = new LegacyConnector(FakeAssetBank::LEGACY.'/rest/');
    $connector->withMockClient(new MockClient([MockResponse::make(['id' => 1])]));

    $connector->assets()->get(1);

    expect($connector->url())->toBe(FakeAssetBank::LEGACY)
        ->and($connector->getMockClient()->getLastPendingRequest()->headers()->get('Accept'))->toBe('application/json');
});

it('reads a created object from the Location header, and a signed URL from a 303 without following it', function () {
    $connector = FakeAssetBank::cloud([
        CreateUserRequest::class => MockResponse::make('', 201, ['Location' => FakeAssetBank::rest('/users/238')]),
        SignUrlRequest::class => MockResponse::make('', 303, ['Location' => FakeAssetBank::rest('/assets/17/content?expires=1&signature=abc')]),
    ]);

    $created = $connector->send(new CreateUserRequest('jbloggs'))->dto();
    $signed = $connector->signUrl(FakeAssetBank::rest('/assets/17/content'), 3600);

    expect($created)->toBeInstanceOf(CreatedResource::class)->and($created->id())->toBe(238)
        ->and($signed)->toBeInstanceOf(SignedUrl::class)->and($signed->url)->toContain('signature=abc')
        ->and((new SignUrlRequest('x'))->config()->get('allow_redirects'))->toBeFalse()
        ->and((new GetAssetContentRequest(1))->config()->get('allow_redirects'))->toBeNull()
        ->and((new GetAssetContentRequest(1))->config()->get('timeout'))->toEqual(300);
});

it('retries a GET after a 429 and a server error', function () {
    config()->set('assetbank.retries.times', 2);
    config()->set('assetbank.retries.interval_ms', 0);

    $connector = FakeAssetBank::cloud([
        MockResponse::make(['message' => 'Too many requests'], 429),
        MockResponse::make('', 503),
        MockResponse::make(['url' => FakeAssetBank::rest('/assets/5')]),
    ]);

    expect($connector->assets()->get(5)->id())->toBe(5);
    $connector->getMockClient()->assertSentCount(3);
});

it('does not retry a POST after a server error, and reports a 429 when retries run out', function () {
    config()->set('assetbank.retries.times', 1);
    config()->set('assetbank.retries.interval_ms', 0);

    $post = FakeAssetBank::cloud([MockResponse::make('', 500), FakeAssetBank::created('/assets/9')]);
    expect(fn () => $post->assets()->create(3))->toThrow(ServerErrorException::class);
    $post->getMockClient()->assertSentCount(1);

    $limited = FakeAssetBank::cloud([MockResponse::make('', 429), MockResponse::make('', 429)]);
    expect(fn () => $limited->assets()->get(5))->toThrow(RateLimitedException::class);
    $limited->getMockClient()->assertSentCount(2);
});

it('spaces requests out to the rate limit', function () {
    $waits = [];
    Throttle::sleepUsing(function (int $microseconds) use (&$waits) {
        $waits[] = $microseconds;
    });

    $connector = (new CloudConnector('https://throttled.assetbank.app/ab', AuthMode::Ip, rateLimit: 2))
        ->withMockClient(new MockClient([MockResponse::make(['id' => 1]), MockResponse::make(['id' => 1])]));

    $connector->send(new GetAssetRequest(1));
    $connector->send(new GetAssetRequest(1));

    expect($waits)->toHaveCount(1)->and($waits[0])->toBeGreaterThan(400_000)->toBeLessThanOrEqual(500_000);
});

it('finds resources from the API root when discovery is on, and caches the root', function () {
    config()->set('assetbank.discovery.enabled', true);

    $connector = FakeAssetBank::cloud([
        GetRootRequest::class => MockResponse::make(['api_name' => 'Asset Bank', 'api_version_1_3' => [
            'assetsUrl' => FakeAssetBank::rest('/v1.2/assets'),
            'usersUrl' => 'https://elsewhere.example.com/rest/users',
        ]]),
        GetAssetRequest::class => MockResponse::make(['id' => 464]),
        GetUserRequest::class => MockResponse::make(['id' => 1]),
    ]);

    $connector->assets()->get(464);
    $connector->assets()->get(464);
    $connector->users()->get(1);

    $mock = $connector->getMockClient();
    $mock->assertSentCount(1, GetRootRequest::class);

    $urls = collect($mock->getRecordedResponses())->map(fn ($response) => (string) $response->getPsrRequest()->getUri())->all();
    expect($urls)->toContain(FakeAssetBank::rest('/v1.2/assets/464'))
        ->and($urls)->toContain(FakeAssetBank::rest('/users/1'))
        ->and($connector->discovery()->urls())->toBe(['assetsUrl' => FakeAssetBank::rest('/v1.2/assets')]);
});

it('follows any URL Asset Bank gave out, as a model', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make(['id' => 3, 'username' => 'admin'])]);

    $user = $connector->follow(FakeAssetBank::rest('/users/3'), User::class);

    expect($user->username)->toBe('admin')
        ->and((string) $connector->getMockClient()->getLastPendingRequest()->getUrl())->toBe(FakeAssetBank::rest('/users/3'));
});

it('caches GET responses when caching is on, and never caches searches', function () {
    config()->set('assetbank.cache.enabled', true);

    $connector = FakeAssetBank::cloud([
        MockResponse::make(['url' => FakeAssetBank::rest('/assets/1')]),
        MockResponse::make([['id' => 1]]),
        MockResponse::make([['id' => 1]]),
    ]);

    $connector->assets()->get(1);
    $connector->assets()->get(1);
    $connector->assets()->search()->keywords('x')->get();
    $connector->assets()->search()->keywords('x')->get();

    $connector->getMockClient()->assertSentCount(3);
});
