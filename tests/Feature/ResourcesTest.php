<?php

use FredBradley\AssetBank\Cloud\Requests\Lightboxes\AddLightboxAssetRequest;
use FredBradley\AssetBank\Data\Attribute;
use FredBradley\AssetBank\Data\PendingApproval;
use FredBradley\AssetBank\Data\User;
use FredBradley\AssetBank\Exceptions\ConflictException;
use FredBradley\AssetBank\Requests\Attributes\GetAttributesRequest;
use FredBradley\AssetBank\Requests\Users\CreateUserRequest;
use FredBradley\AssetBank\Requests\Users\GetUserRequest;
use FredBradley\AssetBank\Requests\Users\UpdateUserRequest;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockResponse;

it('lists URLs, ids and objects from a base resource, fetching objects only as needed', function () {
    $connector = FakeAssetBank::cloud([
        MockResponse::make([FakeAssetBank::rest('/attributes/1'), FakeAssetBank::rest('/attributes/2')]),
        MockResponse::make([FakeAssetBank::rest('/attributes/1'), FakeAssetBank::rest('/attributes/2')]),
        MockResponse::make(['id' => 1, 'label' => 'Title']),
    ]);

    expect($connector->attributes()->ids()->all())->toBe([1, 2]);

    $first = $connector->attributes()->all()->first();

    expect($first)->toBeInstanceOf(Attribute::class)->and($first->label)->toBe('Title');
    $connector->getMockClient()->assertSentCount(3);
    $connector->getMockClient()->assertSentCount(2, GetAttributesRequest::class);
});

it('creates a user and fills in their details', function () {
    $connector = FakeAssetBank::cloud([
        CreateUserRequest::class => MockResponse::make('', 201, ['Location' => FakeAssetBank::rest('/users/238')]),
        GetUserRequest::class => MockResponse::make(['id' => 238, 'username' => 'jbloggs']),
        UpdateUserRequest::class => MockResponse::make(['id' => 238, 'username' => 'jbloggs', 'forename' => 'Jo']),
    ]);

    $user = $connector->users()->create('jbloggs', ['forename' => 'Jo', 'groupIds' => [2]]);

    expect($user)->toBeInstanceOf(User::class)->and($user->forename)->toBe('Jo');
    $connector->getMockClient()->assertSent(fn ($request, $response) => $request instanceof UpdateUserRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true) === ['id' => 238, 'username' => 'jbloggs', 'forename' => 'Jo', 'groupIds' => [2]]);
    expect($connector->getMockClient()->getRecordedResponses()[0]->getPsrRequest()->getUri()->getQuery())->toBe('username=jbloggs');
});

it('adds an asset to a lightbox by id, and reports a duplicate lightbox', function () {
    $connector = FakeAssetBank::cloud([
        AddLightboxAssetRequest::class => FakeAssetBank::created('/users/1/lightboxes/13/contents/5'),
        MockResponse::make(['message' => 'A lightbox with that name already exists'], 409),
    ]);

    $connector->lightboxes()->add(1, 13, 5);

    $connector->getMockClient()->assertSent(fn ($request, $response) => $request instanceof AddLightboxAssetRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true) === ['url' => FakeAssetBank::rest('/assets/5')]);

    expect(fn () => $connector->lightboxes()->create(1, 'Favourites'))->toThrow(ConflictException::class);
});

it('creates a folder under a parent by id, and approves a pending upload', function () {
    $connector = FakeAssetBank::cloud([
        FakeAssetBank::created('/access-levels/9'),
        MockResponse::make([['assetInstanceUrl' => FakeAssetBank::rest('/assets/453'), 'assetApprovalUrl' => FakeAssetBank::rest('/assets/453/approve')]]),
        MockResponse::make('', 200),
    ]);

    expect($connector->folders()->create('Images', 1, ['description' => 'Photos'])->id())->toBe(9);

    $pending = $connector->pendingApprovals()->all();
    expect($pending->first())->toBeInstanceOf(PendingApproval::class);

    $connector->pendingApprovals()->approve($pending->first());

    $requests = collect($connector->getMockClient()->getRecordedResponses())->map(fn ($response) => $response->getPsrRequest());
    expect(json_decode((string) $requests[0]->getBody(), true))->toBe(['name' => 'Images', 'description' => 'Photos', 'parent' => FakeAssetBank::rest('/access-levels/1')])
        ->and($requests[2]->getMethod().' '.$requests[2]->getUri())->toBe('POST '.FakeAssetBank::rest('/assets/453/approve'));
});

it('gets a signed content URL and a conversion', function () {
    $connector = FakeAssetBank::cloud([
        MockResponse::make("https://s3.example.com/file?sig=1\n", 200, ['Content-Type' => 'text/plain']),
        MockResponse::make('png-bytes', 200),
    ]);

    expect($connector->assets()->contentUrl(462))->toBe('https://s3.example.com/file?sig=1')
        ->and((string) $connector->assets()->conversion(1, ['width' => 200, 'format' => 'png', 'cropToFit' => true]))->toBe('png-bytes')
        ->and($connector->getMockClient()->getLastPendingRequest()->query()->all())->toBe(['width' => 200, 'format' => 'png', 'cropToFit' => 'true']);
});
