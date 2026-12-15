<?php

namespace FredBradley\AssetBank\Requests\PublishingActions;

use FredBradley\AssetBank\Data\PublishingLog;
use FredBradley\AssetBank\Requests\ItemRequest;
use FredBradley\AssetBank\Support\Path;

/**
 * What a publishing action has published and unpublished: GET /publishing-actions/{publishingActionId}/log.
 *
 * The assets whose files the action has published or unpublished since the sequence number given, and the sequence
 * number to give next time. Leave startSequence out (legacy) or send 0 (cloud) for the whole log. Sequence numbers
 * are used rather than times, so the clocks needn't agree.
 *
 * Query parameters:
 *  - startSequence: Where to start: the sequence number the last call returned.
 *
 * Asset Bank answers the events and the next sequence number, mapped to a PublishingLog.
 *
 * Both the cloud and the legacy API.
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Publishing Actions
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.29 Publishing Action Log Resource
 */
class GetPublishingActionLogRequest extends ItemRequest
{
    protected ?string $dto = PublishingLog::class;

    protected bool $cacheable = false;

    protected ?string $rootKey = 'publishingActionsUrl';

    protected ?string $rootPath = '/publishing-actions';

    /**
     * @param  int|string  $publishingActionId  The action's id.
     * @param  array<string, mixed>  $query  Query parameters, as listed above.
     */
    public function __construct(public readonly int|string $publishingActionId, array $query = [])
    {
        $this->setQuery($query);
    }

    public function resolveEndpoint(): string
    {
        return '/publishing-actions/'.Path::segment($this->publishingActionId).'/log';
    }
}
