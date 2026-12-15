<?php

namespace App\Services\Scrapers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Models\Page;
use App\Models\Product;
use App\Models\Scrap;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

class TapsiShopScraperService extends AbstractScraperService
{
    protected const API_BASE = 'https://qcommercegw.tapsi.shop';

    protected const WEB_BASE = 'https://tapsi.shop';

    protected const ASSETS_BASE = 'https://assets.tapsi.shop';

    protected const PAGE_SIZE = 72;

    public function getSourceEnum(): SourceEnum
    {
        return SourceEnum::TAPSISHOP;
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
            $savedPageNumbers = Page::notPending($scrap->id)->pluck('number')->all();
            $missingPageNumbers = array_values(array_diff($pageNumbers, $savedPageNumbers));

            if ($missingPageNumbers) {
                foreach (array_chunk($missingPageNumbers, 5) as $pageNumbersBatch) {
                    $this->scrapePageBatch($scrap, $pageNumbersBatch);
                }
            }

            $savedPageNumbers = Page::notPending($scrap->id)->pluck('number')->all();
            if (! array_diff($pageNumbers, $savedPageNumbers)) {
                $this->markProductsSaved($scrap);
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    /**
     * @param  array<int, int>  $pageNumbers
     */
    protected function scrapePageBatch(Scrap $scrap, array $pageNumbers): ?int
    {
        try {
            $totalPages = null;
            $responses = $this->fetchPages($scrap->category, $pageNumbers);

            foreach ($responses as $pageNumber => $response) {
                if ($response instanceof ConnectionException) {
                    $this->logError($response);

                    continue;
                }

                if ($response->successful()) {
                    if ($totalPages === null) {
                        $totalPages = $this->getTotalPages($response);
                    }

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

    /**
     * @param  array<int, int>  $pages
     * @return array<int, mixed>
     */
    protected function fetchPages(string $category, array $pages): array
    {
        return Http::pool(fn (Pool $pool) => collect($pages)->map(
            fn (int $page) => $pool->as((string) $page)
                ->withHeaders($this->getHeaders())
                ->timeout(45)
                ->post(self::API_BASE.'/View/v3/SearchView', [
                    'pageSize' => self::PAGE_SIZE,
                    'pageNumber' => $page,
                    'searchOption' => 3,
                    'term' => '',
                    'categoryIds' => [$category],
                    'isAvailable' => true,
                    'finalExpressDeterminations' => [],
                    'acceptableConditionTypes' => [],
                    'collectionId' => null,
                    'storeId' => null,
                    'attributeFilters' => [],
                    'canDeliverInPerson' => false,
                    'isPurchaseCouponOnly' => false,
                ])
        )->toArray());
    }

    protected function getTotalPages(mixed $response): int
    {
        $totalItems = intval($response->json('data.searchResult.totalItems', 0));
        $pageSize = intval($response->json('data.searchResult.pageSize', self::PAGE_SIZE)) ?: self::PAGE_SIZE;

        return $totalItems > 0 ? intval(ceil($totalItems / $pageSize)) : 0;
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
                $productData = $item['product'] ?? null;
                if (! is_array($productData)) {
                    continue;
                }

                $externalId = ! empty($productData['hsin'])
                    ? (string) $productData['hsin']
                    : (string) ($productData['id'] ?? '');
                if ($externalId === '') {
                    continue;
                }

                $imageUrl = $productData['imageUrl'] ?? null;
                if (is_string($imageUrl) && $imageUrl !== '' && ! str_starts_with($imageUrl, 'http')) {
                    $imageUrl = self::ASSETS_BASE.'/'.ltrim($imageUrl, '/');
                }

                $product = $this->updateOrCreateProduct($scrap->id, $page->id, $externalId, [
                    'title' => mb_substr(trim((string) ($productData['name'] ?? '')), 0, 512),
                    'image_url' => $imageUrl ?: null,
                    'product_url' => self::WEB_BASE.'/product/'.$externalId,
                ]);
                if ($product) {
                    $saved = true;
                }
            }

            return $saved ? $response->status() : static::ERROR_JSON;
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return static::ERROR_CATCH;
    }

    /**
     * @return array<int, mixed>
     */
    protected function parseProductsFromResponse(mixed $response): array
    {
        return (array) $response->json('data.searchResult.items', []);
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
            ->chunkById(30, function ($products) use ($scrap) {
                try {
                    $products = $products->keyBy('external_id');
                    $externalIds = $products->keys()->all();
                    $responses = $this->fetchProducts($externalIds);

                    foreach ($products as $productId => $product) {
                        $fixedResponse = $responses["fixed:{$productId}"] ?? null;
                        $variableResponse = $responses["variable:{$productId}"] ?? null;

                        $this->completeProduct(
                            $product,
                            $this->saveVariantsFromResponses($scrap->id, $product, $fixedResponse, $variableResponse)
                        );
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

    /**
     * @param  array<int, string>  $productIds
     * @return array<string, mixed>
     */
    protected function fetchProducts(array $productIds): array
    {
        return Http::pool(function (Pool $pool) use ($productIds) {
            $requests = [];

            foreach ($productIds as $productId) {
                $requests[] = $pool->as("fixed:{$productId}")
                    ->withHeaders($this->getHeaders())
                    ->timeout(30)
                    ->get(self::API_BASE."/Product/Fixed-Product-Content/{$productId}");

                $requests[] = $pool->as("variable:{$productId}")
                    ->withHeaders($this->getHeaders())
                    ->timeout(30)
                    ->get(self::API_BASE."/Product/Variable-Product-Content/{$productId}");
            }

            return $requests;
        });
    }

    protected function saveVariantsFromResponses(int $scrapId, Product $product, mixed $fixedResponse, mixed $variableResponse): int
    {
        try {
            if ($fixedResponse instanceof ConnectionException) {
                $this->logError($fixedResponse);

                return static::ERROR_CONNECTION;
            }
            if ($variableResponse instanceof ConnectionException) {
                $this->logError($variableResponse);

                return static::ERROR_CONNECTION;
            }
            if (! $fixedResponse || ! $variableResponse) {
                return static::ERROR_CONNECTION;
            }
            if (! $fixedResponse->successful() || ! $variableResponse->successful()) {
                if ($fixedResponse->status() === 429 || $variableResponse->status() === 429) {
                    return 429;
                }

                return ! $fixedResponse->successful()
                    ? $fixedResponse->status()
                    : $variableResponse->status();
            }

            $fixedData = (array) $fixedResponse->json('data', []);
            $variableData = (array) $variableResponse->json('data', []);
            $seller = mb_substr(trim((string) ($fixedData['store']['storeName'] ?? '')), 0, 255);

            $variablesById = collect((array) ($variableData['variableUniqueProductContents'] ?? []))
                ->filter(fn (mixed $item): bool => is_array($item) && ! empty($item['id']))
                ->keyBy('id');

            $saved = false;
            foreach ((array) ($fixedData['fixedUniqueProductContents'] ?? []) as $fixedItem) {
                if (! is_array($fixedItem)) {
                    continue;
                }

                $variantId = (string) ($fixedItem['id'] ?? '');
                if ($variantId === '') {
                    continue;
                }

                $variableItem = $variablesById->get($variantId);
                if (! is_array($variableItem) || ! ($variableItem['availability'] ?? false)) {
                    continue;
                }

                $rawPrice = floatval($variableItem['finalPrice'] ?? 0);
                if ($rawPrice <= 0) {
                    continue;
                }

                $currency = trim((string) ($variableItem['currency'] ?? 'تومان'));
                $price = $currency === 'ریال' ? $rawPrice : $rawPrice * 10;

                $attributes = (array) ($fixedItem['attributes'] ?? []);
                $title = ! empty($fixedItem['name']) ? (string) $fixedItem['name'] : $product->title;

                $variant = $this->updateOrCreateVariant(
                    $scrapId,
                    $product->id,
                    $variantId,
                    $this->parseCarat($attributes, $title),
                    $seller,
                    $this->parseSize($attributes, $title),
                    $price
                );
                if ($variant) {
                    $saved = true;
                }
            }

            return $saved ? $fixedResponse->status() : static::ERROR_JSON;
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return static::ERROR_CATCH;
    }

    /**
     * @param  array<int, array<string, mixed>>  $attributes
     */
    protected function parseCarat(array $attributes, ?string $title = null): ?CaratEnum
    {
        foreach ($attributes as $attribute) {
            if (str_contains((string) ($attribute['name'] ?? ''), 'عیار')) {
                foreach ((array) ($attribute['values'] ?? []) as $attributeValue) {
                    $carat = $this->sanitizeNumber($this->normalizeDigits((string) $attributeValue));
                    if ($carat !== null) {
                        $enum = $this->mapCaratValue($carat);
                        if ($enum !== null) {
                            return $enum;
                        }
                    }
                }
            }
        }

        if ($title) {
            $normalizedTitle = $this->normalizeDigits($title);
            if (preg_match('/(?:عیار\s*([\d.]+)|([\d.]+)\s*عیار)/u', $normalizedTitle, $matches)) {
                $value = $matches[1] !== '' ? $matches[1] : ($matches[2] ?? '');
                if (is_numeric($value)) {
                    return $this->mapCaratValue(floatval($value));
                }
            }
        }

        return null;
    }

    protected function mapCaratValue(float $carat): ?CaratEnum
    {
        return match ($carat) {
            18.0, 750.0 => CaratEnum::CARAT_18,
            24.0, 995.0 => CaratEnum::CARAT_24,
            900.0 => CaratEnum::CARAT_900,
            999.0, 999.9 => CaratEnum::CARAT_9999,
            default => null,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $attributes
     */
    protected function parseSize(array $attributes, ?string $title = null): float
    {
        foreach ($attributes as $attribute) {
            if (str_contains((string) ($attribute['name'] ?? ''), 'وزن')) {
                foreach ((array) ($attribute['values'] ?? []) as $attributeValue) {
                    $size = $this->convertWeightToGram($attributeValue);
                    if ($size !== null && $size > 0) {
                        return $size;
                    }
                }
            }
        }

        if ($title) {
            $normalizedTitle = $this->normalizeDigits($title);
            $normalizedTitle = preg_replace('/(?<=\d)\/(?=\d)/', '.', $normalizedTitle) ?? $normalizedTitle;

            if (preg_match('/([\d.]+)\s*(?:گرم|گرمی)/u', $normalizedTitle, $matches)) {
                return floatval($matches[1]);
            }
            if (preg_match('/([\d.]+)\s*(?:سوت|سوتی)/u', $normalizedTitle, $matches)) {
                return floatval($matches[1]) * 0.001;
            }
        }

        return 0;
    }

    protected function convertWeightToGram(mixed $value): ?float
    {
        $value = trim($this->normalizeDigits((string) $value));
        $value = preg_replace('/(?<=\d)\/(?=\d)/', '.', $value) ?? $value;

        if ($value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return floatval($value);
        }
        if (str_contains($value, 'گرم')) {
            return $this->sanitizeNumber($value);
        }
        if (str_contains($value, 'سوت')) {
            $sanitized = $this->sanitizeNumber($value);

            return $sanitized !== null ? $sanitized * 0.001 : null;
        }

        return null;
    }

    protected function normalizeDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
            '٫' => '.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(): array
    {
        $v = rand(100, 200);

        return [
            'accept' => 'application/json, text/plain, */*',
            'accept-language' => 'en-US,en;q=0.9,fa;q=0.8',
            'client-name' => 'qcommerce.tapsi.shop',
            'client-version' => '1.17.2',
            'content-type' => 'application/json-patch+json',
            'origin' => self::WEB_BASE,
            'referer' => self::WEB_BASE.'/',
            'user-agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/'.$v.'.00 (KHTML, like Gecko) Chrome/'.$v.'.0.0.0 Safari/'.$v.'.00',
        ];
    }
}
