<?php

namespace ErnestDefoe\Postcards\Job;

use ErnestDefoe\Postcards\Card;
use Flarum\Discussion\Discussion;
use Flarum\Queue\AbstractJob;
use Illuminate\Contracts\Queue\Queue;

/**
 * Copies the totals FoF or michaelbelgium Discussion Views keep in
 * `discussions.view_count` into Postcards' own counter, 500 discussions per
 * job. Each card keeps the larger of the two numbers, so running it twice (or
 * after Postcards has counted for a while) never lowers a count.
 *
 * Only queued when that column exists (DiscussionEndpoints checks).
 */
class ImportViews extends AbstractJob
{
    public const CHUNK = 500;

    public function __construct(public int $afterId = 0)
    {
    }

    public function handle(Queue $queue): void
    {
        $theirs = Discussion::query()
            ->where('id', '>', $this->afterId)
            ->orderBy('id')
            ->limit(self::CHUNK)
            ->pluck('view_count', 'id');

        $ours = Card::query()->whereIn('discussion_id', $theirs->keys())->pluck('view_count', 'discussion_id');
        $rows = [];

        foreach ($theirs as $id => $count) {
            $best = max((int) $count, (int) ($ours[$id] ?? 0));

            if ($best > 0 && $best > (int) ($ours[$id] ?? 0)) {
                $rows[] = ['discussion_id' => (int) $id, 'view_count' => $best];
            }
        }

        if ($rows !== []) {
            Card::query()->upsert($rows, ['discussion_id'], ['view_count']);
        }

        if ($theirs->count() === self::CHUNK) {
            $queue->push(new self((int) $theirs->keys()->last()));
        }
    }
}
