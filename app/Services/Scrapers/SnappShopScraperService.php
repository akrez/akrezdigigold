<?php

namespace App\Services\Scrapers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Models\Page;
use App\Models\Product;
use App\Models\Scrap;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SnappShopScraperService extends AbstractScraperService
{
    protected const API_BASE = 'https://apix.snappshop.ir';

    public function getSourceEnum(): SourceEnum
    {
        return SourceEnum::SNAPSHOP;
    }

    public function scrapeTotalPages(Scrap $scrap): void
    {
        try {
            if ($scrap->total_pages) {
                return;
            }

            $totalPages = $this->scrapePageBatch($scrap, [1]);
            if ($totalPages !== null) {
                $this->markTotalPages($scrap, $totalPages);
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    public function scrapePagesAndSaveProducts(Scrap $scrap): void
    {
        if (
            ! $scrap->total_pages ||
            $scrap->products_saved_at
        ) {
            return;
        }

        try {
            $pageNumbers = range(1, $scrap->total_pages);
            $savedPageNumbers = Page::query()->where('scrap_id', $scrap->id)->pluck('number')->all();
            $missingPageNumbers = array_values(array_diff($pageNumbers, $savedPageNumbers));

            if ($missingPageNumbers) {
                foreach (array_chunk($missingPageNumbers, 10) as $pageNumbersBatch) {
                    $this->scrapePageBatch($scrap, $pageNumbersBatch);
                }
            }

            $savedPageNumbers = Page::query()->where('scrap_id', $scrap->id)->pluck('number')->all();
            if (! array_diff($pageNumbers, $savedPageNumbers)) {
                $this->markProductsSaved($scrap);
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    protected function scrapePageBatch(Scrap $scrap, array $pageNumbers): ?int
    {
        try {
            $totalPages = 0;
            $responses = $this->fetchPages($scrap->category, $pageNumbers);
            foreach ($responses as $pageNumber => $response) {
                if ($response instanceof ConnectionException) {
                    $this->logError($response);
                } elseif ($response->successful()) {
                    $totalPages = intval($totalPages ?: $this->getTotalPages($response));
                    $page = $this->updateOrCreatePage($scrap->id, $pageNumber);
                    if ($page) {
                        $this->completePage(
                            $page,
                            $this->saveProductsFromResponse($scrap, $page, $response)
                        );
                    }
                }
            }

            return $totalPages;
        } catch (\Exception $e) {
            $this->logError($e);

            return null;
        }
    }

    protected function fetchPages(string $category, array $pages): array
    {
        return Http::pool(fn ($pool) => collect($pages)->map(
            fn ($page) => $pool->as($page)
                ->withHeaders($this->getHeaders())
                ->timeout(30)
                ->post(self::API_BASE.'/landing/v2?lat=35.00&lng=51.00', [
                    'exclude_filters' => true,
                    'is_available' => true,
                    'page_type' => 'category',
                    'render' => 4,
                    'skip' => $page,
                    'slug' => $category,
                ])
        )->toArray());
    }

    protected function getTotalPages(mixed $response): int
    {
        return intval($response->json('data.structure.2.pagination.total_pages'));
    }

    protected function saveProductsFromResponse(Scrap $scrap, Page $page, mixed $response): int
    {
        try {
            if ($response instanceof ConnectionException) {
                $this->logError($response);

                return static::ERROR_CONNECTION;
            }
            if (! $response->successful()) {
                return $response->status();
            }

            $items = $this->parseProductsFromResponse($response);
            $saved = false;
            foreach ($items as $item) {
                $productId = str_replace('snp-', '', basename($item['href'] ?? ''));
                if ($productId) {
                    $product = $this->updateOrCreateProduct($scrap->id, $page->id, $productId, [
                        'title' => $item['title'] ?? '',
                        'image_url' => $item['image']['src'] ?? null,
                        'product_url' => 'https://snappshop.ir/product/snp-'.$productId,
                    ]);
                    if ($product) {
                        $saved = true;
                    }
                }
            }

            return $saved ? $response->status() : static::ERROR_JSON;
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return static::ERROR_CATCH;
    }

    protected function parseProductsFromResponse(mixed $response): array
    {
        return (array) $response->json('data.structure.2.items', []);
    }

    public function scrapeProductsAndSaveVariants(Scrap $scrap): void
    {
        if (
            ! $scrap->total_pages ||
            ! $scrap->products_saved_at ||
            $scrap->variants_saved_at
        ) {
            return;
        }

        Product::pending($scrap->id)
            ->chunkById(60, function ($products) use ($scrap) {
                try {
                    $products = $products->keyBy('external_id');
                    $externalIds = $products->map(fn ($p) => $p->external_id)->toArray();
                    $responses = $this->fetchProducts($externalIds);
                    foreach ($responses as $productId => $response) {
                        $product = $products[$productId] ?? null;
                        if ($product) {
                            $this->completeProduct(
                                $product,
                                $this->saveVariantsFromResponse($scrap->id, $product, $response)
                            );
                        }
                    }
                } catch (\Exception $e) {
                    $this->logError($e);
                }
            });

        if (
            Product::notPending($scrap->id)->count() > 0 &&
            Product::pending($scrap->id)->count() === 0
        ) {
            $this->markVariantsSaved($scrap);
        }
    }

    protected function fetchProducts(array $productIds): array
    {
        return Http::pool(fn ($pool) => collect($productIds)->map(
            fn ($productId) => $pool->as($productId)
                ->withHeaders($this->getHeaders())
                ->timeout(30)
                ->get(self::API_BASE.'/products/v2/'.$productId, [
                    'lat' => 35.00,
                    'lng' => 51.00,
                ])
        )->toArray());
    }

    protected function saveVariantsFromResponse(int $scrapId, Product $product, $response): int
    {
        try {
            if ($response instanceof ConnectionException) {
                $this->logError($response);

                return static::ERROR_CONNECTION;
            }
            if (! $response->successful()) {
                return $response->status();
            }
            $data = (array) $response->json('data', []);
            $sellers = [];
            foreach ($data['vendors'] ?? [] as $vendor) {
                $sellers[$vendor['id']] = $vendor['title'] ?? '';
            }
            $attributes = [];
            foreach ($data['configurable_attribute'] ?? [] as $configurableAttribute) {
                $attributes[$configurableAttribute['value']['id']] = $configurableAttribute['value']['title'];
            }
            $saved = false;
            foreach ($data['variants'] ?? [] as $variant) {
                $size = $this->parseSize(
                    $attributes,
                    $variant['attribute_ids'] ?? [],
                    $data['attributes'] ?? [],
                    $data['content']['title_fa'] ?? $data['page']['title'] ?? null
                );
                foreach ($variant['vendor'] ?? [] as $vendor) {
                    $variant = $this->updateOrCreateVariant(
                        $scrapId,
                        $product->id,
                        $vendor['vendor_product_info_id'] ?? '',
                        $this->parseCarat($data['attributes'] ?? []),
                        trim($sellers[$vendor['vendor_id']] ?? ''),
                        $size,
                        floatval(empty($vendor['special_price']) ? ($vendor['price'] ?? 0) : $vendor['special_price']) * 10
                    );
                    if ($variant) {
                        $saved = true;
                    }
                }
            }

            return $saved ? $response->status() : static::ERROR_JSON;
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return static::ERROR_CATCH;
    }

    protected function parseCarat(array $attributes): ?CaratEnum
    {
        foreach ($attributes as $attribute) {
            if (strpos($attribute['title'] ?? '', 'عیار') !== false) {
                $carat = $this->sanitizeNumber($attribute['value'] ?? '');
                if ($carat) {
                    $carat = floatval($carat);
                    switch ($carat) {
                        case 18:
                        case 750:
                            return CaratEnum::CARAT_18;
                        case 24:
                        case 995:
                            return CaratEnum::CARAT_24;
                        case 900:
                            return CaratEnum::CARAT_900;
                        case 999:
                        case 999.9:
                            return CaratEnum::CARAT_9999;
                        default:
                    }
                }
            }
        }

        return null;
    }

    protected function parseSize($attributes, $attributeIds, array $productAttributes = [], ?string $title = null): float
    {
        foreach ($attributeIds as $attributeId) {
            if (isset($attributes[$attributeId['attribute_value_id']])) {
                $size = $this->convertWeightToGram($attributes[$attributeId['attribute_value_id']]);
                if ($size !== null) {
                    return $size;
                }
            }
        }

        foreach ($productAttributes as $attribute) {
            if (strpos($attribute['title'] ?? '', 'وزن') !== false) {
                $size = $this->convertWeightToGram($attribute['value'] ?? '');
                if ($size !== null) {
                    return $size;
                }
            }
        }

        if ($title) {
            if (preg_match('/وزن\s*([\d.]+)\s*گرم/u', $title, $matches)) {
                return floatval($matches[1]);
            }
            if (preg_match('/وزن\s*([\d.]+)\s*سوت/u', $title, $matches)) {
                return floatval($matches[1]) * 0.001;
            }
        }

        return 0;
    }

    protected function convertWeightToGram(mixed $value): ?float
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return floatval($value);
        }
        if (strpos($value, 'گرم') !== false) {
            return floatval($this->sanitizeNumber($value));
        }
        if (strpos($value, 'سوت') !== false) {
            return floatval($this->sanitizeNumber($value)) * 0.001;
        }

        return null;
    }

    protected function getHeaders(): array
    {
        $v = rand(100, 200);

        return [
            'accept' => '*/*',
            'accept-language' => 'en-US,en;q=0.9,zh-CN;q=0.8,zh;q=0.7,ar;q=0.6,fa;q=0.5',
            'content-type' => 'application/json',
            'origin' => 'https://snappshop.ir',
            'priority' => 'u=1, i',
            'referer' => 'https://snappshop.ir/',
            's-device' => 'DESKTOP',
            's-device-source' => 'shop',
            'sec-ch-ua-platform' => '"Linux"',
            'sec-fetch-dest' => 'empty',
            'sec-fetch-mode' => 'cors',
            'sec-fetch-site' => 'same-site',
            'user-agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/'.$v.'.00 (KHTML, like Gecko) Chrome/'.$v.'.0.0.0 Safari/'.$v.'.00',
            'x-origin' => 'https://snappshop.ir',
        ];
    }
}
