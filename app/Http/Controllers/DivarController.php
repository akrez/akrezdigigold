<?php

namespace App\Http\Controllers;

use App\Enums\DivarCategoryEnum;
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
            ->withCount('divarAds')
            ->orderByDesc('ads_detail_saved_at')
            ->orderByDesc('id')
            ->get();

        $toPersianDigits = fn ($value): string => strtr((string) $value, [
            '0' => '۰',
            '1' => '۱',
            '2' => '۲',
            '3' => '۳',
            '4' => '۴',
            '5' => '۵',
            '6' => '۶',
            '7' => '۷',
            '8' => '۸',
            '9' => '۹',
        ]);

        $items = $scraps
            ->map(function (DivarScrap $scrap) use ($toPersianDigits): array {
                $color = match ($scrap->category) {
                    DivarCategoryEnum::CARS => '#0ea5e9',
                    DivarCategoryEnum::MOTORCYCLES => '#f59e0b',
                };

                return [
                    'id' => $scrap->id,
                    'url' => route('divar.show', $scrap->id),
                    'category' => $scrap->category->trans(),
                    'brand_model' => $scrap->brand_model ?: 'همه مدل‌ها',
                    'city' => $scrap->cityName(),
                    'ads_count' => $toPersianDigits($scrap->divar_ads_count),
                    'updated_at' => $toPersianDigits(verta($scrap->ads_detail_saved_at)->format('d %B Y')),
                    'color' => $color,
                ];
            })
            ->values();

        $latestUpdate = $scraps->first()?->ads_detail_saved_at;

        return view('divar.index', [
            'items' => $items,
            'latestUpdate' => $latestUpdate
                ? $toPersianDigits(verta($latestUpdate)->format('d %B Y، H:i'))
                : null,
            'latestUpdateIso' => $latestUpdate?->toIso8601String(),
        ]);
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

            if ($mileage === null || ! $year) {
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
