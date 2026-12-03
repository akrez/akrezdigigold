<?php

namespace App\Listeners;

use App\Events\ScrapCompletedEvent;
use App\Services\ScrapAnalyzeService;

class ForgetCheapestVariantsCache
{
    public function __construct(
        protected ScrapAnalyzeService $scrapService,
    ) {}

    public function handle(ScrapCompletedEvent $event): void
    {
        $this->scrapService->forgetCheapestVariantsCache();
    }
}
