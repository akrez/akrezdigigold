<?php

namespace App\Listeners;

use App\Events\ScrapCompletedEvent;
use App\Models\Scrap;
use Illuminate\Contracts\Queue\ShouldQueue;

class DeletePreviousScraps implements ShouldQueue
{
    public function handle(ScrapCompletedEvent $event): void
    {
        $scrap = $event->scrap;

        Scrap::query()
            ->where('source', $scrap->source)
            ->where('category', $scrap->category)
            ->where('id', '<', $scrap->id)
            ->delete();
    }
}
