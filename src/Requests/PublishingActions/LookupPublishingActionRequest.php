<?php

namespace FredBradley\AssetBank\Requests\PublishingActions;

use FredBradley\AssetBank\Data\PublishingAction;
use FredBradley\AssetBank\Requests\WriteRequest;
use Saloon\Enums\Method;

/**
 * Find a publishing action by id: POST /publishing-actions.
 *
 * POSTing a publishing action's id finds its resource. The legacy API answers 303 See Other to the action's URL,
 * which is followed; the cloud answers with the action itself.
 *
 * Body (JSON):
 *  - publishingActionId (required): the action's id
 *
 * Asset Bank answers the publishing action, mapped to a PublishingAction.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Publishing Actions
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.29 Publishing Actions Base Resource
 */
class LookupPublishingActionRequest extends WriteRequest
{
    protected Method $method = Method::POST;

    protected ?string $dto = PublishingAction::class;

    protected ?string $rootKey = 'publishingActionsUrl';

    protected ?string $rootPath = '/publishing-actions';

    /**
     * @param  int|string  $publishingActionId  The action's id.
     */
    public function __construct(public readonly int|string $publishingActionId)
    {
        $this->setBody(['publishingActionId' => (int) $publishingActionId]);
    }

    public function resolveEndpoint(): string
    {
        return '/publishing-actions';
    }
}
