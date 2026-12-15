<?php

namespace FredBradley\AssetBank\Cloud\Requests\Lightboxes;

use FredBradley\AssetBank\Data\Lightbox;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A lightbox: GET /users/{userId}/lightboxes/{lightboxId}.
 *
 * Asset Bank answers the lightbox as JSON, mapped to a Lightbox.
 *
 * The cloud API only.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Lightboxes
 */
class GetLightboxRequest extends ItemRequest
{
    protected ?string $dto = Lightbox::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'usersUrl';

    protected ?string $rootPath = '/users';

    /**
     * @param  int|string  $userId  The user's id.
     * @param  int|string  $lightboxId  The lightbox's id.
     */
    public function __construct(public readonly int|string $userId, public readonly int|string $lightboxId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.Path::segment($this->userId).'/lightboxes/'.Path::segment($this->lightboxId);
    }
}
