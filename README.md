![Banner](https://banners.beyondco.de/Asset%20Bank.png?theme=dark&packageManager=composer+require&packageName=fredbradley%2Fassetbank&pattern=architect&style=style_2&description=Cloud+and+on-premise&md=1&showWatermark=1&fontSize=100px&images=https%3A%2F%2Flaravel.com%2Fimg%2Flogomark.min.svg)

[![Tests](https://github.com/fredbradley/assetbank/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/fredbradley/assetbank/actions/workflows/tests.yml?branch=main)
[![Latest version](https://img.shields.io/packagist/v/fredbradley/assetbank)](https://packagist.org/packages/fredbradley/assetbank)
[![PHP version](https://img.shields.io/packagist/php-v/fredbradley/assetbank)](https://packagist.org/packages/fredbradley/assetbank)

A Laravel package for [Asset Bank](https://www.assetbank.co.uk)'s REST API, built with [Saloon](https://docs.saloon.dev).
It talks to both kinds of Asset Bank:

- **the cloud**: the hosted Asset Bank at `https://….assetbank.app/…`, signed in with OAuth2 (client credentials or
  authorization code) or trusted by IP address;
- **legacy**: an on-premise Asset Bank running REST API v1.3.1, which trusts allow-listed IP addresses.

It has a request, a resource method and a typed model for every endpoint each API documents: 61 on the cloud and 35
on the legacy API, 31 of them shared. On top of those it covers OAuth2 sign-in with refresh-token rotation, uploads of
any size through Asset Bank's chunked uploads, downloads straight to disk, searching and paging, the cloud's rate limit,
and finding resources from the API root as Asset Bank recommends.

The endpoints are grouped as the APIs group them:

- assets: `assets()` (fetch, search, upload, change, download, delete; the cloud adds conversions, signed URLs,
  submitting and approving), and on the legacy API `checkout()`
- metadata: `attributes()` (with list values, and the cloud's keywords), `folders()`, `categories()`,
  `displayAttributeGroups()`, and on the cloud `assetTypes()` and `embeddedDataMappings()`
- people: `users()` and `lightboxes()`, and on the cloud `pendingApprovals()`
- everything else: `publishingActions()`, `tempChunkedFiles()`, `signUrl()` and `root()`

Every call is listed in [ENDPOINTS.md](ENDPOINTS.md), with a side-by-side support matrix.

```php
use FredBradley\AssetBank\Facades\AssetBank;

$asset = AssetBank::assets()->get(464);                         // Asset
$asset->title();                                                // 'Chapel at dusk'

$results = AssetBank::assets()->search()
    ->keywords('chapel')
    ->inFolders(12)
    ->get();                                                    // Collection of AssetSummary

$new = AssetBank::assets()->upload(storage_path('cricket.jpg'), folderIds: [12], attributes: [
    'title' => 'First XI v. MCC',
]);                                                             // Asset, uploaded in chunks if large

AssetBank::assets()->download($new->id(), storage_path('copy.jpg'));

AssetBank::legacy()->checkout()->checkOut(464, userId: 8);      // the on-premise Asset Bank
```

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Choosing cloud or legacy](#choosing-cloud-or-legacy)
- [Signing in](#signing-in)
- [Usage](#usage)
- [Testing](#testing)
- [Contributing](#contributing), [Security](#security), [Credits](#credits), [Licence](#licence)

## Requirements

- PHP 8.5
- Laravel 12.39 or higher, or Laravel 13
- For the cloud: an API client (Admin > System > API > Create new client in Asset Bank), whose client ID and secret
  sign in with OAuth2; or your server's IP address on the API's allow-list (Admin > System > API).
- For legacy: your server's IP address on the Asset Bank's allow-list. The legacy API takes no credentials.

## Installation

```bash
composer require fredbradley/assetbank
php artisan assetbank:install
```

The install command publishes `config/assetbank.php`. Set your Asset Bank's address and credentials in `.env`
(`.env.example` lists every setting):

```dotenv
ASSETBANK_DEFAULT=cloud
ASSETBANK_CLOUD_URL=https://cranleigh.assetbank.app/assetbank-cranleigh
ASSETBANK_CLIENT_ID=0123456789abcdef0123456789abcdef
ASSETBANK_CLIENT_SECRET=the-64-character-secret

ASSETBANK_LEGACY_URL=http://assetbank.example.internal:8080/asset-bank
```

The address is the Asset Bank's own, with its context path and without `/rest`: the package adds `/rest` for the API
and `/oauth` for signing in. A trailing `/rest` is removed if you include it.

| Setting | Env | Default | What it does |
|---|---|---|---|
| `default` | `ASSETBANK_DEFAULT` | `cloud` | Which kind of Asset Bank `AssetBank::` calls reach: `cloud` or `legacy`. |
| `cloud.url` | `ASSETBANK_CLOUD_URL` | none | The cloud Asset Bank's address. Required for the cloud. |
| `cloud.auth` | `ASSETBANK_CLOUD_AUTH` | `client_credentials` | How cloud requests are authorised: `client_credentials`, `authorization_code` or `ip`. See [Signing in](#signing-in). |
| `cloud.client_id`, `cloud.client_secret` | `ASSETBANK_CLIENT_ID`, `ASSETBANK_CLIENT_SECRET` | none | The API client's credentials. Required unless `auth` is `ip`. |
| `cloud.redirect_uri` | `ASSETBANK_REDIRECT_URI` | none | Where Asset Bank sends a user back after signing in (authorization code grant). Must be https and match the client's setting exactly. |
| `cloud.rate_limit` | `ASSETBANK_CLOUD_RATE_LIMIT` | 2 | The most requests a second to send. Asset Bank allows 2 (15 on a dedicated instance). 0 turns the throttle off. |
| `legacy.url` | `ASSETBANK_LEGACY_URL` | none | The on-premise Asset Bank's address. Required for legacy. |
| `legacy.rate_limit` | `ASSETBANK_LEGACY_RATE_LIMIT` | 0 | As for the cloud; the legacy API has no limit of its own. |
| `connections` | | `[]` | Other Asset Banks, for `AssetBank::cloud('name')` and `AssetBank::legacy('name')`. |
| `timeouts.connect`, `timeouts.request`, `timeouts.transfer` | `ASSETBANK_CONNECT_TIMEOUT`, `ASSETBANK_REQUEST_TIMEOUT`, `ASSETBANK_TRANSFER_TIMEOUT` | 10, 30, 300 | Seconds. `transfer` is for uploads and downloads. |
| `retries.times`, `retries.interval_ms` | `ASSETBANK_RETRIES` | 3, 500 | How many times to retry a request Asset Bank refused with 429, and a GET that failed on Asset Bank's side. 0 turns retries off. |
| `reauthenticate` | | `true` | After a 401, fetch a new token and send the request once more. |
| `cache.enabled`, `cache.store`, `cache.seconds` | `ASSETBANK_CACHE`, `ASSETBANK_CACHE_STORE` | off, default store, 3600 | Caches GET responses. |
| `discovery.enabled`, `discovery.version`, `discovery.seconds` | `ASSETBANK_DISCOVERY` | off, `api_version_1_3`, 86400 | Finds resources' URLs from the API root. See [Root-resource discovery](#root-resource-discovery). |
| `search.date_format` | `ASSETBANK_SEARCH_DATE_FORMAT` | `d/m/Y` | How dates in an asset search are written. |
| `pagination.per_page` | | 100 | The page size `lazy()` fetches with. |
| `uploads.chunk_size` | | 5 MB | Files larger than this are uploaded in chunks of this size. |

## Choosing cloud or legacy

The two APIs share most of their design (the same resource names, the same JSON, the same create-then-PUT style),
and 31 requests are the same in both. But each has things the other lacks, and a few that look alike answer
differently. The package gives each its own connector, and each connector offers only what its API has:

```php
AssetBank::cloud();     // CloudConnector: OAuth2 or IP; folders CRUD, asset types, conversions, keywords…
AssetBank::legacy();    // LegacyConnector: IP only; checkout
AssetBank::assets();    // whichever ASSETBANK_DEFAULT names
```

So `AssetBank::legacy()->assetTypes()` and `AssetBank::cloud()->checkout()` don't exist, rather than failing at
runtime against the server, and a type checker sees which you have. Code that only uses what both share can take
either connector: both extend `AssetBankConnector`, and the shared resources (`FredBradley\AssetBank\Resources\*`)
are the same classes.

The differences are listed in [docs/DIFFERENCES.md](docs/DIFFERENCES.md), and the support matrix in
[ENDPOINTS.md](ENDPOINTS.md#support-matrix) shows every path side by side.

## Signing in

The legacy API trusts the IP addresses on its allow-list and needs nothing more. The cloud offers three ways, set by
`ASSETBANK_CLOUD_AUTH`. [docs/cloud/AUTHENTICATION.md](docs/cloud/AUTHENTICATION.md) has the details from Asset Bank's
own guides.

### Client credentials: the application acts as itself

The default, and what a server-to-server integration wants. Create an API client in Asset Bank (Admin > System > API),
put its ID and secret in `.env`, and that is all: the connector fetches a token on the first request, caches it
(encrypted, in your cache store) until a minute before it expires, and fetches a new one when Asset Bank says a token
is no longer valid. Requests act as the client's "application" user.

```dotenv
ASSETBANK_CLOUD_AUTH=client_credentials
```

To act as a particular user on a call that allows it, pass their id: `AssetBank::assets()->update($id, $asset,
userId: 8)`, or `['userId' => 8]` in a request's query. They need permission to do what is asked.

### Authorization code: each user signs in

For an application whose users sign in to Asset Bank, so that each request acts as them, with their permissions.
Set `ASSETBANK_CLOUD_AUTH=authorization_code` and `ASSETBANK_REDIRECT_URI` (https, and exactly as the API client has
it). Then send the user to Asset Bank, and swap the code it sends back (valid for 30 seconds) for their token:

```php
use FredBradley\AssetBank\Cloud\Auth\CacheTokenStore;
use FredBradley\AssetBank\Facades\AssetBank;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssetBankController
{
    public function redirect(Request $request)
    {
        $request->session()->put('assetbank.state', $state = Str::random(40));

        return redirect()->away(AssetBank::cloud()->oauth()->authorizationUrl($state));
    }

    public function callback(Request $request)
    {
        abort_unless(hash_equals($request->session()->pull('assetbank.state', ''), (string) $request->query('state')), 403);

        $token = AssetBank::cloud()->oauth()->exchangeCode($request->query('code'));

        (new CacheTokenStore)->put('user.'.$request->user()->id, $token);

        return redirect('/');
    }
}
```

Afterwards, act as the user with `forUser()`. Tokens last an hour; the connector refreshes one that is about to
expire, writes the new token back to the store, and holds a lock while it does so that two processes don't both use
the same refresh token (Asset Bank issues a new one each time):

```php
$assetBank = AssetBank::cloud()->forUser(new CacheTokenStore, 'user.'.auth()->id());

$me = $assetBank->users()->me();               // the signed-in user
$assetBank->lightboxes()->all($me->id);
```

`CacheTokenStore` keeps tokens encrypted in a cache store (forever, until forgotten). Implement
`FredBradley\AssetBank\Cloud\Auth\TokenStore` to keep them somewhere else, such as an encrypted database column.
`withToken($token)` uses a token without a store; it is refreshed for that connector only.

`AssetBank::cloud()->oauth()->introspect($token)` asks Asset Bank whether a token is still active and whose it is.

### IP allow-list: no token at all

Add your server's address in Admin > System > API and set `ASSETBANK_CLOUD_AUTH=ip`. Requests carry no credentials and
act as the "application" user. No client ID or secret is needed.

## Usage

### Two ways to call Asset Bank

Resources, which send the right request, check the answer and return a model:

```php
$asset = AssetBank::assets()->get(464);
```

Or the request classes themselves, which are plain Saloon requests:

```php
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;

$response = AssetBank::cloud()->send(new GetAssetRequest(464));
$asset = $response->dto();                    // Asset
$response->json();                            // the raw answer
```

For anything the package has no request for, each connector has `get()`, `post()`, `put()` and `delete()` (paths
below `/rest`, or full URLs on the same Asset Bank), and `follow($url, Model::class)` for any URL Asset Bank gave out:

```php
$parent = AssetBank::cloud()->follow($folder->parent, AccessLevel::class);
```

A full URL on another host is refused, so credentials (or the trust an allow-listed IP has) never leave the Asset Bank.

### Assets

```php
$asset = AssetBank::assets()->get(464);       // throws NotFoundException for a missing asset
$asset = AssetBank::assets()->find(464);      // or null

$asset->id();                                 // 464, from its URL
$asset->title();                              // the title attribute
$asset->value('Photographer');                // any attribute, by id, name or label
$asset->folderIds();
$asset->kind();                               // AssetKind::Image (the cloud)
```

Asset Bank's PUT replaces the asset's metadata with what it is sent, so change what you need and send it back whole.
`updateAttributes()` does the GET and PUT for you:

```php
AssetBank::assets()->updateAttributes(464, ['title' => 'Chapel at dusk', 'Photographer' => 'J. Bloggs']);

AssetBank::assets()->update(464, $asset->withAttribute('title', 'Chapel at dusk'));

AssetBank::assets()->delete(464);
```

On the cloud:

```php
AssetBank::cloud()->assets()->submit(464);        // an unsubmitted asset, to live
AssetBank::cloud()->assets()->approve(464);       // an upload waiting for approval
```

### Searching

`search()` returns a builder for `GET /asset-search`. `get()` fetches one page (100 results unless `pageSize()` says
otherwise); `lazy()` fetches each page as it is needed:

```php
use FredBradley\AssetBank\Enums\Orientation;

$results = AssetBank::assets()->search()
    ->keywords('cricket')
    ->attribute(7, 'First XI')                     // attribute_7
    ->inFolders(12, 13)                            // access levels
    ->includeSubfolders()
    ->addedBetween(now()->subYear(), now())
    ->orientation(Orientation::Landscape)
    ->sortBy(5, descending: true)
    ->get();                                       // Collection of AssetSummary

AssetBank::assets()->search()->inFolders(12)->lazy()->each(function (AssetSummary $result) {
    // every result, page by page
});
```

Results are summaries from the search index, with the attributes set in Admin > Attributes > Display Attributes >
Searching. `AssetBank::assets()->get($result->id)` fetches an asset whole. `where('name', $value)` sets any parameter
the builder has no method for. An empty search is refused, because Asset Bank's answer to one is undefined.

Users, folders and categories have searches of their own:

```php
AssetBank::users()->search()->surname('Bloggs')->includeHidden()->get();
AssetBank::folders()->tree()->under(12)->withCounts()->in('fr')->get();     // folders, with their children
AssetBank::categories()->tree()->flat();                                    // every category, in one list
```

### Uploads

`upload()` creates the asset, uploads its file and sets its attributes, and returns the asset as stored. A file larger
than `assetbank.uploads.chunk_size` (5 MB) goes up in chunks through Asset Bank's temp chunked files, so no request
carries the whole of a large video. If the file is refused, the empty asset is deleted again.

```php
$asset = AssetBank::assets()->upload(
    file: storage_path('cricket.mov'),            // a path, an open handle, a PSR-7 stream or an SplFileInfo
    folderIds: [12],
    attributes: ['title' => 'First XI v. MCC'],
    fields: ['assetTypeUrl' => $video->url],      // the cloud, when asset types are on
    query: ['extractEmbeddedData' => true],
);

AssetBank::assets()->replaceContent(464, storage_path('better.jpg'));
AssetBank::cloud()->assets()->replaceContent(464, storage_path('v2.jpg'), asNewVersion: true);
```

[docs/UPLOADS.md](docs/UPLOADS.md) walks through each step, and how to do it by hand with `tempChunkedFiles()`.

### Downloads, conversions and signed URLs

```php
$stream = AssetBank::assets()->content(464);                         // a PSR-7 stream
AssetBank::assets()->download(464, storage_path('chapel.jpg'));      // straight to disk, as it arrives

$thumb = AssetBank::cloud()->assets()->conversion(464, ['width' => 400, 'format' => 'png']);
$url = AssetBank::cloud()->assets()->contentUrl(464);                // a signed URL a browser can fetch

$signed = AssetBank::signUrl($asset->contentUrl, expirySeconds: 3600);   // any API URL, for a third party
```

The cloud answers a download with a redirect to its file store, which is followed; the HTTP client drops the
`Authorization` header when a redirect leaves Asset Bank's host, so a token never goes to the file store. A download
that fails part way deletes the part-written file.

### Attributes, folders and categories

```php
AssetBank::attributes()->all();                             // LazyCollection of Attribute
AssetBank::attributes()->values(21);                        // a dropdown's allowed values
AssetBank::cloud()->attributes()->addValue(21, 'Sixth Form');
AssetBank::cloud()->attributes()->keywords(701);            // a keyword picker's keywords

$id = AssetBank::cloud()->folders()->create('Sport', parent: 12)->id();
AssetBank::cloud()->folders()->setImage($id, fopen(storage_path('sport.jpg'), 'r'), 'sport.jpg');
AssetBank::cloud()->categories()->get(3);
AssetBank::cloud()->assetTypes()->all();
```

### Users and lightboxes

```php
$user = AssetBank::users()->create('jbloggs', ['forename' => 'Jo', 'surname' => 'Bloggs', 'groupIds' => [2]]);
AssetBank::users()->update($user->id, $user->with(['surname' => 'Smith']));
AssetBank::cloud()->users()->me();                          // who requests act as

AssetBank::lightboxes()->all($user->id);
AssetBank::lightboxes()->contents($user->id, $lightboxId);  // Collection of Asset
AssetBank::cloud()->lightboxes()->create($user->id, 'Prospectus');
AssetBank::cloud()->lightboxes()->add($user->id, $lightboxId, 464);
```

### Checkout (legacy)

```php
AssetBank::legacy()->checkout()->checkOut(464, userId: 8);
AssetBank::legacy()->checkout()->isCheckedOut(464);        // true
AssetBank::legacy()->checkout()->checkIn(464);
```

### Publishing actions

To keep another system in step with what a publishing action publishes, store the sequence number each call returns
and ask from it next time:

```php
$log = AssetBank::publishingActions()->log(2, startSequence: $last);
foreach ($log->events as $event) {
    $event->type === PublishingEventType::Publish ? $this->add($event->assetId) : $this->remove($event->assetId);
}
$last = $log->next();
```

`events(2, $from)` reads the log until there is nothing new, as one lazy collection.

### Lists of URLs

Asset Bank answers `GET /users`, `/attributes`, `/asset-types` and the like with the URLs of what they hold, not the
objects. Their resources have `urls()`, `ids()` (from the URLs) and `all()`, a `LazyCollection` that fetches each
object only as it is iterated, within the rate limit:

```php
AssetBank::users()->ids();                                  // [1, 3, 8, …]
AssetBank::users()->all()->first(fn (User $user) => $user->isAdmin);
```

### Models

Every answer is a readonly model in `FredBradley\AssetBank\Data`: properties named as Asset Bank names its fields,
dates as `CarbonImmutable`, lists as collections of models, and anything the model doesn't know in `$extra`. Each has
`toArray()`, `with([...])` for a changed copy, and the helpers above (`id()`, `title()`, `flatten()`…).

### Errors

A resource method throws an `AssetBankApiException` for an error status, as do `$response->throw()` and the paginator.
`getResponse()` gives the response; the message includes Asset Bank's own (`error_description`, `message` or the
text it sent) and the path, without the query string.

| Asset Bank answered | Exception |
|---|---|
| 400, 405, 406, 411, 413, 415, 422 | `InvalidRequestException` |
| 401: no token, or one that is no longer valid | `UnauthorizedException` |
| 403: the user or application may not do this | `ForbiddenException` |
| 404 (`find()` returns null instead) | `NotFoundException` |
| 409: a lightbox with that name already exists | `ConflictException` |
| 429: over the rate limit, after the retries | `RateLimitedException` |
| 408, 5xx, or a success that isn't JSON | `ServerErrorException` |

### Rate limits

The cloud allows 2 requests a second to each Asset Bank (15 on a dedicated instance), shared by everything that
calls it, and answers 429 to the rest. The connector spaces its requests out to `ASSETBANK_CLOUD_RATE_LIMIT` a second,
and retries a 429 with exponential backoff (`ASSETBANK_RETRIES` times). The spacing is per PHP process: several
queue workers each keep to the limit, so lower it if they run at once.

### Root-resource discovery

Asset Bank's documentation recommends finding each resource's URL from the API root (`GET /rest`) rather than
building it, so that when an upgrade changes a resource, the root can point older clients at a copy that still behaves
as before. With `ASSETBANK_DISCOVERY=true` the connector reads the root once (cached for a day), and sends each
request to the URL the root gives for its resource (`assetsUrl`, `usersUrl`…), keeping the rest of the path. A
resource the root doesn't list, or lists on another host, uses the usual path. `AssetBank::cloud()->discovery()->forget()`
reads it again.

### Several Asset Banks

Add them under `connections` in `config/assetbank.php`, each with a `cloud` and/or `legacy` entry as the defaults
have, and reach them by name:

```php
'connections' => [
    'archive' => [
        'legacy' => ['url' => env('ASSETBANK_ARCHIVE_URL')],
    ],
],

AssetBank::legacy('archive')->assets()->get(12);
```

### Caching, timeouts and retries

**Caching.** `ASSETBANK_CACHE=true` caches GET responses for `assetbank.cache.seconds` in `ASSETBANK_CACHE_STORE`.
There is one entry per Asset Bank, credentials and query, so one user never reads what another fetched. Searches,
logs, lightboxes and checkouts change too often to cache, and are never cached.

**Timeouts.** `ASSETBANK_CONNECT_TIMEOUT` and `ASSETBANK_REQUEST_TIMEOUT` are in seconds; uploads and downloads use
`ASSETBANK_TRANSFER_TIMEOUT`.

**Retries.** A 429 is retried for any request (Asset Bank did nothing with it). A connection error, 408 or 5xx is
retried only for a GET, since a write may have happened.

### Testing your application

The package is plain Saloon, so fake Asset Bank with a `MockClient`:

```php
use FredBradley\AssetBank\Requests\Assets\GetAssetRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

MockClient::global([
    GetAssetRequest::class => MockResponse::make(['url' => 'https://x.assetbank.app/ab/rest/assets/464']),
]);

expect(AssetBank::assets()->get(464)->id())->toBe(464);
```

With the cloud's client credentials, fake the token too, using `Cloud\Requests\OAuth\GetTokenRequest`, or set
`ASSETBANK_CLOUD_AUTH=ip` in your test environment.

## Testing

```bash
composer test
```

The suite fakes both Asset Banks with Saloon's `MockClient`, so nothing reaches a real one. It sends every request
class to the API it belongs to and checks its method, path, body and model, and checks that every request is in
ENDPOINTS.md. `composer analyse` runs PHPStan, and `composer format` runs Pint.

### Live smoke test

To check the package against a real Asset Bank, copy `.env.example` to `.env` (git ignores it), fill in
`ASSETBANK_CLOUD_URL` with `ASSETBANK_CLIENT_ID` and `ASSETBANK_CLIENT_SECRET` (or `ASSETBANK_CLOUD_AUTH=ip`), and/or
`ASSETBANK_LEGACY_URL`, then run:

```bash
composer test:live
```

It only reads: the API root, the user requests act as, an asset search of five results (narrowed by
`ASSETBANK_SMOKE_KEYWORDS` if set), three attributes and, on legacy, the list of users. Nothing is created, changed or
deleted, and it prints no names or asset details. A kind of Asset Bank with no address in `.env` is skipped, as is the
cloud when `ASSETBANK_CLOUD_AUTH` is `authorization_code`, because that needs a user to sign in. `composer test` and CI
never run it.

The vendor documentation the package was written from is in [docs/](docs): the legacy API's PDF and a snapshot of the
cloud's Postman collection.

## Contributing

Pull requests are welcome. Run `composer format`, `composer analyse` and `composer test` before opening one.

## Security

If you discover a security issue, email code@fredbradley.co.uk rather than opening an issue.

## Credits

- [Fred Bradley](https://github.com/fredbradley)
- [Saloon](https://docs.saloon.dev)
- Asset Bank is a product of Bright Interactive; this package is not made or endorsed by them.

## Licence

MIT.
