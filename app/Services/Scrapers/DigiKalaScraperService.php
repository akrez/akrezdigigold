<?php

namespace App\Services\Scrapers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Models\Page;
use App\Models\Product;
use App\Models\Scrap;
use Arr;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class DigiKalaScraperService extends AbstractScraperService
{
    protected const API_BASE = 'https://api.digikala.com';

    public function getSourceEnum(): SourceEnum
    {
        return SourceEnum::DIGIKALA;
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
                ->get(self::API_BASE."/discovery/api/v2/categories/{$category}/products", [
                    'has_selling_stock' => 1,
                    'page' => $page,
                    'sort' => 7,
                    'columns_per_page' => 5,
                ])
        )->toArray());
    }

    protected function getTotalPages(mixed $response): int
    {
        $widgets = (array) $response->json('data.widgets', []);
        foreach ($widgets as $widget) {
            $totalPages = Arr::get($widget, 'data.pager.total_pages');
            if ($totalPages !== null) {
                return $totalPages;
            }
        }

        return 0;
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
            foreach ($items as $product) {
                $product = $this->updateOrCreateProduct($scrap->id, $page->id, $product['id'], [
                    'title' => ($product['title_fa'] ?? $product['title'] ?? ''),
                    'image_url' => ($product['images']['main']['url'][0] ?? null),
                    'product_url' => 'https://www.digikala.com/product/'.$product['id'],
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

    protected function parseProductsFromResponse(mixed $response): array
    {
        $widgets = (array) $response->json('data.widgets', []);
        $items = [];

        foreach ($widgets as $widget) {
            $subWidgets = Arr::get($widget, 'data.widgets', []);
            foreach ($subWidgets as $subWidget) {
                if (Arr::get($subWidget, 'type') === 'product' && Arr::has($subWidget, 'data.id')) {
                    $items[] = Arr::get($subWidget, 'data');
                }
            }

            $widgetProducts = Arr::get($widget, 'data.products', []);
            foreach ($widgetProducts as $product) {
                if (Arr::has($product, 'id')) {
                    $items[] = $product;
                }
            }
        }

        return $items;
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
                ->get(self::API_BASE."/product/v1/products/{$productId}/")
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
            $data = (array) $response->json('data.product.variants');
            $productData = (array) $response->json('data.product', []);
            $saved = false;
            foreach ($data as $variant) {
                $variant = $this->updateOrCreateVariant(
                    $scrapId,
                    $product->id,
                    $variant['id'] ?? '',
                    $this->parseCarat($productData),
                    trim($variant['seller']['title'] ?? null),
                    $this->parseSize($variant),
                    floatval($variant['price']['selling_price'] ?? 0)
                );
                if ($variant) {
                    $saved = true;
                }
            }

            return $saved ? $response->status() : static::ERROR_JSON;
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return static::ERROR_CATCH;
    }

    protected function parseCarat(array $data): ?CaratEnum
    {
        foreach ($data['specifications'] as $specification) {
            foreach ($specification['attributes'] as $attribute) {
                if (strpos($attribute['title'], 'عیار') !== false) {
                    foreach ($attribute['values'] as $attributeValue) {
                        $carat = $this->sanitizeNumber($attributeValue);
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
            }
        }

        return null;
    }

    protected function parseSize(array $data): float
    {
        return isset($data['size']['title'])
            ? floatval($this->sanitizeNumber($data['size']['title']))
            : 0;
    }

    protected function getHeaders()
    {
        return [
            'accept' => 'application/json, text/plain, */*',
            'accept-language' => 'en-US,en;q=0.9,fa;q=0.8',
            'x-web-client' => 'desktop',
            'x-web-client-id' => 'web',
            'x-web-optimize-response' => '1',
        ];
    }
}
