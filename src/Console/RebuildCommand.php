<?php

namespace ErnestDefoe\Postcards\Console;

use ErnestDefoe\Postcards\Job\RebuildCards;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\Queue;

/**
 * php flarum postcards:rebuild: queue the cover rebuild from the command
 * line, for boards too big to wait on the admin button.
 */
class RebuildCommand extends Command
{
    protected $signature = 'postcards:rebuild';

    protected $description = 'Pick every discussion\'s cover and excerpt again (queued, 200 at a time).';

    public function handle(Queue $queue): int
    {
        $queue->push(new RebuildCards());
        $this->info('Queued. Covers are rebuilt 200 discussions at a time.');

        return self::SUCCESS;
    }
}
