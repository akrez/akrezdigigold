@extends('layouts.app')

@section('title', 'قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات | اکرز دیجی گلد')
@section('meta_description', 'مقایسه لحظه‌ای قیمت طلای ۱۸ عیار از دیجی‌کالا، اسنپ‌شاپ، وال‌گلد و دیگر فروشگاه‌های معتبر و مشاهده ارزان‌ترین محصولات طلا بر اساس قیمت هر گرم.')
@section('canonical', url('/'))

@php
    $groups = $cheapest_variants ?? [];
    $chartSeries = collect($charts)->where('carat', 'CARAT_18')->values();

    $toPersianDigits = fn ($value): string => strtr((string) $value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ',' => '٬', '.' => '٫',
    ]);
    $formatToman = fn (int $amount): string => $toPersianDigits(number_format($amount));

    // Dark brand colors (TGJU black, TechnoGold navy) vanish on the velvet ground, so lift them toward white.
    $legibleColor = function (string $hex): string {
        $hex = ltrim($hex, '#');
        [$red, $green, $blue] = array_map('hexdec', str_split($hex, 2));
        $luminance = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255;
        if ($luminance >= 0.3) {
            return '#'.$hex;
        }

        $lift = fn (int $channel): int => (int) round($channel + (255 - $channel) * 0.55);

        return sprintf('#%02X%02X%02X', $lift($red), $lift($green), $lift($blue));
    };

    $sourceMeta = collect($sources)
        ->map(fn (array $source): array => [...$source, 'color' => $legibleColor($source['color'])])
        ->keyBy('name');

    $categoryLabel = function (string $category): string {
        $key = 'categories.'.$category;

        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : $category;
    };

    $groupKey = fn (array $group): string => implode('_', [$group['source'], $group['category'], $group['carat']]);
    $productTypeKey = fn (array $group): string => implode('_', [$group['category'], $group['carat']]);

    // Board: the latest 18k per-gram price of each source, cheapest first.
    $boardRows = $chartSeries
        ->map(function (array $series) use ($sourceMeta): ?array {
            $latest = collect($series['prices'] ?? [])->filter(fn ($price) => ! empty($price['price']))->last();
            if (! $latest) {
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
    $lastUpdateLabel = $lastUpdate ? $toPersianDigits(substr($lastUpdate, 11, 5)) : null;

    // Product filters: product type (category + carat) first, then the stores selling it, cheapest first.
    $defaultGroupIndex = collect($groups)->search(
        fn (array $group): bool => $group['source'] === 'DIGIKALA'
            && $group['category'] === 'parsian-gold-coin'
            && $group['carat'] === 'CARAT_18',
    );
    $defaultGroupIndex = $defaultGroupIndex === false ? 0 : $defaultGroupIndex;
    $defaultGroupKey = isset($groups[$defaultGroupIndex]) ? $groupKey($groups[$defaultGroupIndex]) : null;
    $defaultTypeKey = isset($groups[$defaultGroupIndex]) ? $productTypeKey($groups[$defaultGroupIndex]) : null;

    $productTypes = [];
    foreach ($groups as $group) {
        $key = $groupKey($group);
        $typeKey = $productTypeKey($group);
        $meta = $sourceMeta[$group['source']] ?? [];

        $perGramPrices = collect($group['variants'])
            ->map(fn (array $variant): int => (int) ($variant['ppgr'] ?? 0))
            ->filter(fn (int $value): bool => $value > 0);

        $productTypes[$typeKey] ??= [
            'key' => $typeKey,
            'label' => $categoryLabel($group['category']),
            'carat' => \App\Enums\CaratEnum::fromString($group['carat'])?->trans() ?? $group['carat'],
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
        usort($productType['stores'], fn (array $a, array $b): int => ($a['minPerGram'] ?? PHP_INT_MAX) <=> ($b['minPerGram'] ?? PHP_INT_MAX));
    }
    unset($productType);

    $itemListElements = [];
    $seenUrls = [];
    foreach ($groups as $group) {
        foreach ($group['variants'] as $variant) {
            $url = $variant['url'] ?? null;
            if (! $url || isset($seenUrls[$url])) {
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
            if (! empty($variant['img'])) {
                $item['item']['image'] = $variant['img'];
            }
            if (! empty($variant['prcr'])) {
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

    <div class="container-fluid">
        <div class="row">

            <aside class="col-12 col-xl-2 order-1 order-xl-1" aria-label="تبلیغات">
                <div class="ad-slot" data-ad-slot="side-1"></div>
            </aside>

            <main class="col-12 col-xl-8 order-3 order-xl-2 storefront">
                <div class="top-bar">
                    <div class="yn-bnr" id="ynpos-21948"></div>

                    <header class="masthead">
                        <a class="masthead-brand" href="{{ url('/') }}">
                            <img src="/favicon/favicon-32x32.png" alt="" width="28" height="28">
                            <span>اکرز دیجی گلد</span>
                        </a>
                        <div class="masthead-tools">
                            @if ($lastUpdateLabel)
                                <p class="masthead-fresh">
                                    <span class="fresh-dot" aria-hidden="true"></span>
                                    به‌روزرسانی ساعت <time datetime="{{ $lastUpdate }}">{{ $lastUpdateLabel }}</time>
                                </p>
                            @endif
                            <div class="appearance">
                                <button type="button" class="appearance-button" id="appearance-button"
                                    aria-label="ظاهر صفحه" title="ظاهر صفحه" aria-expanded="false"
                                    aria-controls="appearance-panel">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.8-.9 1.8-1.9 0-.5-.2-.9-.5-1.3-.3-.3-.5-.8-.5-1.3 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4C21 6.5 17 3 12 3Z" />
                                        <circle cx="7.5" cy="11" r="1.2" fill="currentColor" stroke="none" />
                                        <circle cx="10.5" cy="7" r="1.2" fill="currentColor" stroke="none" />
                                        <circle cx="15.5" cy="7.5" r="1.2" fill="currentColor" stroke="none" />
                                    </svg>
                                </button>
                                <div class="appearance-panel" id="appearance-panel" hidden>
                                    <fieldset class="appearance-group">
                                        <legend>حالت</legend>
                                        <div class="mode-options">
                                            @foreach (['light' => 'روشن', 'dark' => 'تیره', 'auto' => 'خودکار'] as $mode => $modeLabel)
                                                <label class="mode-option">
                                                    <input class="visually-hidden" type="radio" name="theme-mode"
                                                        value="{{ $mode }}">
                                                    {{ $modeLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <fieldset class="appearance-group">
                                        <legend>رنگ اصلی</legend>
                                        <div class="accent-options">
                                            @foreach (['gold' => ['طلایی', '#c9a227'], 'turquoise' => ['فیروزه‌ای', '#16a09e'], 'ruby' => ['یاقوتی', '#c42847'], 'emerald' => ['زمردی', '#1f915a'], 'lapis' => ['لاجوردی', '#2f54c4']] as $accent => [$accentLabel, $swatch])
                                                <label class="accent-option" style="--swatch: {{ $swatch }};">
                                                    <input class="visually-hidden" type="radio" name="theme-accent"
                                                        value="{{ $accent }}">
                                                    <span class="accent-swatch" aria-hidden="true"></span>
                                                    {{ $accentLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </div>
                    </header>
                </div>

                <section class="board" aria-labelledby="board-title">
                    <div class="board-head">
                        <h1 id="board-title" class="board-title">قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات</h1>
                        <p class="board-sub">قیمت هر گرم طلای ۱۸ عیار در فروشگاه‌های آنلاین، کنار هم.</p>
                    </div>

                    @if ($cheapestRow)
                        <div class="board-lead">
                            <p class="lead-figure">
                                <span class="lead-number">{{ $formatToman($cheapestRow['price']) }}</span>
                                <span class="lead-unit">تومان</span>
                            </p>
                            <p class="lead-caption">
                                ارزان‌ترین هر گرم ۱۸ عیار در
                                <span class="lead-source">
                                    @if ($cheapestRow['favicon'])
                                        <img src="{{ $cheapestRow['favicon'] }}" alt="" width="20" height="20"
                                            loading="lazy" onerror="this.remove()">
                                    @endif
                                    {{ $cheapestRow['label'] }}
                                </span>
                            </p>
                        </div>

                        <ol class="board-rows" aria-label="قیمت هر گرم در هر فروشگاه">
                            @foreach ($boardRows as $row)
                                <li>
                                    <button type="button" class="board-row {{ $loop->first ? 'is-cheapest' : '' }}"
                                        style="--source-color: {{ $row['color'] }}; --row-index: {{ $loop->index }};"
                                        data-source="{{ $row['source'] }}" aria-pressed="true"
                                        aria-label="{{ $row['label'] }}، {{ $formatToman($row['price']) }} تومان؛ نمایش خط در نمودار">
                                        <span class="row-swatch" aria-hidden="true"></span>
                                        <span class="row-store">
                                            @if ($row['favicon'])
                                                <img class="row-favicon" src="{{ $row['favicon'] }}" alt="" width="22"
                                                    height="22" loading="lazy" onerror="this.remove()">
                                            @endif
                                            <span class="row-name">{{ $row['label'] }}</span>
                                        </span>
                                        <span class="row-leader" aria-hidden="true"></span>
                                        @if ($loop->first)
                                            <span class="row-delta row-delta-best">ارزان‌ترین</span>
                                        @else
                                            <span class="row-delta"><bdi dir="ltr">+{{ $formatToman($row['price'] - $cheapestRow['price']) }}</bdi></span>
                                        @endif
                                        <span class="row-price">{{ $formatToman($row['price']) }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ol>

                        <figure class="board-chart">
                            <figcaption class="chart-caption">
                                <span class="chart-title">روند قیمت امروز</span>
                                <span class="chart-hint">برای پنهان یا نمایان کردن خط هر فروشگاه، روی ردیفش در تابلو بزنید.</span>
                            </figcaption>
                            <div class="chart-frame">
                                <canvas id="price-chart" role="img"
                                    aria-label="نمودار قیمت هر گرم طلای ۱۸ عیار در فروشگاه‌های مختلف"></canvas>
                            </div>
                        </figure>
                    @else
                        <p class="board-empty">قیمت امروز هنوز از فروشگاه‌ها خوانده نشده است. چند دقیقه دیگر دوباره سر بزنید.</p>
                    @endif
                </section>

                <section class="shelf" aria-labelledby="products-title">
                    <h2 id="products-title" class="shelf-title">ارزان‌ترین محصولات طلا</h2>

                    @if (count($groups))
                        <div class="filter" role="group" aria-label="نوع محصول">
                            @foreach ($productTypes as $type)
                                <button type="button" class="filter-chip type-chip" data-type="{{ $type['key'] }}"
                                    aria-pressed="{{ $type['key'] === $defaultTypeKey ? 'true' : 'false' }}">
                                    {{ $type['label'] }}
                                    <span class="chip-meta">{{ $type['carat'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="filter filter-stores" role="group" aria-label="فروشگاه">
                            @foreach ($productTypes as $type)
                                @foreach ($type['stores'] as $store)
                                    <button type="button"
                                        class="filter-chip store-chip {{ $loop->first && count($type['stores']) > 1 ? 'is-cheapest' : '' }}"
                                        style="--source-color: {{ $store['color'] }};"
                                        data-type="{{ $type['key'] }}" data-group="{{ $store['groupKey'] }}"
                                        data-source="{{ $store['source'] }}"
                                        aria-pressed="{{ $store['groupKey'] === $defaultGroupKey ? 'true' : 'false' }}"
                                        @if ($type['key'] !== $defaultTypeKey) hidden @endif>
                                        @if ($store['favicon'])
                                            <img src="{{ $store['favicon'] }}" alt="" width="18" height="18"
                                                loading="lazy" onerror="this.remove()">
                                        @endif
                                        <span>{{ $store['label'] }}</span>
                                        @if ($store['minPerGram'])
                                            <span class="chip-meta">از {{ $formatToman(intdiv($store['minPerGram'], 10)) }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            @endforeach
                        </div>

                        <p class="shelf-note">قیمت‌ها به تومان‌اند؛ عدد درشت قیمت هر گرم است.</p>

                        @foreach ($groups as $group)
                            @php $key = $groupKey($group); @endphp
                            <ol class="products" data-group="{{ $key }}" @if ($key !== $defaultGroupKey) hidden @endif>
                                @php
                                    // Cheapest gram first; variants without a per-gram price sink to the end.
                                    $sortedVariants = collect($group['variants'])
                                        ->sortBy(fn (array $variant): int => (int) ($variant['ppgr'] ?? 0) ?: PHP_INT_MAX)
                                        ->values();
                                @endphp
                                @foreach ($sortedVariants as $variant)
                                    <li>
                                        <a class="product {{ $loop->first && ! empty($variant['ppgr']) ? 'is-best' : '' }}"
                                            href="{{ $variant['url'] }}" target="_blank" rel="noopener">
                                            <span class="product-thumb {{ empty($variant['img']) ? 'is-empty' : '' }}">
                                                @if (! empty($variant['img']))
                                                    <img src="{{ $variant['img'] }}" alt="" width="64" height="64"
                                                        loading="lazy">
                                                @endif
                                            </span>
                                            <span class="product-body">
                                                <span class="product-title">{{ $variant['ttl'] }}</span>
                                                <span class="product-meta">
                                                    <span>{{ $toPersianDigits($variant['siz']) }} گرم</span>
                                                    @if (! empty($variant['sel']))
                                                        <span>فروشنده: {{ $variant['sel'] }}</span>
                                                    @endif
                                                </span>
                                            </span>
                                            <span class="product-figures">
                                                <span class="product-ppg">{{ $toPersianDigits($variant['ppgf']) }}<small> هر گرم</small></span>
                                                <span class="product-total">قیمت کل {{ $toPersianDigits($variant['prcf']) }}</span>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        @endforeach
                    @else
                        <p class="board-empty">الان محصولی برای نمایش نیست. فهرست هر چند دقیقه از فروشگاه‌ها به‌روز می‌شود.</p>
                    @endif
                </section>

                <footer class="colophon">
                    قیمت‌ها از سایت فروشگاه‌ها خوانده می‌شوند و ممکن است با قیمت لحظه خرید کمی فرق داشته باشند.
                    خرید در سایت خود فروشگاه انجام می‌شود.
                </footer>
            </main>

            <aside class="col-12 col-xl-2 order-2 order-xl-3" aria-label="تبلیغات">
                <div class="ad-slot" data-ad-slot="side-2"></div>
            </aside>
        </div>
    </div>

    <script>
        window.__HOME__ = {
            chartSeries: @json($chartSeries),
            sourceMeta: @json($sourceMeta),
        };
    </script>

    <script type="module">
        const { chartSeries, sourceMeta } = window.__HOME__;

        const faNumber = new Intl.NumberFormat('fa-IR');
        const formatPrice = (value) => faNumber.format(Math.round(value));
        const toPersianDigits = (text) => String(text).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit]);
        // Tokens are color-mix() expressions; paint one pixel to get a plain rgba() canvas can use.
        const probe = document.createElement('span');
        probe.hidden = true;
        document.body.appendChild(probe);
        const pixel = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
        const token = (name) => {
            probe.style.color = `var(${name})`;
            pixel.clearRect(0, 0, 1, 1);
            pixel.fillStyle = getComputedStyle(probe).color;
            pixel.fillRect(0, 0, 1, 1);
            const [red, green, blue, alpha] = pixel.getImageData(0, 0, 1, 1).data;
            return `rgba(${red}, ${green}, ${blue}, ${(alpha / 255).toFixed(2)})`;
        };
        const fontFamily = '"Vazirmatn Variable", sans-serif';
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const buildChartData = (series) => {
            const times = new Set();
            series.forEach((item) => {
                (item.prices || []).forEach((price) => {
                    const time = (price.created_at || '').slice(11, 16);
                    if (time) {
                        times.add(time);
                    }
                });
            });
            const labels = Array.from(times).sort();

            const datasets = series.map((item) => {
                const priceByTime = {};
                (item.prices || []).forEach((price) => {
                    const time = (price.created_at || '').slice(11, 16);
                    if (time) {
                        priceByTime[time] = price.price / 1000;
                    }
                });
                const meta = sourceMeta[item.source] || {};
                const color = meta.color || token('--text-2');

                return {
                    source: item.source,
                    label: meta.trans || item.source,
                    data: labels.map((time) => (time in priceByTime ? priceByTime[time] : null)),
                    baseColor: color,
                    borderColor: color,
                    backgroundColor: color,
                    borderWidth: 2,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    tension: 0.25,
                    fill: false,
                    spanGaps: true,
                };
            });

            return { labels, datasets };
        };

        const canvas = document.getElementById('price-chart');
        let chart = null;

        if (canvas && chartSeries.length) {
            const tickColor = token('--text-3');
            const gridColor = token('--line-faint');

            chart = new window.Chart(canvas.getContext('2d'), {
                type: 'line',
                data: buildChartData(chartSeries),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: reduceMotion ? false : { duration: 700, easing: 'easeOutExpo' },
                    layout: { padding: { top: 8, right: 4, bottom: 0, left: 4 } },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            rtl: true,
                            textDirection: 'rtl',
                            backgroundColor: token('--surface-hover'),
                            borderColor: token('--line'),
                            borderWidth: 1,
                            titleColor: token('--text'),
                            bodyColor: token('--text-2'),
                            padding: 10,
                            boxPadding: 4,
                            usePointStyle: true,
                            titleFont: { family: fontFamily, size: 13, weight: '700' },
                            bodyFont: { family: fontFamily, size: 13 },
                            itemSort: (a, b) => a.parsed.y - b.parsed.y,
                            callbacks: {
                                title: (items) => `ساعت ${toPersianDigits(items[0].label)}`,
                                label: (context) => `${context.dataset.label}: ${formatPrice(context.parsed.y * 1000)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: gridColor },
                            ticks: {
                                color: tickColor,
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 6,
                                font: { family: fontFamily, size: 12 },
                                callback(value) {
                                    return toPersianDigits(this.getLabelForValue(value));
                                },
                            },
                        },
                        y: {
                            position: 'right',
                            beginAtZero: false,
                            grace: '8%',
                            border: { display: false },
                            grid: { color: gridColor },
                            title: { display: true, text: 'هزار تومان', color: tickColor, font: { family: fontFamily, size: 11 } },
                            ticks: {
                                color: tickColor,
                                maxTicksLimit: 5,
                                font: { family: fontFamily, size: 12 },
                                callback: (value) => formatPrice(value),
                            },
                        },
                    },
                },
            });
        }

        // Chart.js paints to canvas, so CSS theme tokens must be copied in by hand on every switch.
        const applyChartTheme = () => {
            if (!chart) {
                return;
            }
            const tickColor = token('--text-3');
            const gridColor = token('--line-faint');
            const { tooltip } = chart.options.plugins;
            tooltip.backgroundColor = token('--surface-raised');
            tooltip.borderColor = token('--line');
            tooltip.titleColor = token('--text');
            tooltip.bodyColor = token('--text-2');
            chart.options.scales.x.border.color = gridColor;
            chart.options.scales.x.ticks.color = tickColor;
            chart.options.scales.y.grid.color = gridColor;
            chart.options.scales.y.ticks.color = tickColor;
            chart.options.scales.y.title.color = tickColor;
            chart.update('none');
        };
        const root = document.documentElement;
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
        const appearanceButton = document.getElementById('appearance-button');
        const appearancePanel = document.getElementById('appearance-panel');
        const savePreference = (key, value) => {
            try {
                localStorage.setItem(key, value);
            } catch (error) {
                // Private mode can block storage; the choice still applies for this visit.
            }
        };

        const applyAppearance = () => {
            const mode = root.dataset.themeMode;
            root.dataset.theme = mode === 'auto' ? (systemDark.matches ? 'dark' : 'light') : mode;
            document.querySelector('meta[name="theme-color"]')?.setAttribute('content', token('--surface'));
            applyChartTheme();
        };

        document.querySelectorAll('input[name="theme-mode"]').forEach((input) => {
            input.checked = input.value === root.dataset.themeMode;
            input.addEventListener('change', () => {
                root.dataset.themeMode = input.value;
                savePreference('theme', input.value);
                applyAppearance();
            });
        });

        document.querySelectorAll('input[name="theme-accent"]').forEach((input) => {
            input.checked = input.value === root.dataset.accent;
            input.addEventListener('change', () => {
                root.dataset.accent = input.value;
                savePreference('accent', input.value);
                applyAppearance();
            });
        });

        systemDark.addEventListener('change', () => root.dataset.themeMode === 'auto' && applyAppearance());
        applyAppearance();

        const setPanelOpen = (isOpen) => {
            appearancePanel.hidden = !isOpen;
            appearanceButton.setAttribute('aria-expanded', String(isOpen));
            if (isOpen) {
                appearancePanel.querySelector('input:checked')?.focus();
            }
        };
        appearanceButton.addEventListener('click', () => setPanelOpen(appearancePanel.hidden));
        document.addEventListener('click', (event) => {
            if (!appearancePanel.hidden && !event.target.closest('.appearance')) {
                setPanelOpen(false);
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !appearancePanel.hidden) {
                setPanelOpen(false);
                appearanceButton.focus();
            }
        });

        const datasetIndexOf = (source) => (chart ? chart.data.datasets.findIndex((dataset) => dataset.source === source) : -1);

        const emphasize = (activeIndex) => {
            chart.data.datasets.forEach((dataset, index) => {
                const isActive = activeIndex === null || index === activeIndex;
                dataset.borderWidth = activeIndex !== null && isActive ? 3.5 : 2;
                dataset.borderColor = isActive ? dataset.baseColor : `${dataset.baseColor}30`;
            });
            chart.update('none');
        };

        document.querySelectorAll('.board-row').forEach((row) => {
            const index = datasetIndexOf(row.dataset.source);
            if (index === -1) {
                row.disabled = true;
                return;
            }

            row.addEventListener('click', () => {
                const isVisible = chart.isDatasetVisible(index);
                chart.setDatasetVisibility(index, !isVisible);
                row.setAttribute('aria-pressed', String(!isVisible));
                emphasize(null);
                chart.update();
            });

            const highlight = () => chart.isDatasetVisible(index) && emphasize(index);
            row.addEventListener('mouseenter', highlight);
            row.addEventListener('focus', highlight);
            row.addEventListener('mouseleave', () => emphasize(null));
            row.addEventListener('blur', () => emphasize(null));
        });

        const typeChips = document.querySelectorAll('.type-chip');
        const storeChips = document.querySelectorAll('.store-chip');
        const productLists = document.querySelectorAll('.products');

        const showGroup = (groupKey) => {
            storeChips.forEach((chip) => chip.setAttribute('aria-pressed', String(chip.dataset.group === groupKey)));
            productLists.forEach((list) => {
                list.hidden = list.dataset.group !== groupKey;
            });
        };

        typeChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const type = chip.dataset.type;
                const activeSource = document.querySelector('.store-chip[aria-pressed="true"]')?.dataset.source;
                typeChips.forEach((item) => item.setAttribute('aria-pressed', String(item === chip)));

                const visibleStores = [...storeChips].filter((storeChip) => {
                    storeChip.hidden = storeChip.dataset.type !== type;
                    return !storeChip.hidden;
                });
                // Stay on the same store when it sells this type too; otherwise the cheapest store.
                const next = visibleStores.find((storeChip) => storeChip.dataset.source === activeSource) || visibleStores[0];
                if (next) {
                    showGroup(next.dataset.group);
                }
            });
        });

        storeChips.forEach((chip) => chip.addEventListener('click', () => showGroup(chip.dataset.group)));
    </script>
@endsection
