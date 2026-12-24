<?php

namespace App\Http\Controllers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Services\PriceFetchService;
use App\Services\ScrapAnalyzeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    const INDEX_CACHE_TTL = 60;

    public function index(Request $request): Response
    {
        $cacheKey = implode('::', [
            __CLASS__,
            __FUNCTION__,
            app()->getLocale(),
            $request->getSchemeAndHttpHost(),
        ]);

        $html = Cache::remember($cacheKey, self::INDEX_CACHE_TTL, function (): string {
            $scrapService = app(ScrapAnalyzeService::class);
            $priceService = app(PriceFetchService::class);

            return view('home.index', [
                'cheapest_variants' => $scrapService->getCheapestVariantsCache(),
                'charts' => $priceService->getChartsCache(),
                'sources' => SourceEnum::collection(),
                'carats' => CaratEnum::collection(),
            ])->render();
        });

        return response($html);
    }
}
