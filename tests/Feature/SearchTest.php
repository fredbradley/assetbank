<?php

use Carbon\CarbonImmutable;
use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Data\AssetSummary;
use FredBradley\AssetBank\Enums\Orientation;
use FredBradley\AssetBank\Enums\Promoted;
use FredBradley\AssetBank\Query\AssetSearch;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockResponse;

$result = fn (int $id) => ['id' => $id, 'url' => FakeAssetBank::rest('/assets/'.$id), 'dateLastModifiedTimestamp' => 1700000000000];

it('builds asset search parameters as Asset Bank names them', function () {
    $search = AssetSearch::make()
        ->keywords('chapel')
        ->attribute(7, 'Summer')
        ->addedBetween(CarbonImmutable::create(2024, 9, 1), '31/12/2024')
        ->assetIds(1, 10)
        ->orientation(Orientation::Landscape)
        ->inFolders(3, 4)
        ->includeSubfolders()
        ->promoted(Promoted::Both)
        ->asUser('jbloggs')
        ->sortBy(5, descending: true);

    expect($search->toArray())->toBe([
        'keywords' => 'chapel',
        'attribute_7' => 'Summer',
        'dateAddedLower' => '01/09/2024',
        'dateAddedUpper' => '31/12/2024',
        'assetIds' => '1-10',
        'orientation' => 1,
        'permissionCategoryForm.categoryIds' => [3, 4],
        'includeImplicitCategoryMembers' => true,
        'promoted' => 'both',
        'username' => 'jbloggs',
        'sortAttributeId' => 5,
        'sortDescending' => true,
    ])->and($search->request()->query()->all())->toMatchArray([
        'permissionCategoryForm.categoryIds' => '3,4',
        'includeImplicitCategoryMembers' => 'true',
    ]);
});

it('gets a page of results', function () use ($result) {
    $connector = FakeAssetBank::cloud([MockResponse::make([$result(1), $result(2)])]);

    $results = $connector->assets()->search(['keywords' => 'chapel'])->page(2)->pageSize(2)->get();

    expect($results)->toHaveCount(2)
        ->and($results->first())->toBeInstanceOf(AssetSummary::class)
        ->and($results->first()->dateLastModifiedTimestamp?->getTimestamp())->toBe(1700000000)
        ->and($connector->getMockClient()->getLastPendingRequest()->query()->all())->toBe(['keywords' => 'chapel', 'page' => 2, 'pageSize' => 2]);
});

it('pages through every result, stopping at a short page', function () use ($result) {
    $connector = FakeAssetBank::cloud([
        MockResponse::make([$result(1), $result(2)]),
        MockResponse::make([$result(3)]),
    ]);

    $ids = $connector->assets()->search()->keywords('chapel')->lazy(2)->map(fn (AssetSummary $asset) => $asset->id)->all();

    expect($ids)->toBe([1, 2, 3]);
    $connector->getMockClient()->assertSentCount(2);
    expect($connector->getMockClient()->getLastPendingRequest()->query()->get('page'))->toBe(1);
});

it('refuses a search with no parameters', function () {
    expect(fn () => FakeAssetBank::cloud()->assets()->search()->pageSize(5)->get())->toThrow(LogicException::class, 'at least one parameter')
        ->and(fn () => AssetSearch::make()->keywords('x')->get())->toThrow(LogicException::class, 'no connector');
});

it('searches users', function () {
    $connector = FakeAssetBank::legacy([MockResponse::make([['id' => 8, 'username' => 'jbloggs', 'forename' => 'Jo', 'surname' => 'Bloggs']])]);

    $user = $connector->users()->search()->surname('Bloggs')->includeHidden()->first();

    expect($user?->fullName())->toBe('Jo Bloggs')
        ->and($connector->getMockClient()->getLastPendingRequest()->query()->all())->toBe(['surname' => 'Bloggs', 'includeHidden' => 'true']);
});

it('searches the folder tree in a language, and flattens it', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make([
        ['id' => 1, 'name' => 'Racine', 'children' => [['id' => 2, 'name' => 'Images', 'children' => [['id' => 3, 'name' => 'Été']]]]],
    ])]);

    $folders = $connector->folders()->tree()->under(1)->withCounts()->in('fr')->flat();

    expect($folders->map(fn (AccessLevel $folder) => $folder->name)->all())->toBe(['Racine', 'Images', 'Été']);

    $request = $connector->getMockClient()->getLastPendingRequest();
    expect($request->headers()->get('Accept-Language'))->toBe('fr')
        ->and($request->query()->all())->toBe(['parentId' => 1, 'count' => 'true']);
});
