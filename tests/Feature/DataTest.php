<?php

use FredBradley\AssetBank\Data\AccessLevel;
use FredBradley\AssetBank\Data\ApiRoot;
use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Data\AssetSummary;
use FredBradley\AssetBank\Data\Attribute;
use FredBradley\AssetBank\Data\CheckoutStatus;
use FredBradley\AssetBank\Data\CreatedResource;
use FredBradley\AssetBank\Data\PublishingLog;
use FredBradley\AssetBank\Enums\AssetKind;
use FredBradley\AssetBank\Enums\AttributeType;
use FredBradley\AssetBank\Enums\PublishingEventType;

$asset = [
    'url' => 'https://example.assetbank.app/ab/rest/assets/464',
    'contentUrl' => 'https://example.assetbank.app/ab/rest/assets/464/content',
    'type' => 'image',
    'submitted' => true,
    'accessLevelIds' => [3, 4],
    'attributes' => [
        ['id' => 1, 'name' => 'title', 'label' => 'Title', 'value' => 'Chapel'],
        ['id' => 8, 'name' => 'dateAdded', 'value' => '17/03/2011 16:05:02'],
        ['id' => 9, 'name' => 'originalFilename', 'value' => 'chapel.jpg'],
    ],
    'somethingNew' => 'kept',
];

it('hydrates an asset and reads its attributes', function () use ($asset) {
    $model = Asset::from($asset);

    expect($model->id())->toBe(464)
        ->and($model->kind())->toBe(AssetKind::Image)
        ->and($model->title())->toBe('Chapel')
        ->and($model->originalFilename())->toBe('chapel.jpg')
        ->and($model->value('Title'))->toBe('Chapel')
        ->and($model->attribute(8)?->asDate()?->format('Y-m-d H:i:s'))->toBe('2011-03-17 16:05:02')
        ->and($model->extra)->toBe(['somethingNew' => 'kept'])
        ->and($model->toArray())->toHaveKey('somethingNew', 'kept');
});

it('changes attributes immutably, ready to PUT back', function () use ($asset) {
    $model = Asset::from($asset);
    $changed = $model->withAttributes(['title' => 'Chapel at dusk', 1 => 'Chapel at night']);

    expect($model->title())->toBe('Chapel')
        ->and($changed->title())->toBe('Chapel at night')
        ->and($changed->jsonSerialize()['attributes'][0]['value'])->toBe('Chapel at night')
        ->and(fn () => $model->withAttribute('nope', 'x'))->toThrow(InvalidArgumentException::class);
});

it('reads dates, enums and ids from the other models', function () {
    expect(AssetSummary::from(['dateLastModifiedTimestamp' => 1700000000123])->dateLastModifiedTimestamp?->getTimestamp())->toBe(1700000000)
        ->and(Attribute::from(['id' => 3, 'typeId' => 7, 'staticName' => 'keywords'])->type())->toBe(AttributeType::from(7))
        ->and(Attribute::from(['id' => 3, 'staticName' => 'keywords'])->isSystem())->toBeTrue()
        ->and(CreatedResource::from(['url' => 'https://x.test/rest/temp-chunked-files/067e6162-3b6f'])->identifier())->toBe('067e6162-3b6f')
        ->and(CheckoutStatus::from(['userId' => 0])->isCheckedOut())->toBeFalse()
        ->and(CheckoutStatus::from(['userId' => 8])->isCheckedOut())->toBeTrue();
});

it('reads a publishing log under either API\'s name for the next sequence', function () {
    $legacy = PublishingLog::from(['events' => [['assetId' => 5, 'type' => 'PUBLISH']], 'nextStartSequence' => 12]);
    $cloud = PublishingLog::from(['events' => [], 'startSequence' => 13]);

    expect($legacy->next())->toBe(12)
        ->and($legacy->events?->first()?->type)->toBe(PublishingEventType::Publish)
        ->and($cloud->next())->toBe(13);
});

it('walks a folder tree and the API root', function () {
    $tree = AccessLevel::from(['id' => 1, 'children' => [['id' => 2, 'parent' => 'https://x.test/rest/access-levels/1', 'children' => [['id' => 3]]]]]);
    $root = ApiRoot::from(['api_name' => 'Asset Bank', 'api_version_1_3' => ['assetsUrl' => 'https://x.test/rest/assets']]);

    expect($tree->flatten()->pluck('id')->all())->toBe([1, 2, 3])
        ->and($tree->children?->first()?->parentId())->toBe(1)
        ->and($root->url('assetsUrl'))->toBe('https://x.test/rest/assets')
        ->and($root->versions())->toBe(['api_version_1_3']);
});
