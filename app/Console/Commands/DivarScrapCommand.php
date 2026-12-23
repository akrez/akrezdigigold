<?php

namespace App\Console\Commands;

use App\Events\ScrapCompletedEvent;
use App\Services\Scrapers\DivarScraperService;
use Illuminate\Console\Command;

class DivarScrapCommand extends Command
{
    protected $signature = 'divar:scrap {query : Divar search query, e.g. "tvs wego 110"} {--city=1 : Divar city id} {--key= : Scrap key (default: YmdHi00)}';

    protected $description = 'scrap divar ads for a search query';

    public function handle(DivarScraperService $scraperService): int
    {
        $query = $this->argument('query');
        if (! $query) {
            $this->error('Invalid Query');

            return Command::FAILURE;
        }

        $category = $scraperService->searchKey($query, (string) $this->option('city'));
        $scrapKey = $this->option('key') ?? now()->format('YmdHi00');

        $scrap = $scraperService->firstOrCreateScrap($scrapKey, $category);
        if (! $scrap) {
            return Command::FAILURE;
        }

        $status = $scraperService->analyze($scrap);
        if ($status == 201) {
            $scrap->refresh();
            ScrapCompletedEvent::dispatch($scrap);
        }
        $this->info('End');

        return Command::SUCCESS;
    }
}
