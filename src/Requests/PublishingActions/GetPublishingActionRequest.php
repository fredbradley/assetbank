<?php

namespace FredBradley\AssetBank\Requests\PublishingActions;

use FredBradley\AssetBank\Data\PublishingAction;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * A publishing action: GET /publishing-actions/{publishingActionId}.
 *
 * Asset Bank answers the action's name and log URL, mapped to a PublishingAction.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Publishing Actions
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.29 Publishing Action Instance Resource
 */
class GetPublishingActionRequest extends ItemRequest
{
    protected ?string $dto = PublishingAction::class;

    protected ?string $rootKey = 'publishingActionsUrl';

    protected ?string $rootPath = '/publishing-actions';

    /**
     * @param  int|string  $publishingActionId  The action's id.
     */
    public function __construct(public readonly int|string $publishingActionId) {}

    public function resolveEndpoint(): string
    {
        return '/publishing-actions/'.Path::segment($this->publishingActionId);
    }
}
