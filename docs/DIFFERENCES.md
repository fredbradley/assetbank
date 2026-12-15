# Cloud and legacy: the differences

The cloud API grew out of the on-premise REST API v1.3.1, and most of it is the same: the same resource names and
paths, the same JSON, the same create-with-POST-then-PUT style. These are the places where they differ, and what the
package does about each. [ENDPOINTS.md](../ENDPOINTS.md#support-matrix) has every path side by side.

## Signing in

| | Cloud | Legacy |
|---|---|---|
| Authorisation | OAuth2 (client credentials, authorization code), or an IP allow-list | IP allow-list only |
| Rate limit | 2 requests a second (15 dedicated), 429 beyond it | none documented |

## Only on the cloud

- **Folders (access levels):** list, create, get, update, delete, and their images. Legacy can only search the tree.
- **Categories:** list and get. Legacy can only search the tree.
- **Asset types**, **embedded data mappings**, **keywords** (keyword picker attributes), and the **authenticated
  user** (`users()->me()`).
- **Lightboxes:** create, get and delete them, and add and remove assets. Legacy can list a user's lightboxes and read
  one's contents.
- **List attribute values:** add and delete. Legacy can only read them.
- **Asset conversions** (`GET /assets/{id}/conversion`) and **signed content URLs** (`GET /assets/{id}/content/url`).
- **Pending upload approvals**, and approving an upload.
- On assets: `submitted`, `approved`, `type`, `parents`, `accessLevelIds` and the preview URLs; `assetTypeUrl`,
  `createAsUserId` and `submit` when creating; acting as another user with `userId`.
- In asset search: `assetTypeId`, `approvalStatuses`, `unsubmitted`, `parentIds`, `attributeQueryConjunction`,
  `sortAttributeId`, `sortDescending`; `exactTextMatch` in user search.

## Only on legacy

- **Checkout:** `POST /checkout` (find an asset's checkout), and `GET`/`PUT /assets/{id}/checkout` (who has it; check
  it out, or in with user 0). The cloud has no checkout.
- **Internal resources** the root lists (`contentSaveStatusUrl`, `editorDependenciesUrl`), which Asset Bank marks for
  its own use. The package doesn't cover them.

## The same path, a different answer

| Path | Cloud | Legacy | The package |
|---|---|---|---|
| `GET /users/{u}/lightboxes/{l}` | the lightbox | its contents, as assets | `lightboxes()->contents()` uses `…/contents` on the cloud and this path on legacy; `lightboxes()->get()` is cloud only |
| `GET /assets/{id}/content` | 303 See Other to a signed URL on the file store | the file itself | follows the redirect, dropping the `Authorization` header when it leaves Asset Bank's host |
| `POST /publishing-actions` | 200 with the action | 303 See Other to the action | follows the redirect; both return a `PublishingAction` |
| `GET /publishing-actions/{id}/log` | `startSequence` for the next call | `nextStartSequence` | `PublishingLog::next()` reads either |
| `POST /sign-url` | needs a signing secret (Admin > System > API) | works as is | both read the 303's `Location` as a `SignedUrl` |
| Attribute in an asset | `name` and `value` | `name` or `label`, and `value` | `Asset::value()` and `withAttribute()` match on id, name or label |

## Formats

- **Dates in attributes** are text as Asset Bank's front end writes them (`17/03/2011 16:05:02` on a UK Asset Bank);
  `AssetAttribute::asDate()` reads that and ISO 8601. Timestamps in search results are milliseconds since 1970.
- **Search dates** are sent in `assetbank.search.date_format` (`d/m/Y` unless set) when given as dates.
- **Paging** in asset search: `page` (from 0) and `pageSize` (100 by default) on both.
- **XML**: both APIs can answer in XML; the package asks for JSON.

## Root resource

Both APIs list their resources' URLs under each version in the root (`api_version_1_1`, `_1_2`, `_1_3`). With
`ASSETBANK_DISCOVERY=true` the package takes resource URLs from the `assetbank.discovery.version` entry, as Asset
Bank's documentation recommends, so a later Asset Bank can point the package at a backwards-compatible copy of a
changed resource.
