<?php

namespace App\Services;

use App\Http\Resources\VariantResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ScrapAnalyzeService extends Service
{
    const CHEAPEST_CACHE_TTL = 600;

    const CHEAPEST_VARIANTS_LIMIT = 10;

    const CHEAPEST_VARIANTS_HOURS = 240;

    protected function getCheapestVariantsCacheKey(): string
    {
        return implode('::', [__CLASS__, __FUNCTION__, 'cheapest_variants', self::CHEAPEST_VARIANTS_LIMIT, self::CHEAPEST_VARIANTS_HOURS]);
    }

    public function forgetCheapestVariantsCache(): void
    {
        Cache::forget($this->getCheapestVariantsCacheKey());
    }

    public function getCheapestVariantsCache(): array
    {
        return Cache::remember($this->getCheapestVariantsCacheKey(), self::CHEAPEST_CACHE_TTL, function () {
            return $this->getCheapestVariants(self::CHEAPEST_VARIANTS_LIMIT, self::CHEAPEST_VARIANTS_HOURS);
        });
    }

    public function getCheapestVariants(int $limit, int $hours)
    {
        $latestScraps = DB::table('scraps')
            ->selectRaw('MAX(id)')
            ->where('variants_saved_at', '>=', now()->subHours($hours))
            ->groupBy('source', 'category');

        $rankedVariants = DB::table('variants')
            ->join('scraps', 'scraps.id', '=', 'variants.scrap_id')
            ->join('products', 'products.id', '=', 'variants.product_id')
            ->whereIn('scraps.id', $latestScraps)
            ->where('variants.price_per_gram', '>', 0)
            ->select([
                'scraps.source',
                'scraps.category',
                'products.title',
                'products.product_url',
                'products.image_url',
                'variants.id',
                'variants.price',
                'variants.size',
                'variants.carat',
                'variants.seller',
            ])->selectRaw('
                ROW_NUMBER() OVER (
                    PARTITION BY scraps.source, scraps.category, variants.carat
                    ORDER BY variants.price_per_gram ASC, variants.id ASC
                ) AS row_num
            ');

        $variants = DB::query()
            ->fromSub($rankedVariants, 'ranked')
            ->where('row_num', '<=', $limit)
            ->get();

        $result = [];
        foreach ($variants as $variant) {
            $key = $variant->carat . '::' . $variant->category . '::' . $variant->source;
            if (empty($result[$key])) {
                $result[$key] = ['source' => $variant->source,  'category' => $variant->category,  'carat' => $variant->carat,  'variants' => []];
            }
            $result[$key]['variants'][] = (new VariantResource($variant))->resolve();
        }

        return array_values($result);
    }
}
