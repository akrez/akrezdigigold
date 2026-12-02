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

    protected function callPage(string $category, array $pages): array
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

    public function createPages(Scrap $scrap): void
    {
        if ($scrap->started_at) {
            return;
        }

        $totalPages = $this->processPages($scrap, [1]);
        if (! $totalPages) {
            return;
        }

        for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
            $this->updateOrCreatePage($scrap->id, $pageNumber);
        }
        $this->startScrap($scrap);
    }

    protected function processPages(Scrap $scrap, array $pageNumbers): int
    {
        $totalPages = 0;
        try {
            $responses = $this->callPage($scrap->category, $pageNumbers);
            foreach ($responses as $pageNumber => $response) {
                if ($response instanceof ConnectionException) {
                    $this->logError($response);
                } elseif ($response->successful()) {
                    $totalPages = intval($totalPages ?: $this->extractTotalPages($response));
                    $page = $this->updateOrCreatePage($scrap->id, $pageNumber);
                    if ($page) {
                        $this->completePage(
                            $page,
                            $this->createProductByResponse($scrap, $page, $response)
                        );
                    }
                }
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return $totalPages;
    }

    protected function extractTotalPages(mixed $response): int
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

    public function createProducts(Scrap $scrap): void
    {
        try {
            $allPages = Page::pending($scrap->id)
                ->get()
                ->pluck(null, 'number');

            if ($allPages->isEmpty()) {
                return;
            }

            foreach (array_chunk($allPages->pluck('number')->toArray(), 10) as $pageNumbers) {
                $this->processPages($scrap, $pageNumbers);
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    protected function createProductByResponse(Scrap $scrap, Page $page, mixed $response): int
    {
        try {
            if ($response instanceof ConnectionException) {
                $this->logError($response);

                return static::ERROR_CONNECTION;
            }
            if (! $response->successful()) {
                return $response->status();
            }

            $items = $this->extractProductsFromResponse($response);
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

    protected function extractProductsFromResponse(mixed $response): array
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

    public function createVariants(Scrap $scrap): void
    {
        Product::pending($scrap->id)
            ->chunkById(60, function ($products) use ($scrap) {
                try {
                    $products = $products->keyBy('external_id');
                    $externalIds = $products->map(fn ($p) => $p->external_id)->toArray();
                    $responses = $this->callProduct($externalIds);
                    foreach ($responses as $productId => $response) {
                        $product = $products[$productId] ?? null;
                        if ($product) {
                            $this->completeProduct(
                                $product,
                                $this->createVariantByResponseVariants($scrap->id, $product, $response)
                            );
                        }
                    }
                } catch (\Exception $e) {
                    $this->logError($e);
                }
            });
    }

    protected function callProduct(array $productIds): array
    {
        return Http::pool(fn ($pool) => collect($productIds)->map(
            fn ($productId) => $pool->as($productId)
                ->withHeaders($this->getHeaders())
                ->timeout(30)
                ->get(self::API_BASE."/product/v1/products/{$productId}/")
        )->toArray());
    }

    protected function createVariantByResponseVariants(int $scrapId, Product $product, $response): int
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
                    $this->extractCarat($productData),
                    trim($variant['seller']['title'] ?? null),
                    $this->extractSize($variant),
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

    protected function extractCarat(array $data): ?CaratEnum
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

    protected function extractSize(array $data): float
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
