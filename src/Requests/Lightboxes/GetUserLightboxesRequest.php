<?php

namespace FredBradley\AssetBank\Requests\Lightboxes;

use FredBradley\AssetBank\Data\Lightbox;
use FredBradley\AssetBank\Requests\ListRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A user's lightboxes: GET /users/{userId}/lightboxes.
 *
 * Each lightbox's name, size and where its contents are, in the order the user chose.
 *
 * Asset Bank answers a JSON list of lightboxes, mapped to a Collection of Lightbox.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.24 User Lightboxes Resource
 */
class GetUserLightboxesRequest extends ListRequest
{
    protected ?string $dto = Lightbox::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     */
    public function __construct(public readonly int|string $userId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes';
    }
}
