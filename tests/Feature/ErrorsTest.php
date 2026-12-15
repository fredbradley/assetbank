<?php

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Exceptions\ConflictException;
use FredBradley\AssetBank\Exceptions\ForbiddenException;
use FredBradley\AssetBank\Exceptions\InvalidRequestException;
use FredBradley\AssetBank\Exceptions\NotFoundException;
use FredBradley\AssetBank\Exceptions\RateLimitedException;
use FredBradley\AssetBank\Exceptions\ServerErrorException;
use FredBradley\AssetBank\Exceptions\UnauthorizedException;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Saloon\Http\Faking\MockResponse;

it('throws an exception for each kind of error', function (int $status, string $exception) {
    $connector = FakeAssetBank::cloud([MockResponse::make(['message' => 'It went wrong'], $status)]);

    expect(fn () => $connector->assets()->get(5))->toThrow($exception, 'It went wrong');
})->with([
    [400, InvalidRequestException::class],
    [401, UnauthorizedException::class],
    [403, ForbiddenException::class],
    [404, NotFoundException::class],
    [409, ConflictException::class],
    [415, InvalidRequestException::class],
    [429, RateLimitedException::class],
    [500, ServerErrorException::class],
    [503, ServerErrorException::class],
]);

it('reads the error from OAuth, JSON, plain-text and HTML answers', function (MockResponse $answer, string $message) {
    $connector = FakeAssetBank::cloud([$answer]);

    try {
        $connector->assets()->get(5);
    } catch (AssetBankApiException $exception) {
        expect($exception->getMessage())->toContain($message)
            ->and($exception->getMessage())->toContain('/rest/assets/5')
            ->and($exception->getResponse()->status())->toBe($answer->status());

        return;
    }

    test()->fail('No exception was thrown.');
})->with([
    'oauth' => [MockResponse::make(['error' => 'invalid_token', 'error_description' => 'Token expired'], 401), 'Token expired'],
    'text' => [MockResponse::make('Asset not found', 404, ['Content-Type' => 'text/plain']), 'Asset not found'],
    'html' => [MockResponse::make('<html><head><title>Bad Gateway</title></head></html>', 502, ['Content-Type' => 'text/html']), 'Bad Gateway'],
]);

it('returns null from find() for a missing object, and still throws for other errors', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make('', 404), MockResponse::make('', 403)]);

    expect($connector->assets()->find(5))->toBeNull()
        ->and(fn () => $connector->assets()->find(5))->toThrow(ForbiddenException::class);
});

it('throws a server error for a body that is not JSON', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make('not json', 200, ['Content-Type' => 'application/json'])]);

    expect(fn () => $connector->assets()->get(5))->toThrow(ServerErrorException::class);
});
