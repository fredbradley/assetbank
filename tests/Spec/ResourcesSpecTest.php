<?php

use FredBradley\AssetBank\AssetBankConnector;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockResponse;

/*
 * Each resource call, the request it sends and an answer for it. Calls that page or follow URLs are tested in
 * Feature; this checks the plain ones all reach the method and path ENDPOINTS.md gives.
 */
$one = fn () => MockResponse::make(['url' => 'https://example.test/rest/x/1', 'id' => 1, 'name' => 'x']);
$list = fn () => MockResponse::make([['url' => 'https://example.test/rest/x/1', 'id' => 1]]);
$urls = fn () => MockResponse::make(['https://example.test/rest/x/1']);
$none = fn () => MockResponse::make('', 204);
$noUrls = fn () => MockResponse::make([]);
$bytes = fn () => MockResponse::make('bytes', 200);
$created = fn () => MockResponse::make('', 201, ['Location' => FakeAssetBank::CLOUD.'/rest/x/067e6162']);

$calls = [
    // shared, on both connectors
    'attributes urls' => ['both', fn (AssetBankConnector $c) => $c->attributes()->urls(), $urls, 'GET /attributes'],
    'attributes get' => ['both', fn ($c) => $c->attributes()->get(3), $one, 'GET /attributes/3'],
    'attributes find' => ['both', fn ($c) => $c->attributes()->find(3), $one, 'GET /attributes/3'],
    'attributes values' => ['both', fn ($c) => $c->attributes()->values(21), $list, 'GET /attributes/21/list-attribute-values'],
    'attributes value' => ['both', fn ($c) => $c->attributes()->value(4), $one, 'GET /list-attribute-values/4'],
    'groups urls' => ['both', fn ($c) => $c->displayAttributeGroups()->urls(), $urls, 'GET /display-attribute-groups'],
    'groups ids' => ['both', fn ($c) => $c->displayAttributeGroups()->ids(), $urls, 'GET /display-attribute-groups'],
    'groups all' => ['both', fn ($c) => $c->displayAttributeGroups()->all()->all(), $noUrls, 'GET /display-attribute-groups'],
    'groups get' => ['both', fn ($c) => $c->displayAttributeGroups()->get(1), $one, 'GET /display-attribute-groups/1'],
    'groups find' => ['both', fn ($c) => $c->displayAttributeGroups()->find(1), $one, 'GET /display-attribute-groups/1'],
    'users urls' => ['both', fn ($c) => $c->users()->urls(), $urls, 'GET /users'],
    'users get' => ['both', fn ($c) => $c->users()->get(8), $one, 'GET /users/8'],
    'users find' => ['both', fn ($c) => $c->users()->find(8), $one, 'GET /users/8'],
    'users update' => ['both', fn ($c) => $c->users()->update(8, ['forename' => 'Jo']), $one, 'PUT /users/8'],
    'users delete' => ['both', fn ($c) => $c->users()->delete(8), $none, 'DELETE /users/8'],
    'users lightboxes' => ['both', fn ($c) => $c->users()->lightboxes(8), $list, 'GET /users/8/lightboxes'],
    'lightboxes all' => ['both', fn ($c) => $c->lightboxes()->all(8), $list, 'GET /users/8/lightboxes'],
    'categories tree' => ['both', fn ($c) => $c->categories()->tree()->visibleTo(8)->get(), $list, 'GET /category-search'],
    'publishing get' => ['both', fn ($c) => $c->publishingActions()->get(2), $one, 'GET /publishing-actions/2'],
    'publishing find' => ['both', fn ($c) => $c->publishingActions()->find(2), $one, 'GET /publishing-actions/2'],
    'temp create' => ['both', fn ($c) => $c->tempChunkedFiles()->create(), $created, 'POST /temp-chunked-files'],
    'temp chunk' => ['both', fn ($c) => $c->tempChunkedFiles()->chunk('067e6162', 0, 'bytes'), $none, 'PUT /temp-chunked-files/067e6162/0'],
    'temp content' => ['both', fn ($c) => $c->tempChunkedFiles()->content('067e6162'), $bytes, 'GET /temp-chunked-files/067e6162'],
    'temp delete' => ['both', fn ($c) => $c->tempChunkedFiles()->delete('067e6162'), $none, 'DELETE /temp-chunked-files/067e6162'],
    'assets content' => ['both', fn ($c) => $c->assets()->content(5), $bytes, 'GET /assets/5/content'],
    'assets delete' => ['both', fn ($c) => $c->assets()->delete(5), $none, 'DELETE /assets/5'],
    'root' => ['both', fn ($c) => $c->root(), $one, 'GET /'],

    // the cloud's own
    'cloud keyword urls' => ['cloud', fn ($c) => $c->attributes()->keywordUrls(701), $urls, 'GET /attributes/701/keywords'],
    'cloud keyword' => ['cloud', fn ($c) => $c->attributes()->keyword(701, 767), $one, 'GET /attributes/701/keywords/767'],
    'cloud keywords' => ['cloud', fn ($c) => $c->attributes()->keywords(701)->all(), $noUrls, 'GET /attributes/701/keywords'],
    'cloud add value' => ['cloud', fn ($c) => $c->attributes()->addValue(30, 'Delete'), $created, 'POST /attributes/30/list-attribute-values'],
    'cloud delete value' => ['cloud', fn ($c) => $c->attributes()->deleteValue(30), $none, 'DELETE /list-attribute-values/30'],
    'cloud folders urls' => ['cloud', fn ($c) => $c->folders()->urls(), $urls, 'GET /access-levels'],
    'cloud folders ids' => ['cloud', fn ($c) => $c->folders()->ids(), $urls, 'GET /access-levels'],
    'cloud folders get' => ['cloud', fn ($c) => $c->folders()->get(1), $one, 'GET /access-levels/1'],
    'cloud folders find' => ['cloud', fn ($c) => $c->accessLevels()->find(1), $one, 'GET /access-levels/1'],
    'cloud folders update' => ['cloud', fn ($c) => $c->folders()->update(1, ['name' => 'Docs']), $one, 'PUT /access-levels/1'],
    'cloud folders delete' => ['cloud', fn ($c) => $c->folders()->delete(1), $none, 'DELETE /access-levels/1'],
    'cloud folders image' => ['cloud', fn ($c) => $c->folders()->image(1), $bytes, 'GET /access-levels/1/image'],
    'cloud folders set image' => ['cloud', fn ($c) => $c->folders()->setImage(1, 'bytes', 'i.jpg'), $none, 'PUT /access-levels/1/image'],
    'cloud folders delete image' => ['cloud', fn ($c) => $c->folders()->deleteImage(1), $none, 'DELETE /access-levels/1/image'],
    'cloud categories urls' => ['cloud', fn ($c) => $c->categories()->urls(), $urls, 'GET /categories'],
    'cloud categories ids' => ['cloud', fn ($c) => $c->categories()->ids(), $urls, 'GET /categories'],
    'cloud categories get' => ['cloud', fn ($c) => $c->categories()->get(1), $one, 'GET /categories/1'],
    'cloud categories find' => ['cloud', fn ($c) => $c->categories()->find(1), $one, 'GET /categories/1'],
    'cloud asset types urls' => ['cloud', fn ($c) => $c->assetTypes()->urls(), $urls, 'GET /asset-types'],
    'cloud asset types ids' => ['cloud', fn ($c) => $c->assetTypes()->ids(), $urls, 'GET /asset-types'],
    'cloud asset types get' => ['cloud', fn ($c) => $c->assetTypes()->get(1), $one, 'GET /asset-types/1'],
    'cloud asset types find' => ['cloud', fn ($c) => $c->assetTypes()->find(1), $one, 'GET /asset-types/1'],
    'cloud mappings all' => ['cloud', fn ($c) => $c->embeddedDataMappings()->all(), $list, 'GET /embedded-data-mappings'],
    'cloud mappings get' => ['cloud', fn ($c) => $c->embeddedDataMappings()->get(1), $one, 'GET /embedded-data-mappings/1'],
    'cloud mappings find' => ['cloud', fn ($c) => $c->embeddedDataMappings()->find(1), $one, 'GET /embedded-data-mappings/1'],
    'cloud lightbox get' => ['cloud', fn ($c) => $c->lightboxes()->get(1, 2), $one, 'GET /users/1/lightboxes/2'],
    'cloud lightbox find' => ['cloud', fn ($c) => $c->lightboxes()->find(1, 2), $one, 'GET /users/1/lightboxes/2'],
    'cloud lightbox delete' => ['cloud', fn ($c) => $c->lightboxes()->delete(1, 2), $none, 'DELETE /users/1/lightboxes/2'],
    'cloud lightbox contents' => ['cloud', fn ($c) => $c->lightboxes()->contents(1, 2), $list, 'GET /users/1/lightboxes/2/contents'],
    'cloud lightbox item' => ['cloud', fn ($c) => $c->lightboxes()->item(1, 2, 3), $one, 'GET /users/1/lightboxes/2/contents/3'],
    'cloud lightbox has' => ['cloud', fn ($c) => $c->lightboxes()->has(1, 2, 3), $one, 'GET /users/1/lightboxes/2/contents/3'],
    'cloud lightbox remove' => ['cloud', fn ($c) => $c->lightboxes()->remove(1, 2, 3), $none, 'DELETE /users/1/lightboxes/2/contents/3'],
    'cloud download conversion' => ['cloud', fn ($c) => $c->assets()->downloadConversion(1, fopen('php://memory', 'w+'), ['width' => 10]), $bytes, 'GET /assets/1/conversion'],
    'cloud download image' => ['cloud', fn ($c) => $c->folders()->downloadImage(1, fopen('php://memory', 'w+')), $bytes, 'GET /access-levels/1/image'],
];

it('sends each resource call to the documented method and path', function (string $on, Closure $call, Closure $answer, string $expected) {
    $connectors = match ($on) {
        'both' => [FakeAssetBank::cloud([$answer()]), FakeAssetBank::legacy([$answer()])],
        default => [FakeAssetBank::cloud([$answer()])],
    };

    foreach ($connectors as $connector) {
        $call($connector);

        $request = $connector->getMockClient()->getRecordedResponses()[0]->getPsrRequest();
        $base = $connector->resolveBaseUrl();

        expect($request->getMethod().' '.(substr((string) $request->getUri()->withQuery(''), strlen($base)) ?: '/'))->toBe($expected);
    }
})->with($calls);
