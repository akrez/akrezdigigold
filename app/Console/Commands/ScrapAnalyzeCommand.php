<?php

namespace App\Console\Commands;

use App\Enums\SourceEnum;
use App\Events\ScrapCompletedEvent;
use App\Services\ScrapAnalyzeService;
use App\Services\Scrapers\DigiKalaScraperService;
use App\Services\Scrapers\SnappShopScraperService;
use Illuminate\Console\Command;

class ScrapAnalyzeCommand extends Command
{
    protected $signature = 'scrap:analyze {source : Source to scrape} {category : Category/slug to scrape} {--key= : Scrap key (default: YmdH0000)}';

    protected $description = 'scrap analyze';

    public function handle(): int
    {
        $source = $this->argument('source') ?? null;
        $source = strtoupper($source);

        $category = $this->argument('category');
        $scrapKey = $this->option('key') ?? now()->format('YmdH0000');

        if (! $category) {
            $this->error('Invalid Category');

            return Command::FAILURE;
        }

        $scraperServiceClassName = match ($source) {
            SourceEnum::DIGIKALA->name => DigiKalaScraperService::class,
            SourceEnum::SNAPSHOP->name => SnappShopScraperService::class,
            default => null,
        };
        if (! $scraperServiceClassName) {
            $this->error('Invalid Source');

            return Command::FAILURE;
        }

        $scraperService = app($scraperServiceClassName);

        $scrap = $scraperService->firstOrCreateScrap($scrapKey, $category);
        if (! $scrap) {
            return Command::FAILURE;
        }

        $status = $scraperService->analyze($scrap);
        if ($status > 200) {
            app(ScrapAnalyzeService::class)->forgetCache();
            if ($status == 201) {
                $scrap->refresh();
                ScrapCompletedEvent::dispatch($scrap);
            }
        }
        $this->info('End');

        return Command::SUCCESS;
    }
}
