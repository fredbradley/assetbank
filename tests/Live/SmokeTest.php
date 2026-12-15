<?php

use FredBradley\AssetBank\Data\AssetSummary;
use FredBradley\AssetBank\Data\Attribute;
use FredBradley\AssetBank\Facades\AssetBank;

/*
|--------------------------------------------------------------------------
| Live smoke tests
|--------------------------------------------------------------------------
|
| Read-only calls to the Asset Bank(s) in .env, to show the package works against the real API and not only against
| the fakes. Each kind is skipped when .env has no address for it. Nothing here creates, changes or deletes anything,
| and nothing prints the people or assets it reads. Run with: composer test:live
|
*/

describe('cloud', function () {
    beforeEach(fn () => $this->requireInstance('cloud'));

    it('reads the API root', function () {
        expect(AssetBank::cloud()->root()->versions())->not->toBeEmpty();
    });

    it('reads the user requests act as', function () {
        expect(AssetBank::cloud()->users()->me()->id)->toBeInt();
    });

    it('searches assets', function () {
        $search = AssetBank::cloud()->assets()->search()->pageSize(5);
        $keywords = (string) env('ASSETBANK_SMOKE_KEYWORDS', '');
        // Asset Bank's answer to a search with no criteria is undefined, so without keywords match everything added since 1970.
        $results = ($keywords === '' ? $search->addedBetween(new DateTimeImmutable('1970-01-01')) : $search->keywords($keywords))->get();

        // Everything added since 1970 should find something; finding nothing would hide a date format Asset Bank misread.
        expect($results->count())->toBeLessThanOrEqual(5)->toBeGreaterThan($keywords === '' ? 0 : -1)
            ->and($results)->each->toBeInstanceOf(AssetSummary::class);
        $results->each(fn (AssetSummary $asset) => expect($asset->id)->toBeInt());
    });

    it('reads attributes', function () {
        $attributes = AssetBank::cloud()->attributes()->all()->take(3)->collect();

        expect($attributes)->not->toBeEmpty()
            ->and($attributes)->each->toBeInstanceOf(Attribute::class);
        $attributes->each(fn (Attribute $attribute) => expect($attribute->id)->toBeInt());
    });
});

describe('legacy', function () {
    beforeEach(fn () => $this->requireInstance('legacy'));

    it('reads the API root', function () {
        expect(AssetBank::legacy()->root()->versions())->not->toBeEmpty();
    });

    it('lists users', function () {
        $ids = AssetBank::legacy()->users()->ids();

        expect($ids)->not->toBeEmpty();
    });

    it('searches assets', function () {
        $search = AssetBank::legacy()->assets()->search()->pageSize(5);
        $keywords = (string) env('ASSETBANK_SMOKE_KEYWORDS', '');
        // Asset Bank's answer to a search with no criteria is undefined, so without keywords match everything added since 1970.
        $results = ($keywords === '' ? $search->addedBetween(new DateTimeImmutable('1970-01-01')) : $search->keywords($keywords))->get();

        expect($results->count())->toBeLessThanOrEqual(5)->toBeGreaterThan($keywords === '' ? 0 : -1)
            ->and($results)->each->toBeInstanceOf(AssetSummary::class);
    });
});
