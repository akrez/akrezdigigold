<?php

namespace App\Console\Commands;

use App\Services\PriceFetchService;
use Illuminate\Console\Command;

class PriceFetchCommand extends Command
{
    protected $signature = 'price:fetch {--key= : fetch key (default: YmdHi000)}';

    protected $description = 'price fetch';

    public function handle(): int
    {
        $priceKey = $this->option('key') ?? now()->format('YmdHi000');

        $priceFetchService = app(PriceFetchService::class);
        $priceFetchService->fetch($priceKey);
        $priceFetchService->forgetChartsCache();

        return self::SUCCESS;
    }
}
