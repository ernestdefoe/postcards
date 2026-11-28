<?php

namespace ErnestDefoe\Postcards\Job;

use ErnestDefoe\Postcards\Cover\CardWriter;
use Flarum\Discussion\Discussion;
use Flarum\Queue\AbstractJob;
use Illuminate\Contracts\Queue\Queue;

/**
 * Builds the cards of every discussion, 200 at a time: each job does one
 * chunk (two reads and one upsert) and queues the next, so no job holds the
 * whole forum in memory or runs for minutes.
 *
 * Queued when the extension is enabled, from the admin page's Rebuild button
 * and by `php flarum postcards:rebuild`.
 */
class RebuildCards extends AbstractJob
{
    public const CHUNK = 200;

    public function __construct(public int $afterId = 0)
    {
    }

    public function handle(CardWriter $writer, Queue $queue): void
    {
        $discussions = Discussion::query()
            ->where('id', '>', $this->afterId)
            ->orderBy('id')
            ->limit(self::CHUNK)
            ->with('firstPost')
            ->get();

        $writer->write($discussions);

        if ($discussions->count() === self::CHUNK) {
            $queue->push(new self((int) $discussions->last()->id));
        }
    }
}
