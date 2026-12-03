<?php

namespace App\Http\Controllers;

use App\Enums\CaratEnum;
use App\Enums\SourceEnum;
use App\Services\PriceFetchService;
use App\Services\ScrapAnalyzeService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $scrapService = app(ScrapAnalyzeService::class);
        $priceService = app(PriceFetchService::class);

        return view('home.index', [
            'cheapest_variants' => $scrapService->getCheapestVariantsCache(),
            'charts' => $priceService->getChartsCache(),
            'sources' => SourceEnum::collection(),
            'carats' => CaratEnum::collection(),
        ]);
    }
}
