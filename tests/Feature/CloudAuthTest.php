<?php

use FredBradley\AssetBank\Cloud\Auth\AccessToken;
use FredBradley\AssetBank\Cloud\Auth\AuthMode;
use FredBradley\AssetBank\Cloud\Auth\CacheTokenStore;
use FredBradley\AssetBank\Cloud\CloudConnector;
use FredBradley\AssetBank\Cloud\Requests\AuthenticatedUser\GetAuthenticatedUserRequest;
use FredBradley\AssetBank\Cloud\Requests\OAuth\GetTokenRequest;
use FredBradley\AssetBank\Cloud\Requests\OAuth\IntrospectTokenRequest;
use FredBradley\AssetBank\Exceptions\UnauthorizedException;
use FredBradley\AssetBank\Facades\AssetBank;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Illuminate\Support\Facades\Cache;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

$me = ['id' => 1, 'username' => 'application', 'url' => FakeAssetBank::CLOUD.'/rest/users/1'];

it('fetches a client credentials token once, caches it encrypted and sends it as a bearer token', function () use ($me) {
    $mock = MockClient::global([
        GetTokenRequest::class => FakeAssetBank::token('cc-token'),
        GetAuthenticatedUserRequest::class => MockResponse::make($me),
    ]);

    expect(AssetBank::users()->me()->username)->toBe('application');
    expect(AssetBank::cloud()->users()->me()->id)->toBe(1);

    $mock->assertSentCount(1, GetTokenRequest::class);
    $mock->assertSent(fn ($request, $response) => $request instanceof GetAuthenticatedUserRequest
        && $response->getPsrRequest()->getHeaderLine('Authorization') === 'Bearer cc-token');
    $mock->assertSent(function ($request, $response) {
        if (! $request instanceof GetTokenRequest) {
            return false;
        }

        parse_str((string) $response->getPsrRequest()->getBody(), $form);

        return (string) $response->getPsrRequest()->getUri() === FakeAssetBank::CLOUD.'/oauth/token'
            && $form === ['grant_type' => 'client_credentials', 'client_id' => FakeAssetBank::CLIENT_ID, 'client_secret' => FakeAssetBank::CLIENT_SECRET];
    });

    $cached = collect((fn () => $this->storage)->call(Cache::store()->getStore()))->map(fn ($item) => serialize($item))->implode('');
    expect($cached)->not->toContain('cc-token');
});

it('fetches a new token once after a 401 and sends the request again', function () use ($me) {
    $mock = MockClient::global([
        FakeAssetBank::token('first'),
        MockResponse::make(['error' => 'invalid_token'], 401),
        FakeAssetBank::token('second'),
        MockResponse::make($me),
    ]);

    expect(AssetBank::users()->me()->id)->toBe(1);

    $mock->assertSentCount(4);
    expect($mock->getLastPendingRequest()->headers()->get('Authorization'))->toBe('Bearer second');
});

it('gives up after one fresh token', function () {
    MockClient::global([
        FakeAssetBank::token('first'),
        MockResponse::make(['error' => 'invalid_token'], 401),
        FakeAssetBank::token('second'),
        MockResponse::make(['error_description' => 'Access token expired'], 401),
    ]);

    expect(fn () => AssetBank::users()->me())->toThrow(UnauthorizedException::class, 'Access token expired');
});

it('sends no Authorization header for an allow-listed IP', function () use ($me) {
    $connector = FakeAssetBank::cloud([MockResponse::make($me)]);

    $connector->users()->me();

    expect($connector->getMockClient()->getLastPendingRequest()->headers()->get('Authorization'))->toBeNull();
});

it('builds the authorization URL for the authorization code grant', function () {
    config()->set('assetbank.cloud.auth', 'authorization_code');

    $url = AssetBank::cloud()->oauth()->authorizationUrl('state-123');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith(FakeAssetBank::CLOUD.'/oauth/authorize?')
        ->and($query)->toMatchArray([
            'response_type' => 'code',
            'client_id' => FakeAssetBank::CLIENT_ID,
            'redirect_uri' => 'https://app.test/assetbank/callback',
            'state' => 'state-123',
        ]);
});

it('exchanges a code for a token, then refreshes and stores it when it expires', function () use ($me) {
    config()->set('assetbank.cloud.auth', 'authorization_code');

    $mock = MockClient::global([
        FakeAssetBank::token('user-1', ['refresh_token' => 'refresh-1', 'expires_in' => 30]),
        FakeAssetBank::token('user-2', ['refresh_token' => 'refresh-2']),
        MockResponse::make($me),
    ]);

    $token = AssetBank::cloud()->oauth()->exchangeCode('the-code');
    expect($token)->toBeInstanceOf(AccessToken::class)->and($token->refreshToken)->toBe('refresh-1');

    $store = new CacheTokenStore;
    $connector = AssetBank::cloud()->withToken($token, $store, 'user:42');
    $connector->users()->me();

    expect($store->get('user:42')?->accessToken)->toBe('user-2')
        ->and($store->get('user:42')?->refreshToken)->toBe('refresh-2')
        ->and($mock->getLastPendingRequest()->headers()->get('Authorization'))->toBe('Bearer user-2');

    $mock->assertSent(function ($request, $response) {
        parse_str((string) $response->getPsrRequest()->getBody(), $form);

        return ($form['grant_type'] ?? null) === 'refresh_token' && $form['refresh_token'] === 'refresh-1';
    });
});

it('needs a signed-in user for the authorization code grant', function () {
    config()->set('assetbank.cloud.auth', 'authorization_code');
    MockClient::global([]);

    expect(fn () => AssetBank::users()->me())->toThrow(LogicException::class);
});

it('introspects a token with HTTP basic authentication', function () {
    $mock = MockClient::global([
        IntrospectTokenRequest::class => MockResponse::make(['active' => true, 'client_id' => FakeAssetBank::CLIENT_ID, 'username' => 'jbloggs', 'exp' => 1767225600]),
    ]);

    $info = AssetBank::cloud()->oauth()->introspect('some-token');

    expect($info->isActive())->toBeTrue()->and($info->user())->toBe('jbloggs');
    $mock->assertSent(fn ($request, $response) => $response->getPsrRequest()->getHeaderLine('Authorization') === 'Basic '.base64_encode(FakeAssetBank::CLIENT_ID.':'.FakeAssetBank::CLIENT_SECRET)
        && (string) $response->getPsrRequest()->getUri() === FakeAssetBank::CLOUD.'/oauth/token_info');
});

it('refuses OAuth2 without client credentials', function () {
    expect(fn () => new CloudConnector(FakeAssetBank::CLOUD, AuthMode::ClientCredentials))->toThrow(InvalidArgumentException::class);
});

it('refuses to send credentials to another host', function () {
    MockClient::global([FakeAssetBank::token()]);

    expect(fn () => AssetBank::cloud()->follow('https://evil.example.com/rest/users/1'))->toThrow(InvalidArgumentException::class);
});
