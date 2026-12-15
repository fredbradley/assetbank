<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Requests\CreateRequest;
use FredBradley\AssetBank\Support\Path;
use JsonSerializable;

/**
 * Create a lightbox: POST /users/{userId}/lightboxes.
 *
 * A user may not have two lightboxes with the same name: Asset Bank answers 409 Conflict.
 *
 * Body (JSON):
 *  - name (required): the lightbox's name
 *  - description: its description
 *
 * Asset Bank answers 201 Created with the new lightbox's URL in the Location header, mapped to a CreatedResource.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class CreateLightboxRequest extends CreateRequest
{
    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  array<mixed>|JsonSerializable  $body  The JSON body: Asset Bank's field names and values, or a model.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $userId, array|JsonSerializable $body = [], array $query = [])
    {
        $this->setBody($body, $query);
    }

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes';
    }
}
