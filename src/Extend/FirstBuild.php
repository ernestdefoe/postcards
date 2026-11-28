<?php

namespace ErnestDefoe\Postcards\Extend;

use ErnestDefoe\Postcards\Job\RebuildCards;
use Flarum\Extend\ExtenderInterface;
use Flarum\Extend\LifecycleInterface;
use Flarum\Extension\Extension;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Queue\Queue;

/**
 * Queues the first cover build when Postcards is enabled, so existing
 * discussions have covers without anyone pressing Rebuild.
 *
 * 🚨 A lifecycle extender, not an `Extension\Event\Enabled` listener: in the
 * request that enables Postcards its own listeners aren't registered yet, so
 * a listener would never hear its own enable. Core calls onEnable() right
 * after running the migrations.
 */
class FirstBuild implements ExtenderInterface, LifecycleInterface
{
    public function extend(Container $container, ?Extension $extension = null): void
    {
        // Nothing to register: this extender only acts on enable.
    }

    public function onEnable(Container $container, Extension $extension): void
    {
        $this->queue($container->make(Queue::class));
    }

    private function queue(Queue $queue): void
    {
        $queue->push(new RebuildCards());
    }

    public function onDisable(Container $container, Extension $extension): void
    {
        // Disabling keeps the cards; purging drops the table.
    }
}
