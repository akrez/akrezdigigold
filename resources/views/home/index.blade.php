@extends('layouts.app')

@section('title', 'قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات | اکرز دیجی گلد')
@section('meta_description',
    'مقایسه لحظه‌ای قیمت طلای ۱۸ عیار از دیجی‌کالا، اسنپ‌شاپ، وال‌گلد و دیگر فروشگاه‌های معتبر
    و مشاهده ارزان‌ترین محصولات طلا بر اساس قیمت هر گرم.')
@section('canonical', url('/'))

@php
    $groups = $cheapest_variants ?? [];
    $chartSeries = collect($charts)->where('carat', 'CARAT_18')->values();

    $toPersianDigits = fn($value): string => strtr((string) $value, [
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
        ',' => '٬',
        '.' => '٫',
    ]);
    $formatToman = fn(int $amount): string => $toPersianDigits(number_format($amount));

    // Dark brand colors (TGJU black, TechnoGold navy) vanish on the velvet ground, so lift them toward white.
    $legibleColor = function (string $hex): string {
        $hex = ltrim($hex, '#');
        [$red, $green, $blue] = array_map('hexdec', str_split($hex, 2));
        $luminance = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255;
        if ($luminance >= 0.3) {
            return '#' . $hex;
        }

        $lift = fn(int $channel): int => (int) round($channel + (255 - $channel) * 0.55);

        return sprintf('#%02X%02X%02X', $lift($red), $lift($green), $lift($blue));
    };

    $sourceMeta = collect($sources)
        ->map(fn(array $source): array => [...$source, 'color' => $legibleColor($source['color'])])
        ->keyBy('name');
    $hiddenChartSources = [\App\Enums\SourceEnum::TGJU->name];

    $categoryLabel = function (string $category): string {
        $key = 'categories.' . $category;

        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : $category;
    };

    $groupKey = fn(array $group): string => implode('_', [$group['source'], $group['category'], $group['carat']]);
    $productTypeKey = fn(array $group): string => implode('_', [$group['category'], $group['carat']]);

    // Board: the latest 18k per-gram price of each source, cheapest first.
    $boardRows = $chartSeries
        ->map(function (array $series) use ($sourceMeta): ?array {
            $latest = collect($series['prices'] ?? [])
                ->filter(fn($price) => !empty($price['price']))
                ->last();
            if (!$latest) {
                return null;
            }
            $meta = $sourceMeta[$series['source']] ?? [];

            return [
                'source' => $series['source'],
                'label' => $meta['trans'] ?? $series['source'],
                'favicon' => $meta['favicon'] ?? null,
                'color' => $meta['color'] ?? '#CDBFA9',
                'price' => (int) $latest['price'],
                'time' => $latest['created_at'] ?? null,
            ];
        })
        ->filter()
        ->sortBy('price')
        ->values();
    $cheapestRow = $boardRows->first();
    $lastUpdate = $boardRows->pluck('time')->filter()->max();
    $lastUpdateMinutes = $lastUpdate
        ? max(0, (int) \Illuminate\Support\Carbon::parse($lastUpdate)->diffInMinutes(now()))
        : null;
    $lastUpdateLabel =
        $lastUpdateMinutes !== null
            ? ($lastUpdateMinutes > 0
                ? $toPersianDigits($lastUpdateMinutes) . ' دقیقه پیش'
                : 'کمتر از ۱ دقیقه پیش')
            : null;

    // Product filters: product type (category + carat) first, then the stores selling it, cheapest first.
    $defaultGroupIndex = collect($groups)->search(
        fn(array $group): bool => $group['source'] === 'DIGIKALA' &&
            $group['category'] === 'parsian-gold-coin' &&
            $group['carat'] === 'CARAT_18',
    );
    $defaultGroupIndex = $defaultGroupIndex === false ? 0 : $defaultGroupIndex;
    $defaultGroupKey = isset($groups[$defaultGroupIndex]) ? $groupKey($groups[$defaultGroupIndex]) : null;

    $caratOrder = array_flip(\App\Enums\CaratEnum::names());
    $productTypes = [];
    foreach ($groups as $group) {
        $key = $groupKey($group);
        $typeKey = $productTypeKey($group);
        $meta = $sourceMeta[$group['source']] ?? [];

        $perGramPrices = collect($group['variants'])
            ->map(fn(array $variant): int => (int) ($variant['ppgr'] ?? 0))
            ->filter(fn(int $value): bool => $value > 0);

        $productTypes[$typeKey] ??= [
            'key' => $typeKey,
            'label' => $categoryLabel($group['category']),
            'carat' => \App\Enums\CaratEnum::fromString($group['carat'])?->trans() ?? $group['carat'],
            'caratKey' => $group['carat'],
            'caratOrder' => $caratOrder[$group['carat']] ?? PHP_INT_MAX,
            'stores' => [],
        ];
        $productTypes[$typeKey]['stores'][] = [
            'groupKey' => $key,
            'source' => $group['source'],
            'label' => $meta['trans'] ?? $group['source'],
            'favicon' => $meta['favicon'] ?? null,
            'color' => $meta['color'] ?? '#CDBFA9',
            'minPerGram' => $perGramPrices->min(),
        ];
    }
    foreach ($productTypes as &$productType) {
        usort(
            $productType['stores'],
            fn(array $a, array $b): int => ($a['minPerGram'] ?? PHP_INT_MAX) <=> ($b['minPerGram'] ?? PHP_INT_MAX),
        );
    }
    unset($productType);

    $productTypesByCarat = collect($productTypes)
        ->sortBy('caratOrder')
        ->groupBy('caratKey');

    $itemListElements = [];
    $seenUrls = [];
    foreach ($groups as $group) {
        foreach ($group['variants'] as $variant) {
            $url = $variant['url'] ?? null;
            if (!$url || isset($seenUrls[$url])) {
                continue;
            }
            $seenUrls[$url] = true;

            $item = [
                '@type' => 'ListItem',
                'position' => count($itemListElements) + 1,
                'item' => [
                    '@type' => 'Product',
                    'name' => $variant['ttl'],
                    'url' => $url,
                ],
            ];
            if (!empty($variant['img'])) {
                $item['item']['image'] = $variant['img'];
            }
            if (!empty($variant['prcr'])) {
                $item['item']['offers'] = [
                    '@type' => 'Offer',
                    'price' => $variant['prcr'],
                    'priceCurrency' => 'IRR',
                    'availability' => 'https://schema.org/InStock',
                ];
            }

            $itemListElements[] = $item;

            if (count($itemListElements) >= 20) {
                break 2;
            }
        }
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                'name' => 'اکرز دیجی گلد',
                'url' => url('/'),
                'inLanguage' => 'fa-IR',
            ],
            [
                '@type' => 'ItemList',
                'name' => 'ارزان‌ترین محصولات طلا',
                'itemListElement' => $itemListElements,
            ],
        ],
    ];
@endphp


@push('head')
    <script type="application/ld+json">
        {!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endpush

@section('content')
    <script>
        window.__HOME__ = {
            chartSeries: @json($chartSeries),
            sourceMeta: @json($sourceMeta),
            defaultGroupKey: @json($defaultGroupKey),
            hiddenSources: @json($hiddenChartSources),
        };
    </script>

    <section aria-labelledby="board-title">
        <div class="pb-3 mb-2 border-b border-dashed border-stone-200 dark:border-stone-800" :class="$store.themeClasses.border">
            <h1 id="board-title"
                class="m-0 mb-[0.35rem] text-stone-900 dark:text-stone-100 text-[clamp(1rem,2.6vw,1.3rem)] font-extrabold leading-[1.6]">
                قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات</h1>
            <p class="m-0 text-stone-500 dark:text-stone-400 text-[0.9rem]">قیمت هر گرم طلای ۱۸ عیار در
                فروشگاه‌های آنلاین، کنار هم.</p>
            @if ($cheapestRow && $lastUpdateLabel)
                <p
                    class="inline-flex items-center gap-1.5 mt-2 mb-0 text-stone-500 dark:text-stone-400 text-[0.8rem]">
                    <span
                        class="w-[7px] h-[7px] rounded-full bg-emerald-400 shadow-[0_0_0_3px_rgba(52,211,153,0.18)]"
                        aria-hidden="true"></span>
                    <span>آخرین به‌روزرسانی:</span>
                    <time datetime="{{ str_replace(' ', 'T', $lastUpdate) }}"
                        class="text-stone-700 dark:text-stone-300 font-bold">{{ $lastUpdateLabel }}</time>
                </p>
            @endif
        </div>

        @if ($cheapestRow)
            <ol class="m-0 grid list-none grid-cols-12 gap-2 p-0 sm:gap-3"
                aria-label="قیمت هر گرم در هر فروشگاه">
                @foreach ($boardRows as $row)
                    <li class="col-span-12 min-w-0 sm:col-span-6 md:col-span-4 lg:col-span-3 xl:col-span-2">
                        <button type="button"
                            class="group relative flex h-full min-h-[60px] w-full cursor-pointer flex-row items-center justify-between gap-3 overflow-hidden rounded-lg border border-stone-200 bg-white px-3 py-2 text-start text-inherit shadow-sm transition duration-200 ease-out hover:-translate-y-0.5 hover:border-[var(--source-color)] hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-[3px] focus-visible:outline-stone-900 disabled:cursor-default disabled:opacity-60 motion-reduce:transition-none motion-reduce:hover:transform-none dark:border-stone-800 dark:bg-stone-900 dark:hover:bg-stone-800/80 dark:focus-visible:outline-stone-100 sm:min-h-[142px] sm:flex-col sm:items-stretch sm:justify-start sm:p-3 sm:pt-4"
                            style="--source-color: {{ $row['color'] }};"
                            data-source="{{ $row['source'] }}"
                            aria-pressed="{{ in_array($row['source'], $hiddenChartSources, true) ? 'false' : 'true' }}"
                            :aria-pressed="String(isSourceVisible('{{ $row['source'] }}'))"
                            :disabled="!hasChart('{{ $row['source'] }}')"
                            @click="toggleSource('{{ $row['source'] }}')"
                            @mouseenter="highlightSource('{{ $row['source'] }}')"
                            @focus="highlightSource('{{ $row['source'] }}')"
                            @mouseleave="clearHighlight()" @blur="clearHighlight()"
                            aria-label="{{ $row['label'] }}، {{ $formatToman($row['price']) }} تومان؛ نمایش خط در نمودار">
                            <span
                                class="absolute inset-x-0 top-0 h-0 border-t-[3px] border-[var(--source-color)] transition-opacity duration-200 ease-out group-aria-[pressed=false]:border-dashed group-aria-[pressed=false]:opacity-50 motion-reduce:transition-none"
                                aria-hidden="true"></span>
                            <span class="flex min-w-0 flex-1 items-center gap-2 sm:w-full sm:flex-none">
                                @if ($row['favicon'])
                                    <img class="size-6 shrink-0 rounded-full bg-white object-contain"
                                        src="{{ $row['favicon'] }}" alt="" width="24"
                                        height="24" loading="lazy" onerror="this.remove()">
                                @endif
                                <span
                                    class="min-w-0 text-[0.85rem] font-bold leading-[1.7] text-stone-700 transition-opacity duration-200 ease-out group-aria-[pressed=false]:opacity-55 motion-reduce:transition-none max-sm:truncate dark:text-stone-300">{{ $row['label'] }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-1 sm:contents">
                                <span class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 sm:mt-auto">
                                    <span
                                        class="whitespace-nowrap text-[clamp(1rem,2.3vw,1.2rem)] font-extrabold tabular-nums text-stone-900 transition-opacity duration-200 ease-out group-aria-[pressed=false]:opacity-55 motion-reduce:transition-none dark:text-stone-100"
                                        @if ($loop->first) :class="$store.themeClasses.text" @endif>{{ $formatToman($row['price']) }}</span>
                                    <small class="text-[0.7rem] font-medium text-stone-500 dark:text-stone-400">تومان</small>
                                </span>
                                <span
                                    class="flex items-center dark:border-stone-800 sm:min-h-[1.75rem] sm:w-full sm:border-t sm:border-dashed sm:border-stone-200 sm:pt-2">
                                    @if ($loop->first)
                                        <span
                                            class="whitespace-nowrap rounded-full bg-amber-500 px-[0.55rem] py-[0.1rem] text-[0.72rem] font-extrabold text-stone-950"
                                            :class="$store.themeClasses.badge">ارزان‌ترین</span>
                                    @elseif ($loop->last)
                                        <span
                                            class="whitespace-nowrap rounded-full bg-rose-100 px-[0.55rem] py-[0.1rem] text-[0.72rem] font-extrabold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">گران‌ترین</span>
                                    @else
                                        <span class="whitespace-nowrap text-[0.72rem] text-stone-500 dark:text-stone-400">
                                            <bdi dir="ltr">+{{ $formatToman($row['price'] - $cheapestRow['price']) }}</bdi>
                                            <small>تومان بیشتر</small>
                                        </span>
                                    @endif
                                </span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ol>

            <figure class="mt-[0.8rem] mb-0">
                <figcaption class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 mb-3">
                    <span class="text-stone-900 dark:text-stone-100 font-extrabold">روند قیمت امروز</span>
                    <span class="text-stone-500 dark:text-stone-400 text-[0.8rem]">برای پنهان یا نمایان
                        کردن
                        خط هر فروشگاه، روی کارتش بزنید.</span>
                </figcaption>
                <div class="relative h-[clamp(220px,34vh,300px)]">
                    <canvas id="price-chart" x-ref="priceChart" role="img"
                        aria-label="نمودار قیمت هر گرم طلای ۱۸ عیار در فروشگاه‌های مختلف"></canvas>
                </div>
            </figure>
        @else
            <p
                class="mt-6 mb-0 p-5 text-stone-700 dark:text-stone-300 border border-dashed border-stone-300 dark:border-stone-700 rounded-md">
                قیمت امروز هنوز از فروشگاه‌ها خوانده نشده است. چند دقیقه دیگر دوباره سر بزنید.</p>
        @endif
    </section>

    <section class="mt-12 pt-8 border-t border-dashed border-stone-200 dark:border-stone-800" :class="$store.themeClasses.border"
        aria-labelledby="products-title">
        <h2 id="products-title"
            class="m-0 mb-4 text-stone-900 dark:text-stone-100 text-[1.2rem] font-extrabold">
            ارزان‌ترین محصولات طلا</h2>

        @if (count($groups))
            <div class="mb-6 flex flex-col gap-5">
                @foreach ($productTypesByCarat as $caratKey => $types)
                    @php $caratLabel = $types->first()['carat']; @endphp
                    <section aria-labelledby="carat-{{ strtolower($caratKey) }}">
                        <h3 id="carat-{{ strtolower($caratKey) }}"
                            class="m-0 mb-2 text-[1rem] font-extrabold text-stone-900 dark:text-stone-100">
                            محصولات طلای {{ $caratLabel }}</h3>
                        <div class="flex flex-wrap gap-2" role="group"
                            aria-label="انتخاب دسته‌بندی و فروشگاه برای {{ $caratLabel }}">
                            @foreach ($types as $type)
                                @foreach ($type['stores'] as $store)
                                    <button type="button"
                                        class="group inline-flex min-h-[44px] shrink-0 cursor-pointer items-center gap-[0.4rem] whitespace-nowrap rounded-full border border-stone-200 bg-white py-[0.45rem] pe-[0.95rem] ps-[0.45rem] text-[0.9rem] font-bold text-stone-700 transition-colors duration-200 ease-out hover:border-[var(--source-color)] hover:text-[var(--source-color)] focus-visible:outline-2 focus-visible:outline-offset-[3px] focus-visible:outline-stone-900 aria-[pressed=true]:border-[var(--source-color)] aria-[pressed=true]:bg-[var(--source-color)] aria-[pressed=true]:text-white motion-reduce:transition-none dark:border-stone-800 dark:bg-stone-900 dark:text-stone-300 dark:focus-visible:outline-stone-100"
                                        style="--source-color: {{ $store['color'] }};"
                                        data-group="{{ $store['groupKey'] }}" data-source="{{ $store['source'] }}"
                                        aria-pressed="{{ $store['groupKey'] === $defaultGroupKey ? 'true' : 'false' }}"
                                        :aria-pressed="String(activeGroup === '{{ $store['groupKey'] }}')"
                                        @click="selectGroup('{{ $store['groupKey'] }}')">
                                        @if ($store['favicon'])
                                            <img class="rounded-full bg-white" src="{{ $store['favicon'] }}"
                                                alt="" width="33" height="33" loading="lazy"
                                                onerror="this.remove()">
                                        @endif
                                        <span class="flex flex-col items-start leading-[1.25]">
                                            <span class="font-extrabold">{{ $type['label'] }}</span>
                                            <span
                                                class="text-[0.75rem] font-medium text-stone-500 group-aria-[pressed=true]:text-white/85 dark:text-stone-400">{{ $type['carat'] }}
                                                · {{ $store['label'] }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            @foreach ($groups as $group)
                @php $key = $groupKey($group); @endphp
                <ol class="m-0 p-0 list-none border-t border-stone-200 dark:border-stone-800"
                    data-group="{{ $key }}" @if ($key !== $defaultGroupKey) hidden @endif
                    :hidden="activeGroup !== '{{ $key }}'">
                    @php
                        // Cheapest gram first; variants without a per-gram price sink to the end.
                        $sortedVariants = collect($group['variants'])
                            ->sortBy(
                                fn(array $variant): int => (int) ($variant['ppgr'] ?? 0) ?: PHP_INT_MAX,
                            )
                            ->values();
                    @endphp
                    @foreach ($sortedVariants as $variant)
                        @php $isBest = $loop->first && !empty($variant['ppgr']); @endphp
                        <li>
                            <a class="group flex items-center gap-[0.9rem] px-2 py-[0.85rem] max-sm:flex-wrap max-sm:px-[0.15rem] text-inherit no-underline border-b border-stone-200 dark:border-stone-800 transition-colors duration-200 ease-out motion-reduce:transition-none hover:bg-white dark:hover:bg-stone-900 focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                                href="{{ $variant['url'] }}" target="_blank" rel="noopener">
                                <span
                                    class="shrink-0 w-16 h-16 max-sm:w-14 max-sm:h-14 overflow-hidden rounded-md {{ empty($variant['img']) ? 'bg-stone-100 dark:bg-stone-800' : 'bg-white' }} {{ $isBest ? 'ring-2 ring-amber-500' : 'ring-1 ring-stone-200 dark:ring-stone-800' }}" @if ($isBest) :class="$store.themeClasses.ring" @endif>
                                    @if (!empty($variant['img']))
                                        <img class="w-full h-full object-contain"
                                            src="{{ $variant['img'] }}" alt="" width="64"
                                            height="64" loading="lazy">
                                    @endif
                                </span>
                                <span
                                    class="flex flex-auto flex-col gap-[0.3rem] min-w-0 max-sm:basis-[calc(100%-56px-0.9rem)]">
                                    <span
                                        class="line-clamp-2 text-stone-900 dark:text-stone-100 text-[0.92rem] font-semibold leading-[1.7] group-hover:underline group-hover:decoration-stone-400 dark:group-hover:decoration-stone-600 group-hover:underline-offset-[0.35em]">{{ $variant['ttl'] }}</span>
                                    <span
                                        class="flex flex-wrap gap-x-[0.9rem] gap-y-[0.2rem] text-stone-500 dark:text-stone-400 text-[0.8rem]">
                                        <span>{{ $toPersianDigits($variant['siz']) }} گرم</span>
                                        @if (!empty($variant['sel']))
                                            <span>فروشنده: {{ $variant['sel'] }}</span>
                                        @endif
                                    </span>
                                </span>
                                <span
                                    class="flex shrink-0 flex-col items-end gap-[0.2rem] text-end max-sm:basis-full max-sm:ps-[calc(56px+0.9rem)]">
                                    <span
                                        class="text-stone-900 dark:text-stone-100 text-[1.05rem] font-extrabold whitespace-nowrap tabular-nums" @if ($isBest) :class="$store.themeClasses.text" @endif><small
                                            class="text-stone-500 dark:text-stone-400 text-[0.72rem] font-medium">
                                            هر گرم
                                        </small>{{ $toPersianDigits($variant['ppgf']) }}<small
                                            class="text-stone-500 dark:text-stone-400 text-[0.72rem] font-medium">
                                            تومان</small></span>
                                    <span
                                        class="text-stone-700 dark:text-stone-300 text-[0.78rem] font-extrabold whitespace-nowrap tabular-nums"><small
                                            class="text-stone-500 dark:text-stone-400 font-medium">
                                            قیمت کل
                                        </small>{{ $toPersianDigits($variant['prcf']) }}<small
                                            class="text-stone-500 dark:text-stone-400 font-medium">
                                            تومان</small></span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        @else
            <p
                class="mt-6 mb-0 p-5 text-stone-700 dark:text-stone-300 border border-dashed border-stone-300 dark:border-stone-700 rounded-md">
                الان محصولی برای نمایش نیست. فهرست هر چند دقیقه از فروشگاه‌ها به‌روز می‌شود.
            </p>
        @endif
    </section>

    <footer class="mt-8 pt-4 text-stone-500 dark:text-stone-400 text-[0.8rem] leading-[1.9]">
        قیمت‌ها از سایت فروشگاه‌ها خوانده می‌شوند و ممکن است با قیمت لحظه خرید کمی فرق داشته باشند.
        خرید در سایت خود فروشگاه انجام می‌شود.
    </footer>
@endsection
