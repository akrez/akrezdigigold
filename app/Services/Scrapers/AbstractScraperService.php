<?php

namespace App\Services\Scrapers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Models\Page;
use App\Models\Product;
use App\Models\Scrap;
use App\Models\Variant;
use App\Services\Service;

abstract class AbstractScraperService extends Service
{
    const ERROR_CONNECTION = 0;

    const ERROR_JSON = 1;

    const ERROR_CARAT = 4;

    const ERROR_CATCH = 50;

    public function analyze(Scrap $scrap): int
    {
        if ($scrap->variants_saved_at) {
            return 200;
        }

        $this->scrapeTotalPages($scrap);
        $this->scrapePagesAndSaveProducts($scrap);
        $this->scrapeProductsAndSaveVariants($scrap);

        if ($scrap->variants_saved_at) {
            return 201;
        }

        return 202;
    }

    abstract public function getSourceEnum(): SourceEnum;

    abstract public function scrapeTotalPages(Scrap $scrap): void;

    abstract public function scrapePagesAndSaveProducts(Scrap $scrap): void;

    abstract public function scrapeProductsAndSaveVariants(Scrap $scrap): void;

    protected function completePage(Page $page, int $httpStatus): bool
    {
        return $page->update(['http_status' => $httpStatus]);
    }

    protected function completeProduct(Product $product, int $httpStatus): bool
    {
        return $product->update(['http_status' => $httpStatus]);
    }

    protected function markTotalPages(Scrap $scrap, int $totalPages): bool
    {
        return $scrap->update(['total_pages' => $totalPages]);
    }

    protected function markProductsSaved(Scrap $scrap): bool
    {
        return $scrap->update(['products_saved_at' => now()]);
    }

    protected function markVariantsSaved(Scrap $scrap): bool
    {
        return $scrap->update(['variants_saved_at' => now()]);
    }

    public function firstOrCreateScrap(string $scrapKey, string $category): ?Scrap
    {
        try {
            return Scrap::firstOrCreate([
                'source' => $this->getSourceEnum()->name,
                'scrap_key' => $scrapKey,
                'category' => $category,
            ]);
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }

    protected function updateOrCreatePage(int $scrapId, int $number): ?Page
    {
        try {
            return Page::updateOrCreate([
                'scrap_id' => $scrapId,
                'number' => $number,
            ]);
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }

    protected function updateOrCreateProduct(int $scrapId, int $pageId, string $externalId, array $productData): ?Product
    {
        try {
            return Product::updateOrCreate([
                'scrap_id' => $scrapId,
                'page_id' => $pageId,
                'external_id' => $externalId,
            ], [
                'title' => $productData['title'],
                'image_url' => $productData['image_url'] ?? null,
                'product_url' => $productData['product_url'] ?? null,
            ]);
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }

    protected function updateOrCreateVariant(int $scrapId, int $productId, string $externalId, ?CaratEnum $caratEnum, string $seller, float $size, float $price): ?Variant
    {
        try {
            return Variant::updateOrCreate([
                'scrap_id' => $scrapId,
                'product_id' => $productId,
                'external_id' => $externalId ?: null,
            ], [
                'carat' => ($caratEnum ? $caratEnum->name : null),
                'seller' => $seller ?: null,
                'size' => $size ?: null,
                'price' => $price ?: null,
                'price_per_gram' => (($caratEnum && $seller && $price && $size) ? ($price / $size) : null),
            ]);
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }
}
