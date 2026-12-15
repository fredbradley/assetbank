<?php

use FredBradley\AssetBank\Data\Asset;
use FredBradley\AssetBank\Exceptions\InvalidRequestException;
use FredBradley\AssetBank\Exceptions\NotFoundException;
use FredBradley\AssetBank\Requests\Assets\CreateAssetRequest;
use FredBradley\AssetBank\Requests\Assets\DeleteAssetRequest;
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use FredBradley\AssetBank\Requests\Assets\UpdateAssetRequest;
use FredBradley\AssetBank\Requests\Content\UpdateAssetContentRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\CreateTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\DeleteTempChunkedFileRequest;
use FredBradley\AssetBank\Requests\TempChunkedFiles\UploadChunkRequest;
use FredBradley\AssetBank\Tests\Helpers\FakeAssetBank;
use GuzzleHttp\Psr7\Utils;
use Saloon\Http\Faking\MockResponse;

$asset = fn (string $title = '') => [
    'url' => FakeAssetBank::rest('/assets/77'),
    'attributes' => [['id' => 1, 'name' => 'title', 'value' => $title], ['id' => 2, 'name' => 'description', 'value' => '']],
];

beforeEach(function () {
    $this->file = tempnam(sys_get_temp_dir(), 'ab').'.jpg';
    file_put_contents($this->file, str_repeat('a', 25));
});

afterEach(function () {
    @unlink($this->file);
});

it('uploads a small file in one request and sets its attributes', function () use ($asset) {
    $connector = FakeAssetBank::cloud([
        CreateAssetRequest::class => FakeAssetBank::created('/assets/77'),
        UpdateAssetContentRequest::class => MockResponse::make('', 200),
        GetAssetRequest::class => MockResponse::make($asset('Chapel')),
        UpdateAssetRequest::class => MockResponse::make($asset('Chapel')),
    ]);

    $result = $connector->assets()->upload($this->file, [3, 4], attributes: ['title' => 'Chapel'], fields: ['submit' => true], query: ['extractEmbeddedData' => true]);

    expect($result)->toBeInstanceOf(Asset::class)->and($result->title())->toBe('Chapel');

    $mock = $connector->getMockClient();
    $mock->assertSent(fn ($request, $response) => $request instanceof CreateAssetRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true) === ['accessLevels' => [['id' => 3], ['id' => 4]], 'submit' => true]);
    $mock->assertSent(fn ($request, $response) => $request instanceof UpdateAssetContentRequest
        && (string) $response->getPsrRequest()->getBody() === str_repeat('a', 25)
        && $response->getPsrRequest()->getHeaderLine('Content-Disposition') === 'attachment; filename='.basename($this->file)
        && $response->getPsrRequest()->getUri()->getQuery() === 'extractEmbeddedData=true');
    $mock->assertSent(fn ($request, $response) => $request instanceof UpdateAssetRequest
        && json_decode((string) $response->getPsrRequest()->getBody(), true)['attributes'][0]['value'] === 'Chapel');
    $mock->assertNotSent(CreateTempChunkedFileRequest::class);
});

it('uploads a large file in chunks through a temp chunked file, and deletes it', function () use ($asset) {
    $temp = FakeAssetBank::rest('/temp-chunked-files/067e6162-3b6f');
    $connector = FakeAssetBank::cloud([
        CreateAssetRequest::class => FakeAssetBank::created('/assets/77'),
        CreateTempChunkedFileRequest::class => MockResponse::make('', 201, ['Location' => $temp]),
        UploadChunkRequest::class => MockResponse::make('', 200),
        UpdateAssetContentRequest::class => MockResponse::make('', 200),
        DeleteTempChunkedFileRequest::class => MockResponse::make('', 204),
        GetAssetRequest::class => MockResponse::make($asset()),
    ]);

    $connector->assets()->uploader(10)->upload($this->file, 3);

    $mock = $connector->getMockClient();
    $chunks = collect($mock->getRecordedResponses())->filter(fn ($response) => $response->getRequest() instanceof UploadChunkRequest);

    expect($chunks->map(fn ($response) => (string) $response->getPsrRequest()->getUri())->values()->all())->toBe([$temp.'/0', $temp.'/1', $temp.'/2'])
        ->and($chunks->map(fn ($response) => strlen((string) $response->getPsrRequest()->getBody()))->values()->all())->toBe([10, 10, 5]);

    $mock->assertSent(fn ($request, $response) => $request instanceof UpdateAssetContentRequest
        && $response->getPsrRequest()->getHeaderLine('X-Copy-Temp-Chunked-File') === $temp
        && (string) $response->getPsrRequest()->getBody() === '');
    $mock->assertSentCount(1, DeleteTempChunkedFileRequest::class);
});

it('deletes the empty asset again when the file is refused', function () {
    $connector = FakeAssetBank::cloud([
        CreateAssetRequest::class => FakeAssetBank::created('/assets/77'),
        UpdateAssetContentRequest::class => MockResponse::make(['message' => 'File type not allowed'], 415),
        DeleteAssetRequest::class => MockResponse::make('', 204),
    ]);

    expect(fn () => $connector->assets()->upload($this->file, 3))->toThrow(InvalidRequestException::class, 'File type not allowed');

    $connector->getMockClient()->assertSent(fn ($request) => $request instanceof DeleteAssetRequest && $request->assetId === 77);
});

it('replaces an asset\'s content from a stream, as a new version', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make('', 200)]);

    $connector->assets()->replaceContent(5, Utils::streamFor('new-bytes'), 'logo.png', asNewVersion: true);

    $request = $connector->getMockClient()->getLastPendingRequest();
    expect($request->headers()->get('Upload-As-New-Version'))->toBe('true')
        ->and($request->headers()->get('Content-Disposition'))->toBe('attachment; filename=logo.png');
});

it('refuses an upload with nothing to upload or nowhere to put it', function () {
    $connector = FakeAssetBank::cloud();

    expect(fn () => $connector->assets()->upload('/no/such/file.jpg', 3))->toThrow(InvalidArgumentException::class, 'no readable file')
        ->and(fn () => $connector->assets()->upload($this->file, []))->toThrow(InvalidArgumentException::class, 'at least one folder')
        ->and(fn () => $connector->assets()->uploader(0))->toThrow(InvalidArgumentException::class);
});

it('downloads an asset\'s file to a path, and cleans up after a failure', function () {
    $connector = FakeAssetBank::cloud([MockResponse::make('file-bytes', 200)]);
    $to = sys_get_temp_dir().'/assetbank-download-'.uniqid().'.bin';

    expect($connector->assets()->download(5, $to))->toBeTrue()
        ->and($connector->getMockClient()->getLastPendingRequest()->config()->get('sink'))->toBe($to);

    $failing = FakeAssetBank::cloud([MockResponse::make(['message' => 'Not found'], 404)]);
    touch($to);

    expect(fn () => $failing->assets()->download(5, $to))->toThrow(NotFoundException::class)
        ->and(file_exists($to))->toBeFalse();
});
