<?php

namespace App\Services;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Http\Resources\PriceResource;
use App\Models\Price;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PriceFetchService extends Service
{
    const RETRY_TIMES = 3;

    const RETRY_SLEEP_MS = 500;

    const TIMEOUT_SECONDS = 10;

    const CHARTS_CACHE_TTL = 59;

    const CHARTS_CACHE_SUB_SECONDS = 3600;

    public function fetch(array $serviceClassNames, ?string $priceKey): ?Price
    {
        try {
            $responses = Http::pool(function (Pool $pool) use ($serviceClassNames) {
                foreach ($serviceClassNames as $serviceClassName) {
                    $service = app($serviceClassName);
                    $pool
                        ->as($serviceClassName)
                        ->withHeaders($service->getHeaders())
                        ->timeout(static::TIMEOUT_SECONDS)
                        ->retry(
                            times: static::RETRY_TIMES,
                            sleepMilliseconds: static::RETRY_SLEEP_MS,
                            when: fn (\Throwable $e) => $e instanceof ConnectionException,
                            throw: false,
                        )
                        ->get($service->getEndpoint());
                }
            });

            foreach ($responses as $serviceClassName => $response) {
                if ($response instanceof Response && $response->successful()) {
                    $service = app($serviceClassName);
                    $price = $service->extractPrice($response->json());
                    if ($price) {
                        $this->store(
                            $service->getSourceEnum(),
                            $service->getCaratEnum(),
                            $price,
                            $priceKey
                        );
                    }
                }
            }

            return null;
        } catch (\Throwable $e) {
            $this->logError($e);

            return null;
        }
    }

    protected function getChartsCacheKey(): string
    {
        return implode('::', [__CLASS__, __FUNCTION__, 'charts', self::CHARTS_CACHE_SUB_SECONDS]);
    }

    public function forgetChartsCache(): void
    {
        Cache::forget($this->getChartsCacheKey());
    }

    public function getChartsCache(): array
    {
        return Cache::remember($this->getChartsCacheKey(), self::CHARTS_CACHE_TTL, function () {
            return $this->getCharts(self::CHARTS_CACHE_SUB_SECONDS);
        });
    }

    public function getCharts(int $seconds): array
    {
        $result = [];
        $prices = Price::query()
            ->where('created_at', '>=', now()->subSeconds($seconds))
            ->orderBy('created_at', 'ASC')
            ->get();
        foreach ($prices as $price) {
            $key = $price->carat.'::'.$price->source;
            if (empty($result[$key])) {
                $result[$key] = ['source' => $price->source,  'carat' => $price->carat,  'prices' => []];
            }
            $result[$key]['prices'][] = (new PriceResource($price))->resolve();
        }

        return array_values($result);
    }

    protected function store(SourceEnum $source, CaratEnum $carat, int $price, ?string $priceKey): ?Price
    {
        try {
            return Price::create([
                'source' => $source->name,
                'carat' => $carat->name,
                'price' => $price,
                'price_key' => $priceKey,
            ]);
        } catch (\Throwable $e) {
            $this->logError($e);

            return null;
        }
    }
}
