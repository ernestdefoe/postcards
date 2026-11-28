<?php

namespace ErnestDefoe\Postcards\Listener;

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\TagStyle;
use Flarum\Tags\Event\Deleting;

/**
 * A deleted tag takes its cover file and its Postcards row with it. (There is
 * no foreign key to `tags`: flarum/tags is optional.) Registered only while
 * flarum/tags is enabled.
 */
class ForgetTag
{
    public function __construct(private CoverStore $covers)
    {
    }

    public function handle(Deleting $event): void
    {
        // Removing the cover deletes its file; the rest of the row goes with it.
        $this->covers->remove((int) $event->tag->id);
        TagStyle::query()->whereKey($event->tag->id)->delete();
    }
}
