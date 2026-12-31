<?php

namespace App\Services\Scrapers;

use App\Enums\DivarCategoryEnum;
use App\Models\DivarAd;
use App\Models\DivarAdDetail;
use App\Models\DivarScrap;
use App\Services\Service;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Reads a Divar search in two steps: the listing pages are collected first, then
 * every ad detail is fetched so price, mileage, year and image are known.
 */
class DivarVehicleScraperService extends Service
{
    const ERROR_CONNECTION = 0;

    const ERROR_JSON = 1;

    const ERROR_CATCH = 50;

    protected const API_BASE = 'https://api.divar.ir/v8';

    protected const LISTING_PATH = '/postlist/w/search';

    protected const DETAIL_PATH = '/posts-v2/web/';

    /** @var array<string, string> */
    protected array $headers;

    public function __construct()
    {
        $this->headers = [
            'accept' => 'application/json, text/plain, */*',
            'content-type' => 'application/json',
            'origin' => 'https://divar.ir',
            'referer' => 'https://divar.ir/',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36',
            'x-render-type' => 'CSR',
            'x-web-serving-mode' => 'desktop',
            'cookie' => $this->resolveCookie(),
        ];
    }

    /**
     * Collect the listing pages of a scrap and then enrich every ad with its
     * detail payload.
     */
    public function analyze(DivarScrap $scrap): int
    {
        if ($scrap->ads_saved_at && $scrap->ads_detail_saved_at) {
            return 200;
        }

        $this->scrapePagesAndSaveAds($scrap);
        $this->scrapeAdsAndSaveDetails($scrap);

        $scrap->refresh();

        if ($scrap->ads_detail_saved_at) {
            return 201;
        }

        return 202;
    }

    /**
     * Walk every listing page of the search and store the ads it advertises.
     */
    public function scrapePagesAndSaveAds(DivarScrap $scrap): void
    {
        if ($scrap->ads_saved_at) {
            return;
        }

        try {
            $maxPages = max(1, (int) config('services.divar.max_pages'));
            $pageNumber = 1;
            $pagination = null;

            while ($pageNumber <= $maxPages) {
                $listing = $this->fetchListing($scrap, $pagination);

                $this->saveAds($scrap, $listing, $pageNumber);

                $hasNextPage = ! empty($listing['pagination']['has_next_page']);
                $pagination = $listing['pagination']['data'] ?? null;

                if (is_array($pagination) && $pagination !== []) {
                    $pagination = $this->objectifyEmptyArrays($pagination);
                }

                if (! $hasNextPage || ! $pagination) {
                    break;
                }

                $pageNumber++;
                usleep((int) config('services.divar.listing_delay_us'));
            }

            $this->markAdsSaved($scrap);
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    /**
     * Fetch the detail payload of every ad so price, mileage, year, image and
     * validity date become known.
     */
    public function scrapeAdsAndSaveDetails(DivarScrap $scrap): void
    {
        if (! $scrap->ads_saved_at) {
            return;
        }

        try {
            $pendingTokens = DivarAd::query()
                ->where('divar_scrap_id', $scrap->id)
                ->whereNull('divar_ad_detail_id')
                ->pluck('token')
                ->unique()
                ->values()
                ->all();

            if (! $pendingTokens) {
                $this->markAdsDetailSaved($scrap);

                return;
            }

            $batchSize = max(1, (int) config('services.divar.batch_size'));
            $failed = [];

            foreach (array_chunk($pendingTokens, $batchSize) as $batch) {
                $responses = Http::pool(function (Pool $pool) use ($batch) {
                    $requests = [];

                    foreach ($batch as $token) {
                        $requests[] = $pool
                            ->as($token)
                            ->withHeaders($this->headers)
                            ->timeout(30)
                            ->get(self::API_BASE.self::DETAIL_PATH.$token);
                    }

                    return $requests;
                });

                foreach ($batch as $token) {
                    $response = $responses[$token] ?? null;

                    if ($response instanceof Response && $response->successful()) {
                        $detail = $this->saveAdDetail($token, $response->json());

                        if ($detail) {
                            DivarAd::query()
                                ->where('token', $token)
                                ->update([
                                    'divar_ad_detail_id' => $detail->id,
                                    'mileage_normalized' => $this->normalizeMileage($detail->mileage),
                                ]);
                        }
                    } else {
                        if ($response instanceof ConnectionException) {
                            $this->logError($response);
                        }

                        $failed[] = $token;
                    }
                }

                usleep((int) config('services.divar.detail_delay_us'));
            }

            if (! $failed) {
                $this->markAdsDetailSaved($scrap);
            }
        } catch (\Exception $e) {
            $this->logError($e);
        }
    }

    /**
     * Create the scrap row that holds one search.
     */
    public function firstOrCreateScrap(string $scrapKey, DivarCategoryEnum $category, int $cityId, ?string $brandModel): ?DivarScrap
    {
        try {
            return DivarScrap::firstOrCreate([
                'scrap_key' => $scrapKey,
                'category' => $category,
                'city_id' => $cityId,
                'brand_model' => $brandModel,
            ], []);
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }

    /**
     * Request one listing page of a search.
     *
     * @return array<string, mixed>
     */
    protected function fetchListing(DivarScrap $scrap, ?array $pagination): array
    {
        $payload = $this->buildListingPayload($scrap, $pagination);

        for ($attempt = 0; $attempt < max(1, (int) config('services.divar.max_attempts', 3)); $attempt++) {
            $response = Http::withHeaders($this->headers)
                ->timeout(30)
                ->post(self::API_BASE.self::LISTING_PATH, $payload);

            if ($response->status() === 429 || $response->serverError()) {
                $this->backoff($attempt);

                continue;
            }

            $response->throw();

            $listing = (array) $response->json();

            // Divar returns the applied filters on page one and can omit them on later pages.
            if ($pagination === null || isset($listing['search_data'])) {
                $requestedFilters = $payload['search_data']['form_data']['data'];
                $appliedFilters = $listing['search_data']['form_data']['data'] ?? [];

                foreach ($requestedFilters as $filter => $value) {
                    if (($appliedFilters[$filter] ?? null) !== $value) {
                        throw new RuntimeException("Divar did not apply the requested {$filter} filter.");
                    }
                }
            }

            return $listing;
        }

        throw new RuntimeException('Divar rate limit exceeded while reading the listing.');
    }

    /**
     * Build the search payload for the city and query of a scrap.
     *
     * @return array<string, mixed>
     */
    protected function buildListingPayload(DivarScrap $scrap, ?array $pagination): array
    {
        $formData = [
            'category' => ['str' => ['value' => match ($scrap->category) {
                DivarCategoryEnum::CARS => 'light',
                DivarCategoryEnum::MOTORCYCLES => 'motorcycles',
            }]],
        ];

        if ($scrap->brand_model !== null && $scrap->brand_model !== '') {
            $formData['brand_model'] = ['repeated_string' => ['value' => [$scrap->brand_model]]];
        }

        $payload = [
            'request_trigger' => 'REQUEST_TRIGGER_NORMAL',
            'source_view' => 'POST_VIEW_LIST_DATA_ITEM',
            'disable_recommendation' => true,
            'map_state' => ['camera_info' => ['bbox' => (object) []]],
            'search_data' => [
                'form_data' => [
                    'data' => $formData,
                ],
                'server_payload' => [
                    '@type' => 'type.googleapis.com/widgets.SearchData.ServerPayload',
                    'additional_form_data' => [
                        'data' => [
                            'sort' => ['str' => ['value' => 'sort_date']],
                        ],
                    ],
                ],
            ],
            'city_ids' => [(string) $scrap->city_id],
            'user_selected_location' => ['places' => [['place_id' => (string) $scrap->city_id]]],
            'previous_user_selected_location' => ['places' => []],
        ];

        if ($pagination) {
            $payload['pagination_data'] = $pagination;
        }

        return $payload;
    }

    /**
     * Read the ads of a listing page.
     *
     * @param  array<string, mixed>  $listing
     * @return array<int, array<string, mixed>>
     */
    protected function extractRows(array $listing, int $pageNumber): array
    {
        $rows = [];

        foreach ($listing['list_widgets'] ?? [] as $widget) {
            if (($widget['widget_type'] ?? null) !== 'POST_ROW') {
                continue;
            }

            $data = $widget['data'] ?? [];

            if (empty($data['token'])) {
                continue;
            }

            $rows[] = [
                'token' => $data['token'],
                'title' => $data['title'] ?? '',
                'price' => $this->toNumber($data['middle_description_text'] ?? null),
                'district' => $data['action']['payload']['web_info']['district_persian'] ?? null,
                'published_at' => $widget['action_log']['server_side_info']['info']['sort_date'] ?? null,
                'image_url' => $data['image_url'] ?? null,
                'url' => 'https://divar.ir/v/'.$data['token'],
                'page' => $pageNumber,
            ];
        }

        return $rows;
    }

    /**
     * Store the ads of a listing page.
     *
     * @param  array<string, mixed>  $listing
     */
    protected function saveAds(DivarScrap $scrap, array $listing, int $pageNumber): void
    {
        foreach ($this->extractRows($listing, $pageNumber) as $row) {
            $listingData = [
                'title' => mb_substr((string) $row['title'], 0, 500),
                'price' => $row['price'],
                'district' => $row['district'],
                'published_at' => $row['published_at'],
                'url' => $row['url'],
                'image_url' => $row['image_url'],
            ];

            $detail = DivarAdDetail::firstOrCreate(
                ['token' => $row['token']],
                $listingData
            );

            $detail->update(array_filter($listingData, fn ($value) => $value !== null));

            $isDetailFetched = DivarAd::query()
                ->where('divar_ad_detail_id', $detail->id)
                ->exists();

            DivarAd::updateOrCreate(
                [
                    'divar_scrap_id' => $scrap->id,
                    'token' => $row['token'],
                ],
                [
                    'page' => $row['page'],
                    'divar_ad_detail_id' => $isDetailFetched ? $detail->id : null,
                    'mileage_normalized' => $isDetailFetched ? $this->normalizeMileage($detail->mileage) : null,
                ]
            );
        }
    }

    /**
     * Store the detail payload of a single ad.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function saveAdDetail(string $token, array $detail): ?DivarAdDetail
    {
        $adDetail = DivarAdDetail::firstOrCreate(['token' => $token]);

        $adDetail->update(array_filter([
            'price' => $this->toNumber($this->detailPrice($detail)),
            'mileage' => $this->toNumber($this->detailMileage($detail)),
            'year' => $this->toNumber($this->detailYear($detail)),
            'description' => $this->detailDescription($detail),
            'image_url' => $this->detailImage($detail) ?: $adDetail->image_url,
            'validity_date' => $this->detailValidityDate($detail),
        ], fn ($value) => $value !== null));

        return $adDetail;
    }

    /**
     * The price of the detail payload.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailPrice(array $detail): ?string
    {
        foreach ($this->detailWidgets($detail) as $widget) {
            if (($widget['widget_type'] ?? null) === 'UNEXPANDABLE_ROW' && ($widget['data']['title'] ?? null) === 'قیمت') {
                return $widget['data']['value'] ?? null;
            }
        }

        return null;
    }

    /**
     * The mileage of the detail payload.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailMileage(array $detail): ?string
    {
        foreach ($this->detailWidgets($detail) as $widget) {
            if (($widget['widget_type'] ?? null) !== 'GROUP_INFO_ROW') {
                continue;
            }

            foreach ($widget['data']['items'] ?? [] as $item) {
                if (($item['title'] ?? null) === 'کارکرد') {
                    return $item['value'] ?? null;
                }
            }
        }

        return null;
    }

    /**
     * The production year of the detail payload.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailYear(array $detail): ?string
    {
        foreach ($this->detailWidgets($detail) as $widget) {
            if (($widget['widget_type'] ?? null) !== 'GROUP_INFO_ROW') {
                continue;
            }

            foreach ($widget['data']['items'] ?? [] as $item) {
                if (($item['title'] ?? null) === 'مدل (سال تولید)') {
                    return $item['value'] ?? null;
                }
            }
        }

        return null;
    }

    /**
     * The description of the detail payload.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailDescription(array $detail): ?string
    {
        foreach ($detail['sections'] ?? [] as $section) {
            if (($section['section_name'] ?? null) !== 'DESCRIPTION') {
                continue;
            }

            foreach ($section['widgets'] ?? [] as $widget) {
                if (($widget['widget_type'] ?? null) === 'DESCRIPTION_ROW') {
                    return mb_substr((string) ($widget['data']['text'] ?? ''), 0, 2000);
                }
            }
        }

        return null;
    }

    /**
     * The first image of the detail payload.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailImage(array $detail): ?string
    {
        foreach ($detail['sections'] ?? [] as $section) {
            if (($section['section_name'] ?? null) !== 'IMAGE') {
                continue;
            }

            foreach ($section['widgets'] ?? [] as $widget) {
                if (($widget['widget_type'] ?? null) !== 'IMAGE_CAROUSEL') {
                    continue;
                }

                $items = $widget['data']['items'] ?? [];

                if (! empty($items[0]['image']['url'])) {
                    return $items[0]['image']['url'];
                }
            }
        }

        return null;
    }

    /**
     * The moment the ad expires, as Divar reports it.
     *
     * @param  array<string, mixed>  $detail
     */
    protected function detailValidityDate(array $detail): ?string
    {
        $unavailableAfter = $detail['seo']['unavailable_after'] ?? null;

        if (! $unavailableAfter) {
            return null;
        }

        try {
            return Carbon::parse($unavailableAfter)->toDateTimeString();
        } catch (\Exception $e) {
            $this->logError($e);
        }

        return null;
    }

    /**
     * Every widget of a detail payload, flattened over all sections.
     *
     * @param  array<string, mixed>  $detail
     * @return array<int, array<string, mixed>>
     */
    protected function detailWidgets(array $detail): array
    {
        $widgets = [];

        foreach ($detail['sections'] ?? [] as $section) {
            foreach ($section['widgets'] ?? [] as $widget) {
                $widgets[] = $widget;
            }
        }

        return $widgets;
    }

    /**
     * Convert empty arrays into objects so json_encode keeps them as {} where
     * Divar's protobuf payload expects a message instead of a list.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function objectifyEmptyArrays(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $value === [] ? (object) [] : $this->objectifyEmptyArrays($value);
            }
        }

        return $data;
    }

    protected function markAdsSaved(DivarScrap $scrap): bool
    {
        return $scrap->update(['ads_saved_at' => now()]);
    }

    protected function markAdsDetailSaved(DivarScrap $scrap): bool
    {
        return $scrap->update(['ads_detail_saved_at' => now()]);
    }

    /**
     * Sleep before the next attempt after a rate limit.
     */
    protected function backoff(int $attempt): void
    {
        sleep((int) config('services.divar.backoff_base_seconds') ** $attempt);
    }

    /**
     * Convert a Persian number string into an integer.
     */
    protected function toNumber(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $value = strtr((string) $value, [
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
        ]);

        $value = str_replace([',', '،', ' ', '٬'], '', $value);

        if (! preg_match('/\d+/', $value, $matches)) {
            return null;
        }

        return (int) $matches[0];
    }

    /**
     * Normalize a raw mileage value into kilometres.
     *
     * Sellers enter thousands ("۶۰" means 60,000 km) while others type the
     * full number ("۵۶۰۰۰"). Small values are scaled up.
     */
    protected function normalizeMileage(?int $number): ?int
    {
        if ($number === null) {
            return null;
        }

        $threshold = (int) config('services.divar.mileage_unit_threshold');
        $multiplier = (int) config('services.divar.mileage_unit_multiplier');

        if ($number > 0 && $number < $threshold) {
            return $number * $multiplier;
        }

        return $number;
    }

    /**
     * The cookie of a signed-in Divar session.
     */
    protected function resolveCookie(): string
    {
        $cookie = config('services.divar.cookie');

        if (is_string($cookie) && $cookie !== '') {
            return $cookie;
        }

        throw new RuntimeException('Divar cookie not found. Set DIVAR_COOKIE in .env.');
    }
}
