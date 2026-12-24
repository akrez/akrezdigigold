<?php

namespace App\Http\Controllers;

use App\Models\DivarScrap;
use Illuminate\View\View;

class DivarController extends Controller
{
    public function index(): View
    {
        $latestIds = DivarScrap::query()
            ->whereNotNull('ads_detail_saved_at')
            ->selectRaw('MAX(id) as id')
            ->groupBy('category', 'city_id', 'brand_model')
            ->pluck('id');

        $scraps = DivarScrap::query()
            ->whereIn('id', $latestIds)
            ->orderByDesc('ads_detail_saved_at')
            ->orderByDesc('id')
            ->get();

        return view('divar.index', compact('scraps'));
    }

    public function show(int $id): View
    {
        $scrap = DivarScrap::query()
            ->whereNotNull('ads_detail_saved_at')
            ->with(['divarAds' => function ($query) {
                $query->whereNotNull('divar_ad_detail_id')
                    ->with('divarAdDetail');
            }])
            ->findOrFail($id);

        $maxMileage = (int) config('services.divar.max_mileage');

        $posts = [];

        foreach ($scrap->divarAds as $ad) {
            $detail = $ad->divarAdDetail;

            if (! $detail) {
                continue;
            }

            $price = $detail->price;
            $mileage = $ad->mileage_normalized;
            $year = $detail->year;

            if (! $price) {
                continue;
            }

            if ($mileage === null || $mileage > $maxMileage || ! $year) {
                continue;
            }

            $posts[] = [
                'token' => $detail->token,
                'title' => $detail->title,
                'price' => round($price / 1_000_000, 1),
                'mileage' => $mileage,
                'year' => (int) $year,
                'district' => $detail->district,
                'published_at' => $detail->published_at,
                'url' => $detail->url ?: 'https://divar.ir/v/'.$detail->token,
                'image_url' => $detail->image_url,
            ];
        }

        usort($posts, fn (array $a, array $b) => [$a['year'], $a['price']] <=> [$b['year'], $b['price']]);

        abort_if($posts === [], 404, 'No cleaned ads for this search yet.');

        $searchTitle = $scrap->brand_model ?: $scrap->category->trans();

        return view('divar.show', compact('scrap', 'posts', 'searchTitle'));
    }
}
