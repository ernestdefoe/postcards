<?php

namespace ErnestDefoe\Postcards\Listener;

use ErnestDefoe\Postcards\Job\RebuildCards;
use Flarum\Extension\Event\Enabled;
use Illuminate\Contracts\Queue\Queue;

/**
 * Enabling Postcards queues the first cover build, so existing discussions
 * have covers without anyone pressing Rebuild. On a forum with the sync
 * queue it runs during the enable request, 200 discussions per step.
 */
class QueueFirstBuild
{
    public function __construct(private Queue $queue)
    {
    }

    public function handle(Enabled $event): void
    {
        if ($event->extension->getId() === 'ernestdefoe-postcards') {
            $this->queue->push(new RebuildCards());
        }
    }
}
