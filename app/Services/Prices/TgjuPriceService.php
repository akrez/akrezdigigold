<?php

namespace App\Services\Prices;

use App\Enums\SourceEnum;

class TgjuPriceService extends AbstractPriceService
{
    public function getEndpoint(): string
    {
        return 'https://call1.tgju.org/ajax.json';
    }

    public function getSourceEnum(): SourceEnum
    {
        return SourceEnum::TGJU;
    }

    public function extractPrice(mixed $payload): ?int
    {
        $price = $payload['current']['geram18']['p'] ?? null;
        if ($price === null) {
            return null;
        }
        $intPrice = $this->sanitizeNumber($price);
        if ($intPrice === null) {
            return null;
        }

        return (int) round($intPrice / 10);
    }
}
