<?php

namespace App\Http\Controllers;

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
            'summary' => $scrapService->buildShortSummaryCache(),
            'chart' => $priceService->buildChartCache(),
        ]);
    }
}
