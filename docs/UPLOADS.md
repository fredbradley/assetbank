# Uploading files

Asset Bank never takes a new asset in one request. Both APIs make it in steps: create an empty asset in a folder, then
send its file, then its metadata. For a large file there is one more layer: the file goes up in chunks to a "temp
chunked file", which Asset Bank then copies to the asset.

`AssetBank::assets()->upload()` does all of it:

```php
$asset = AssetBank::assets()->upload(storage_path('speech-day.mov'), folderIds: [12], attributes: [
    'title' => 'Speech Day 2026',
]);
```

This page is what it does, step by step, and how to do the same by hand.

## The steps

### 1. Create the asset

```
POST /rest/assets
{"accessLevels": [{"id": 12}]}
```

At least one folder (access level) is required; without one Asset Bank answers 400. On the cloud you can also send:

- `assetTypeUrl`: the asset type's resource URL, required when the Asset Bank uses asset types
  (`AssetBank::cloud()->assetTypes()->all()` lists them);
- `createAsUserId`: create it as this user;
- `submit`: `false` to leave it in the user's upload area rather than submitting it to live.

Asset Bank answers **201 Created** with the new asset's URL in the `Location` header. By hand:

```php
$created = AssetBank::assets()->create([12], ['assetTypeUrl' => $type->url]);
$created->id();     // 77
```

### 2a. Send a small file in one request

```
PUT /rest/assets/77/content
Content-Type: application/octet-stream
Content-Disposition: attachment; filename=speech-day.jpg

…the file's bytes…
```

The name in `Content-Disposition` becomes the asset's original filename. On the cloud, `?extractEmbeddedData=true`
reads the file's EXIF, IPTC and XMP metadata into its attributes, as the embedded data mappings say, and
`Upload-As-New-Version: true` keeps the old file as a previous version when replacing one.

### 2b. Or send a large file in chunks

A file larger than `assetbank.uploads.chunk_size` (5 MB unless set), or a stream whose size is unknown, goes in
chunks:

1. **Create a temp chunked file:** `POST /rest/temp-chunked-files`. Asset Bank answers 201 with its URL in
   `Location`, ending in an identifier (a UUID).
2. **Send each chunk, in order, from 0:** `PUT /rest/temp-chunked-files/{identifier}/0`, `…/1`, `…/2`, each with
   the chunk's bytes as the body.
3. **Copy it to the asset:** `PUT /rest/assets/77/content` with an empty body and the header
   `X-Copy-Temp-Chunked-File: {the temp chunked file's URL}`, and the `Content-Disposition` as in 2a.
4. **Delete the temp chunked file:** `DELETE /rest/temp-chunked-files/{identifier}`. Asset Bank keeps it on disk
   until it is deleted (or a scheduled job clears it), so always do this, even after a failure.

By hand:

```php
$chunks = AssetBank::tempChunkedFiles();
$temp = $chunks->create();

try {
    $handle = fopen($path, 'rb');
    for ($n = 0; ! feof($handle); $n++) {
        $chunks->chunk($temp->identifier(), $n, fread($handle, 5 * 1024 * 1024));
    }

    AssetBank::cloud()->send(new UpdateAssetContentRequest(77, null, basename($path), tempChunkedFileUrl: $temp->url));
} finally {
    $chunks->delete($temp->identifier());
}
```

### 3. Set its metadata

```
GET /rest/assets/77
PUT /rest/assets/77      (the asset as GET gave it, with the attributes changed)
```

Asset Bank's PUT replaces the metadata with what it is sent, so it must be sent whole. `upload()` does the GET,
applies `attributes` (by attribute id, name or label) with `Asset::withAttributes()`, and PUTs it back.

### 4. Return the asset

`upload()` fetches the asset once more and returns it as Asset Bank stored it.

## When something fails

- If the file is refused (a format the asset type doesn't allow, say, as 415), `upload()` deletes the empty asset it
  made in step 1 and throws Asset Bank's error.
- The temp chunked file is deleted whether or not the copy succeeded.
- A chunk is a PUT of the same bytes to the same place, so a retry after a 429 sends it again safely; the stream is
  rewound before each attempt.
- Uploads and downloads use `ASSETBANK_TRANSFER_TIMEOUT` (300 seconds) rather than the request timeout.

## Replacing a file

```php
AssetBank::assets()->replaceContent(77, storage_path('better.jpg'));
AssetBank::cloud()->assets()->replaceContent(77, storage_path('v2.jpg'), asNewVersion: true);
```

The same as step 2, chunked when the file is large.

## What can be uploaded

A path, an `SplFileInfo` (such as Laravel's `UploadedFile`), an open handle or a PSR-7 stream. For bytes already in
memory, wrap them: `GuzzleHttp\Psr7\Utils::streamFor($bytes)`, and give a `filename`.
