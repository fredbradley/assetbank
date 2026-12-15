# Signing in to the cloud Asset Bank

Notes on how the cloud API authorises requests, gathered from Asset Bank's support articles
([Asset Bank API OAuth2](https://support.assetbank.co.uk/hc/en-gb/articles/360015325197-Asset-Bank-API-OAuth2),
[Asset Bank API with Postman](https://support.assetbank.co.uk/hc/en-gb/articles/5192032555165-Asset-Bank-API-with-Postman)
and the rate-limiting article), and how the package uses each way in. The README's
[Signing in](../../README.md#signing-in) has the code.

The legacy (on-premise, v1.3.1) API has none of this: it trusts the IP addresses on its allow-list and takes no
credentials.

## Three ways in

| `ASSETBANK_CLOUD_AUTH` | Requests act as | Needs |
|---|---|---|
| `client_credentials` (the default) | the API client's "application" user | a client ID and secret |
| `authorization_code` | the user who signed in | a client ID and secret, a redirect URI, and each user signing in once |
| `ip` | the "application" user | your server's address on the API allow-list |

Asset Bank also offers OAuth2's password grant (`grant_type=password`). The package does not, because it would mean
your application handling users' Asset Bank passwords; use the authorization code grant instead.

## API clients

An administrator creates a client in Asset Bank under **Admin > System > API > Create new client**. A client has:

- a **client ID** (32 hexadecimal characters), which is not secret;
- a **client secret** (64 hexadecimal characters), which is. Keep it in `.env`, never in code or git;
- the **grant types** it may use; and
- for the authorization code grant, its **redirect URI**: https, and matched exactly, character for character.

The same page holds the **IP allow-list**, and the **signing secret** that `POST /sign-url` needs.

## The endpoints

OAuth2 lives beside the API, not under `/rest`: for an Asset Bank at `https://example.assetbank.app/assetbank-example`,

| Endpoint | Used for |
|---|---|
| `GET {url}/oauth/authorize?response_type=code&client_id=…&redirect_uri=…&state=…` | Sending a user to sign in and approve your application. Asset Bank sends them back to the redirect URI with `code` and `state`. |
| `POST {url}/oauth/token` | Getting a token. The body is form-encoded: `grant_type` and the grant's own fields. |
| `POST {url}/oauth/token_info` | Asking whether a token is active and whose it is. HTTP basic authentication with the client ID and secret; the body is `token=…`. |

A token is sent with each API request as `Authorization: Bearer {token}`, with `Accept: application/json`.

## Client credentials

```
POST /oauth/token
grant_type=client_credentials&client_id=…&client_secret=…
```

Asset Bank answers with an `access_token` valid for an hour (`expires_in: 3600`). There is no refresh token: a new one
is simply requested.

What the package does: the first request fetches a token, which is cached (encrypted with your `APP_KEY`, in
`assetbank.cache.store`) until a minute before it expires, keyed by the Asset Bank and client ID, so every process
shares it. If Asset Bank answers a request 401 anyway (the token was revoked, say), the connector forgets the token,
fetches a new one and sends the request once more (`assetbank.reauthenticate`).

## Authorization code

1. Send the user to `oauth()->authorizationUrl($state)`, with a random `state` you keep in their session.
2. They sign in to Asset Bank and approve your application. Asset Bank redirects them to your redirect URI with a
   `code` and the `state`.
3. Check the `state`, then swap the code for a token with `oauth()->exchangeCode($code)`, **within 30 seconds**:
   ```
   POST /oauth/token
   grant_type=authorization_code&code=…&redirect_uri=…&client_id=…&client_secret=…
   ```
4. Asset Bank answers with an `access_token` (an hour) and a `refresh_token`.
5. When the access token expires, swap the refresh token for a new pair:
   ```
   POST /oauth/token
   grant_type=refresh_token&refresh_token=…&client_id=…&client_secret=…
   ```
   The refresh token is replaced each time: keep the new one.

What the package does: `forUser($store, $key)` reads the user's token from a `TokenStore`. Before a request, a token
within a minute of expiry is refreshed under a cache lock (so two processes never spend the same refresh token), and
the new token is written back to the store. The store is read again inside the lock, in case another process got
there first. If Asset Bank refuses the refresh token (expired, revoked, or already spent), the stored token is
forgotten and Asset Bank's error is thrown as an `AssetBankApiException`: the user must sign in again.

`CacheTokenStore` keeps tokens encrypted in a cache store, without expiry. For tokens that must survive a cache flush,
implement `TokenStore` over an encrypted database column.

## IP allow-list

Requests from an allow-listed address need no token and act as the "application" user. It suits a fixed server inside
a trusted network. Keep in mind that anything on that address can then reach the API as the application.

## Acting as a user

Whichever way in, many endpoints take a `userId` query parameter to act as another user, who needs permission for the
action: creating, changing and deleting assets, uploading content, searches, and pending approvals. The resources take
it as an argument (`update($id, $asset, userId: 8)`); requests take it in `$query`.

## Rate limits

Asset Bank allows **2 requests a second** to each cloud instance (15 on a dedicated instance), shared by every client
of that instance, and answers **429 Too Many Requests** to the rest. Its advice is to retry a 429 after a pause,
backing off exponentially.

What the package does: each connector spaces its requests to `ASSETBANK_CLOUD_RATE_LIMIT` a second (2 by default) in
its PHP process, and retries a 429 up to `ASSETBANK_RETRIES` times with exponential backoff from
`assetbank.retries.interval_ms`. Another process, or another application, using the same Asset Bank shares the
allowance, so lower the limit when several run at once.
