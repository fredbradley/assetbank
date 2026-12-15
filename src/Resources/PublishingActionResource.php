<?php

namespace FredBradley\AssetBank\Resources;

use FredBradley\AssetBank\AssetBankApiException;
use FredBradley\AssetBank\Data\PublishingAction;
use FredBradley\AssetBank\Data\PublishingEvent;
use FredBradley\AssetBank\Data\PublishingLog;
use FredBradley\AssetBank\Requests\PublishingActions\GetPublishingActionLogRequest;
use FredBradley\AssetBank\Requests\PublishingActions\GetPublishingActionRequest;
use FredBradley\AssetBank\Requests\PublishingActions\LookupPublishingActionRequest;
use Illuminate\Support\LazyCollection;

/**
 * Publishing actions: the jobs that publish assets' files to somewhere else (a website, a share), and the log of what
 * each has published and unpublished, from AssetBank::publishingActions().
 *
 * To keep another system in step, store the sequence number each log() call returns and ask from it next time:
 *
 *     $log = AssetBank::publishingActions()->log(2, $lastSequence);
 *     foreach ($log->events as $event) { … }
 *     $lastSequence = $log->next();
 *
 * @see https://documenter.getpostman.com/view/10518051/TVK8Zyxr Cloud: Publishing Actions
 * @see docs/legacy/Asset Bank REST API v1.3.1.pdf Legacy: p.29
 */
class PublishingActionResource extends BaseResource
{
    /**
     * A publishing action, found by its id: POST /publishing-actions {publishingActionId}. The legacy API answers with
     * a redirect to the action, which is followed.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function lookup(int|string $publishingActionId): PublishingAction
    {
        return $this->fetch(new LookupPublishingActionRequest($publishingActionId));
    }

    /**
     * A publishing action: GET /publishing-actions/{publishingActionId}.
     *
     * @throws AssetBankApiException When Asset Bank answers with an error, as NotFoundException when there is no such action.
     */
    public function get(int|string $publishingActionId): PublishingAction
    {
        return $this->fetch(new GetPublishingActionRequest($publishingActionId));
    }

    /**
     * As get(), but null when there is no such action.
     *
     * @throws AssetBankApiException When Asset Bank answers with any other error.
     */
    public function find(int|string $publishingActionId): ?PublishingAction
    {
        return $this->fetchOrNull(new GetPublishingActionRequest($publishingActionId));
    }

    /**
     * What the action has published and unpublished since a sequence number (the whole log from 0), and the number
     * to ask from next time: GET /publishing-actions/{publishingActionId}/log?startSequence=….
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function log(int|string $publishingActionId, int $startSequence = 0): PublishingLog
    {
        return $this->fetch(new GetPublishingActionLogRequest($publishingActionId, ['startSequence' => $startSequence]));
    }

    /**
     * Every event since a sequence number, asking for the log again from each answer's next sequence number until
     * there is nothing new.
     *
     * @return LazyCollection<int, PublishingEvent>
     *
     * @throws AssetBankApiException When Asset Bank answers with an error.
     */
    public function events(int|string $publishingActionId, int $startSequence = 0): LazyCollection
    {
        return LazyCollection::make(function () use ($publishingActionId, $startSequence) {
            $sequence = $startSequence;

            while (true) {
                $log = $this->log($publishingActionId, $sequence);

                foreach ($log->events ?? [] as $event) {
                    yield $event;
                }

                $next = $log->next();

                if ($next === null || $next <= $sequence || ($log->events?->isEmpty() ?? true)) {
                    return;
                }

                $sequence = $next;
            }
        });
    }
}
