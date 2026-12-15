<?php

use FredBradley\AssetBank\Requests\AssetBankRequest;
use FredBradley\AssetBank\Requests\StreamRequest;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use Illuminate\Support\Collection;
use Psr\Http\Message\StreamInterface;
use Saloon\Contracts\Body\HasBody;
use Saloon\Http\Faking\MockResponse;
use Saloon\PaginationPlugin\Contracts\Paginatable;

$cloud = require __DIR__.'/cloud-endpoints.php';
$legacy = require __DIR__.'/legacy-endpoints.php';

$sample = fn (string $base) => ['url' => $base.'/rest/example/1', 'id' => 1, 'name' => 'Example'];

$mockFor = function (string $shape, string $base) use ($sample): MockResponse {
    return match ($shape) {
        'one' => MockResponse::make($sample($base)),
        'list' => MockResponse::make([$sample($base)]),
        'urls' => MockResponse::make([$base.'/rest/example/1', $base.'/rest/example/2']),
        'location' => MockResponse::make('', 201, ['Location' => $base.'/rest/example/7']),
        'text' => MockResponse::make('https://files.example.com/signed?sig=1', 200, ['Content-Type' => 'text/plain']),
        'binary' => MockResponse::make('file-bytes', 200, ['Content-Type' => 'application/octet-stream']),
        default => MockResponse::make('', 204),
    };
};

$check = function (string $base, string $class, array $args, string $method, string $path, string $shape, ?string $dto, bool $hasBody, bool $paginatable) use ($mockFor) {
    /** @var AssetBankRequest $request */
    $request = new $class(...$args);

    expect($request)->toBeInstanceOf(AssetBankRequest::class)
        ->and($request->getMethod()->value)->toBe($method)
        ->and($request->resolveEndpoint())->toBe($path)
        ->and($request->responseShape())->toBe($shape)
        ->and($request->dtoClass())->toBe($dto)
        ->and($request instanceof HasBody)->toBe($hasBody)
        ->and($request instanceof Paginatable)->toBe($paginatable)
        ->and($request->isSafe())->toBe($method === 'GET');

    $connector = $base === FakeAssetBank::CLOUD ? FakeAssetBank::cloud([$mockFor($shape, $base)]) : FakeAssetBank::legacy([$mockFor($shape, $base)]);
    $response = $connector->send($request);
    $result = $response->dto();
    $psr = $response->getPsrRequest();

    expect($psr->getUri()->getScheme().'://'.$psr->getUri()->getAuthority().$psr->getUri()->getPath())->toBe(rtrim($base.'/rest'.$path, '/') === $base.'/rest' ? $base.'/rest/' : $base.'/rest'.$path)
        ->and($psr->getMethod())->toBe($method)
        ->and($psr->hasHeader('Authorization'))->toBeFalse();

    match ($shape) {
        'one' => expect($result)->toBeInstanceOf($dto),
        'list' => expect($result)->toBeInstanceOf(Collection::class)->toHaveCount(1)->and($result->first())->toBeInstanceOf($dto),
        'urls' => expect($result)->toBeInstanceOf(Collection::class)->and($result->all())->toBe([$base.'/rest/example/1', $base.'/rest/example/2']),
        'location' => expect($result)->toBeInstanceOf($dto)->and($result->url)->toBe($base.'/rest/example/7'),
        'text' => expect($result)->toBe('https://files.example.com/signed?sig=1'),
        'binary' => expect($result)->toBeInstanceOf(StreamInterface::class)->and((string) $result)->toBe('file-bytes'),
        default => expect($result)->toBeNull(),
    };

    if ($hasBody) {
        expect($psr->getHeaderLine('Content-Type'))->toBe($request instanceof StreamRequest ? 'application/octet-stream' : 'application/json');
    }
};

it('sends each cloud request with the method and path Asset Bank documents, and maps the answer', function (...$row) use ($check) {
    $check(FakeAssetBank::CLOUD, ...$row);
})->with($cloud);

it('sends each legacy request with the method and path Asset Bank documents, and maps the answer', function (...$row) use ($check) {
    $check(FakeAssetBank::LEGACY, ...$row);
})->with($legacy);

it('lists every request class in a spec file', function () use ($cloud, $legacy) {
    $src = realpath(__DIR__.'/../../src');
    $classes = collect(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src)))
        ->filter(fn (SplFileInfo $file) => str_ends_with($file->getFilename(), 'Request.php'))
        ->map(fn (SplFileInfo $file) => 'FredBradley\\AssetBank\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($src) + 1)))
        ->filter(fn (string $class) => ! (new ReflectionClass($class))->isAbstract())
        ->reject(fn (string $class) => str_contains($class, '\\OAuth\\') || str_contains($class, '\\Adhoc'))
        ->sort()->values();

    $listed = collect([...$cloud, ...$legacy])->map(fn (array $row) => $row[0])->unique()->sort()->values();

    expect($listed->all())->toBe($classes->all());
});

it('keeps cloud-only and legacy-only requests apart', function () use ($cloud, $legacy) {
    foreach ($cloud as $row) {
        expect($row[0])->not->toContain('\\Legacy\\');
    }

    foreach ($legacy as $row) {
        expect($row[0])->not->toContain('\\Cloud\\');
    }

    expect(count($cloud))->toBe(61)->and(count($legacy))->toBe(35);
});

it('documents every request in ENDPOINTS.md', function () use ($cloud, $legacy) {
    $markdown = file_get_contents(__DIR__.'/../../ENDPOINTS.md');

    foreach (collect([...$cloud, ...$legacy])->map(fn (array $row) => $row[0])->unique() as $class) {
        expect($markdown)->toContain('`'.(new ReflectionClass($class))->getShortName().'`');
    }
});
