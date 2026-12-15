<?php

return [
    // Which Asset Bank the AssetBank facade talks to when you call a resource on it directly, as in
    // AssetBank::assets(): "cloud" (Asset Bank's hosted service) or "legacy" (an on-premise server running
    // REST API v1.3.1). Either is always reachable explicitly with AssetBank::cloud() or AssetBank::legacy().
    'default' => env('ASSETBANK_DEFAULT', 'cloud'),

    // The hosted (cloud) Asset Bank.
    'cloud' => [
        // Your Asset Bank's address including its context path, without /rest on the end, as in
        // https://example.assetbank.app/assetbank-example. The API lives under {url}/rest and OAuth2 under
        // {url}/oauth.
        'url' => env('ASSETBANK_CLOUD_URL'),

        // How requests are authorised:
        //  - "client_credentials": the application signs in with its OAuth2 client ID and secret and acts as a
        //    system administrator. The token is fetched before the first request and cached, encrypted.
        //  - "authorization_code": each request acts as an Asset Bank user who signed in through your application;
        //    use AssetBank::cloud()->oauth() for the sign-in, then AssetBank::cloud()->withToken($token).
        //  - "ip": no credentials at all. Asset Bank must allow-list your server's IP address (Admin > System > API)
        //    and requests act as its "application" user.
        'auth' => env('ASSETBANK_CLOUD_AUTH', 'client_credentials'),

        // The OAuth2 credentials from Admin > System > API > Add new OAuth2 credentials. The client ID is a
        // 32-character and the secret a 64-character hex string.
        'client_id' => env('ASSETBANK_CLIENT_ID'),

        'client_secret' => env('ASSETBANK_CLIENT_SECRET'),

        // Where Asset Bank sends a user back after they sign in (the authorization code grant only). It must be
        // https and match one of the credentials' redirect URIs exactly.
        'redirect_uri' => env('ASSETBANK_REDIRECT_URI'),

        // Asset Bank answers at most 2 requests a second per instance (15 on its dedicated platform) and refuses
        // more with 429 Too Many Requests. The connector spaces its own requests out to stay within this many a
        // second; 0 turns the spacing off.
        'rate_limit' => env('ASSETBANK_CLOUD_RATE_LIMIT', 2),
    ],

    // The on-premise (legacy) Asset Bank, REST API v1.3.1.
    'legacy' => [
        // Your server's address including its context path, without /rest on the end, as in
        // http://assetbank.example.internal:8080/asset-bank. The legacy API has no credentials: Asset Bank gives full
        // admin access to the IP addresses allow-listed in its settings and none to anyone else.
        'url' => env('ASSETBANK_LEGACY_URL'),

        // Spacing between requests as for the cloud; on-premise servers have no limit by default.
        'rate_limit' => env('ASSETBANK_LEGACY_RATE_LIMIT', 0),
    ],

    // Other Asset Banks, used with AssetBank::cloud('name') or AssetBank::legacy('name'). Each has a "cloud" and/or
    // "legacy" section with the same settings as above:
    // 'connections' => [
    //     'archive' => [
    //         'cloud' => [
    //             'url' => env('ASSETBANK_ARCHIVE_URL'),
    //             'auth' => 'client_credentials',
    //             'client_id' => env('ASSETBANK_ARCHIVE_CLIENT_ID'),
    //             'client_secret' => env('ASSETBANK_ARCHIVE_CLIENT_SECRET'),
    //         ],
    //     ],
    // ],
    'connections' => [],

    'timeouts' => [
        'connect' => env('ASSETBANK_CONNECT_TIMEOUT', 10),
        'request' => env('ASSETBANK_REQUEST_TIMEOUT', 30),
        // Uploading or downloading a file can take far longer than an API call.
        'transfer' => env('ASSETBANK_TRANSFER_TIMEOUT', 300),
    ],

    // How many times to send a request again when Asset Bank was too busy (429), timed out (408) or failed on its
    // side (5xx), waiting interval_ms and then twice as long each time. Only requests that change nothing are sent
    // again after a 408 or 5xx; a 429 means Asset Bank refused the request before acting on it, so any request is.
    // Empty or 0 turns retries off.
    'retries' => [
        'times' => env('ASSETBANK_RETRIES', 3),
        'interval_ms' => 500,
    ],

    // Fetch a new OAuth2 token and send a request once more when Asset Bank answers 401 Unauthorized (the token was
    // revoked or the credentials changed).
    'reauthenticate' => true,

    // Cache successful GETs of things that rarely change (attributes, asset types, folders, categories, users).
    // Searches, logs, content and checkouts are never cached.
    'cache' => [
        'enabled' => env('ASSETBANK_CACHE', false),
        'store' => env('ASSETBANK_CACHE_STORE'),
        'seconds' => 3600,
    ],

    // Find each resource's URL from the API root (GET /rest) instead of using the paths the package knows, as
    // Asset Bank's own documentation recommends: when an upgrade changes a resource incompatibly, the root points
    // older clients at a backwards-compatible copy (such as /rest/v1.2/assets). The root is fetched once and cached.
    'discovery' => [
        'enabled' => env('ASSETBANK_DISCOVERY', false),
        // The version of the API the package was written against.
        'version' => 'api_version_1_3',
        'seconds' => 86400,
    ],

    'pagination' => [
        // Asset searches are answered 100 assets to a page unless asked for another size.
        'per_page' => 100,
    ],

    'search' => [
        // How dates in an asset search are written (dateAddedLower and the like) when given as dates rather than
        // strings: as Asset Bank's front end writes them, which on a UK-configured Asset Bank is day/month/year.
        'date_format' => env('ASSETBANK_SEARCH_DATE_FORMAT', 'd/m/Y'),
    ],

    'uploads' => [
        // Files larger than this are uploaded in chunks of this many bytes (5 MB) through Asset Bank's temporary
        // chunked files, so no single request has to carry the whole file.
        'chunk_size' => 5 * 1024 * 1024,
    ],
];
