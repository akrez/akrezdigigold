<?php

namespace App\Console\Commands;

use App\Enums\DivarCategoryEnum;
use App\Services\Scrapers\DivarVehicleScraperService;
use Illuminate\Console\Command;

class DivarVehicleScrapCommand extends Command
{
    protected $signature = 'divar:vehicle-scrap
        {category : cars or motorcycles}
        {brand_model : Exact Divar model value, e.g. "Quick GX L" or "tvs wego 110"}
        {--city_id=1 : Divar city id}
        {--key= : Scrap key (default: YmdHi00)}';

    protected $description = 'scrap divar vehicle ads for a search';

    public function handle(DivarVehicleScraperService $scraperService): int
    {
        $category = DivarCategoryEnum::tryFrom((string) $this->argument('category'));

        if (! $category) {
            $this->error('Invalid category. Use cars or motorcycles.');

            return Command::FAILURE;
        }

        $cityId = (int) $this->option('city_id');

        if ($cityId <= 0) {
            $this->error('Invalid city_id.');

            return Command::FAILURE;
        }

        $brandModel = trim((string) $this->argument('brand_model'));
        $scrapKey = (string) ($this->option('key') ?: now()->format('YmdH000'));

        $scrap = $scraperService->firstOrCreateScrap($scrapKey, $category, $cityId, $brandModel !== '' ? $brandModel : null);

        if (! $scrap) {
            return Command::FAILURE;
        }

        $status = $scraperService->analyze($scrap);

        if ($status === 200) {
            $this->info('Scrap already completed.');
        } elseif ($status === 201) {
            $this->info('Scrap completed.');
        } else {
            $pending = $scrap->divarAds()->whereNull('divar_ad_detail_id')->count();
            $this->warn("Scrap finished with pending items. (key: {$scrapKey}, pending: {$pending})");
        }

        return Command::SUCCESS;
    }
}
