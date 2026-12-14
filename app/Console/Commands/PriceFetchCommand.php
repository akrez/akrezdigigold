<?php

namespace App\Console\Commands;

use App\Enums\SourceEnum;
use App\Services\PriceFetchService;
use App\Services\Prices\DigikalaPriceService;
use App\Services\Prices\EcogoldPriceService;
use App\Services\Prices\MelligoldPriceService;
use App\Services\Prices\MilligoldPriceService;
use App\Services\Prices\TalaseaPriceService;
use App\Services\Prices\TechnogoldPriceService;
use App\Services\Prices\TgjuPriceService;
use App\Services\Prices\WallgoldPriceService;
use Illuminate\Console\Command;

class PriceFetchCommand extends Command
{
    protected $signature = 'price:fetch {--key= : fetch key (default: YmdHi000)}';

    protected $description = 'price fetch';

    public function handle(): int
    {
        $priceKey = $this->option('key') ?? now()->format('YmdHi000');

        app(PriceFetchService::class)->fetch([
            SourceEnum::DIGIKALA->name => DigikalaPriceService::class,
            SourceEnum::WALLGOLD->name => WallgoldPriceService::class,
            SourceEnum::TALASEA->name => TalaseaPriceService::class,
            // SourceEnum::MELLIGOLD->name => MelligoldPriceService::class,
            SourceEnum::MILLIGOLD->name => MilligoldPriceService::class,
            // SourceEnum::ECOGOLD->name => EcogoldPriceService::class,
            SourceEnum::TGJU->name => TgjuPriceService::class,
            // SourceEnum::TECHNOGOLD->name => TechnogoldPriceService::class,
        ], $priceKey);

        app(PriceFetchService::class)->forgetChartsCache();

        return self::SUCCESS;
    }
}
