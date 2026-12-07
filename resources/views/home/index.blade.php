@extends('layouts.app')

@section('title', 'قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات | اکرز دیجی گلد')
@section('meta_description', 'مقایسه لحظه‌ای قیمت طلای ۱۸ عیار از دیجی‌کالا، اسنپ‌شاپ، وال‌گلد و دیگر فروشگاه‌های معتبر و مشاهده ارزان‌ترین محصولات طلا بر اساس قیمت هر گرم.')
@section('canonical', url('/'))

@php
    $groups = $cheapest_variants ?? [];
    $sourceMeta = collect($sources)->keyBy('name');
    $chartSeries = collect($charts)->where('carat', 'CARAT_18')->values();

    $latestPrices = $chartSeries
        ->map(function (array $series) use ($sourceMeta): ?array {
            $lastPrice = collect($series['prices'] ?? [])->last();
            if (empty($lastPrice['price'])) {
                return null;
            }

            $meta = $sourceMeta[$series['source']] ?? [];

            return [
                'source' => $series['source'],
                'label' => $meta['trans'] ?? $series['source'],
                'favicon' => $meta['favicon'] ?? null,
                'color' => $meta['color'] ?? '#6c757d',
                'price' => (int) $lastPrice['price'] * 10,
            ];
        })
        ->filter()
        ->sortByDesc('price')
        ->values();

    $categoryLabel = function (string $category): string {
        $key = 'categories.' . $category;

        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : $category;
    };

    $groupKey = function (array $group): string {
        return implode('_', [$group['source'], $group['category'], $group['carat']]);
    };

    $defaultGroupIndex = collect($groups)->search(
        fn (array $group): bool => $group['source'] === 'DIGIKALA'
            && $group['category'] === 'parsian-gold-coin'
            && $group['carat'] === 'CARAT_18',
    );
    $defaultGroupIndex = $defaultGroupIndex === false ? 0 : $defaultGroupIndex;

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

            <main class="col-12 col-xl-8 order-3 order-xl-2">
                <header class="pt-3 pb-2">
                    <h1 class="h4 mb-2">قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات</h1>
                    <p class="text-secondary small mb-0">
                        مقایسه قیمت طلا از فروشگاه‌های معتبر و مشاهده ارزان‌ترین محصولات بر اساس قیمت هر گرم.
                    </p>
                </header>

                @if ($latestPrices->isNotEmpty())
                    <section class="price-bar py-2" aria-label="آخرین قیمت طلا">
                        <div class="row g-2">
                            @foreach ($latestPrices as $latestPrice)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="price-bar-card h-100 d-flex align-items-center justify-content-between gap-2 rounded border bg-white px-2 py-2"
                                        style="--source-color: {{ $latestPrice['color'] }};">
                                        <div class="d-flex align-items-center gap-2 price-bar-name">
                                            @if ($latestPrice['favicon'])
                                                <img src="{{ $latestPrice['favicon'] }}" class="price-bar-favicon d-none d-md-block"
                                                    alt="{{ $latestPrice['label'] }}" loading="lazy"
                                                    onerror="this.style.display='none'">
                                            @endif
                                            <span class="fw-semibold small text-truncate">{{ $latestPrice['label'] }}</span>
                                        </div>
                                        <span class="price-bar-value fw-bold text-nowrap">
                                            {{ \Illuminate\Support\Number::format(intdiv($latestPrice['price'], 10), locale: 'fa') }}
                                            <span class="price-bar-unit small fw-normal">تومان</span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="py-2" aria-labelledby="price-chart-title">
                    <h2 id="price-chart-title" class="h6 text-secondary mb-2">نمودار قیمت طلای ۱۸ عیار</h2>

                    @if ($chartSeries->isNotEmpty())
                        <div class="position-relative" style="height: clamp(210px, 31.5vh, 255px);">
                            <canvas id="price-chart" role="img"
                                aria-label="نمودار قیمت طلای ۱۸ عیار از منابع مختلف"></canvas>
                        </div>
                        <div class="chart-legend d-flex flex-wrap justify-content-center gap-2 mt-2"
                            id="chart-legend" dir="ltr" aria-label="راهنمای نمودار"></div>
                    @else
                        <div class="alert alert-light border mb-0">داده‌ای برای نمودار موجود نیست.</div>
                    @endif
                </section>

                <section class="py-2" aria-labelledby="products-title">
                    <h2 id="products-title" class="h6 text-secondary mb-2">ارزان‌ترین محصولات طلا</h2>

                    @if (count($groups))
                        <div class="row">
                            <div class="col-12">
                                <ul class="nav nav-pills flex-wrap justify-content-center gap-2 p-0" id="product-tabs">
                                    @foreach ($groups as $groupIndex => $group)
                                        @php
                                            $key = $groupKey($group);
                                            $meta = $sourceMeta[$group['source']] ?? null;
                                            $sourceLabel = $meta['trans'] ?? $group['source'];
                                            $sourceFavicon = $meta['favicon'] ?? null;
                                            $sourceColor = $meta['color'] ?? '#6c757d';
                                            $caratLabel = \App\Enums\CaratEnum::fromString($group['carat'])?->trans() ?? $group['carat'];
                                            $categoryLabelText = $categoryLabel($group['category']);
                                        @endphp
                                        <li class="nav-item">
                                            <button type="button"
                                                class="nav-link source-tab border rounded px-3 py-2 d-flex align-items-center gap-3 {{ $groupIndex === $defaultGroupIndex ? 'active' : '' }}"
                                                style="--source-color: {{ $sourceColor }};"
                                                data-tab-target="{{ $key }}"
                                                aria-pressed="{{ $groupIndex === $defaultGroupIndex ? 'true' : 'false' }}">
                                                @if ($sourceFavicon)
                                                    <img src="{{ $sourceFavicon }}"
                                                        class="source-favicon rounded border border-white"
                                                        alt="{{ $sourceLabel }}" loading="lazy"
                                                        onerror="this.style.display='none'">
                                                @endif
                                                <span class="d-flex flex-column text-start lh-sm text-center small">
                                                    <span class="fw-semibold">{{ $categoryLabelText }}</span>
                                                    <span class="fw-semibold tab-meta">{{ $caratLabel }} - <span class="small">{{ $sourceLabel }}</span></span>
                                                </span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="col-12">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm align-middle mt-2">
                                        <thead class="bg-200 text-900">
                                            <tr class="table-dark">
                                                <th></th>
                                                <th>قیمت هر گرم</th>
                                                <th>وزن</th>
                                                <th>قیمت</th>
                                            </tr>
                                        </thead>
                                        @foreach ($groups as $groupIndex => $group)
                                            @php $key = $groupKey($group); @endphp
                                            @foreach ($group['variants'] as $variantIndex => $variant)
                                                <tbody class="variant-group {{ $variantIndex % 2 === 1 ? 'table-secondary' : '' }} {{ $groupIndex === $defaultGroupIndex ? '' : 'd-none' }}"
                                                    data-group="{{ $key }}">
                                                    <tr>
                                                        <td rowspan="2" class="text-center p-0">
                                                            @if (!empty($variant['img']))
                                                                <img src="{{ $variant['img'] }}" class="max-50px"
                                                                    alt="{{ $variant['ttl'] }}" loading="lazy">
                                                            @endif
                                                        </td>
                                                        <td colspan="2">
                                                            <a class="text-decoration-none" target="_blank" rel="noopener"
                                                                href="{{ $variant['url'] }}">{{ $variant['ttl'] }}</a>
                                                        </td>
                                                        <td>{{ $variant['sel'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="font-monospace">{{ $variant['ppgf'] }}</td>
                                                        <td class="font-monospace">{{ $variant['siz'] }}</td>
                                                        <td class="font-monospace">{{ $variant['prcf'] }}</td>
                                                    </tr>
                                                </tbody>
                                            @endforeach
                                        @endforeach
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-light border mt-2">در حال حاضر محصولی برای نمایش وجود ندارد.</div>
                    @endif
                </section>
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

        const palette = [
            '#c9a227',
            '#e76f51',
            '#2a9d8f',
            '#457b9d',
            '#9b5de5',
            '#f4a261',
            '#e63946',
            '#6a994e',
        ];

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

            const datasets = series.map((item, index) => {
                const priceMap = {};
                const meta = sourceMeta[item.source] || {};

                (item.prices || []).forEach((price) => {
                    const time = (price.created_at || '').slice(11, 16);
                    if (time) {
                        priceMap[time] = price.price / 1000;
                    }
                });

                const color = meta.color || palette[index % palette.length];
                const data = labels.map((time) => (time in priceMap ? priceMap[time] : null));

                let latest = null;
                for (let i = data.length - 1; i >= 0; i--) {
                    if (data[i] !== null && data[i] !== undefined) {
                        latest = data[i];
                        break;
                    }
                }

                return {
                    source: item.source,
                    label: meta.trans || item.source,
                    data,
                    latest,
                    baseColor: color,
                    borderColor: color,
                    backgroundColor: color + '22',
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
        const legendContainer = document.getElementById('chart-legend');

        const highlightDataset = (chart, activeIndex) => {
            if (!chart) {
                return;
            }

            chart.data.datasets.forEach((dataset, index) => {
                const isActive = index === activeIndex;

                dataset.borderWidth = isActive ? 4 : 1.5;
                dataset.borderColor = isActive ? dataset.baseColor : dataset.baseColor + '33';
            });

            chart.update('none');
        };

        const resetHighlight = (chart) => {
            if (!chart) {
                return;
            }

            chart.data.datasets.forEach((dataset) => {
                dataset.borderWidth = 2;
                dataset.borderColor = dataset.baseColor;
            });

            chart.update('none');
        };

        const renderLegend = (datasets, chart) => {
            if (!legendContainer) {
                return;
            }

            legendContainer.innerHTML = '';

            const entries = datasets
                .map((dataset, index) => ({ dataset, index }))
                .filter((entry) => entry.dataset.latest !== null)
                .sort((a, b) => b.dataset.latest - a.dataset.latest);

            entries.forEach(({ dataset, index }) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'chart-legend-item';
                item.style.setProperty('--legend-color', dataset.baseColor);
                item.setAttribute('aria-pressed', 'true');

                const swatch = document.createElement('span');
                swatch.className = 'chart-legend-swatch';

                const name = document.createElement('span');
                name.className = 'chart-legend-name';
                name.textContent = dataset.label;

                const price = document.createElement('span');
                price.className = 'chart-legend-price';
                price.textContent = formatPrice(dataset.latest);

                item.append(swatch, name, price);

                item.addEventListener('click', () => {
                    if (!chart) {
                        return;
                    }

                    const meta = chart.getDatasetMeta(index);
                    const isVisible = !meta.hidden;

                    chart.setDatasetVisibility(index, !isVisible);
                    chart.update();

                    item.classList.toggle('is-hidden', isVisible);
                    item.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
                    resetHighlight(chart);
                });

                item.addEventListener('mouseenter', () => {
                    if (!chart || chart.getDatasetMeta(index).hidden) {
                        return;
                    }

                    highlightDataset(chart, index);
                });

                item.addEventListener('mouseleave', () => resetHighlight(chart));
                item.addEventListener('focus', () => {
                    if (!chart || chart.getDatasetMeta(index).hidden) {
                        return;
                    }

                    highlightDataset(chart, index);
                });
                item.addEventListener('blur', () => resetHighlight(chart));

                legendContainer.appendChild(item);
            });
        };

        if (canvas && chartSeries.length) {
            const chartData = buildChartData(chartSeries);
            let chart = null;

            if (chartData.datasets.length) {
                chart = new window.Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: chartData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { top: 10, right: 8, bottom: 4, left: 8 },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                rtl: true,
                                bodyFont: {
                                    family: '"Vazirmatn Variable", sans-serif',
                                    size: 13,
                                },
                                titleFont: {
                                    family: '"Vazirmatn Variable", sans-serif',
                                    size: 13,
                                },
                                callbacks: {
                                    label: (context) =>
                                        `${context.dataset.label}: ${formatPrice(context.parsed.y)}`,
                                },
                            },
                        },
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: {
                                    maxRotation: 0,
                                    autoSkip: true,
                                    maxTicksLimit: 6,
                                    font: {
                                        family: '"Vazirmatn Variable", sans-serif',
                                        size: 13,
                                    },
                                },
                            },
                            y: {
                                beginAtZero: false,
                                grace: '10%',
                                grid: { color: 'rgba(0, 0, 0, 0.06)' },
                                ticks: {
                                    font: {
                                        family: '"Vazirmatn Variable", sans-serif',
                                        size: 13,
                                    },
                                    callback: (value) => formatPrice(value),
                                },
                            },
                        },
                    },
                });
            }

            renderLegend(chartData.datasets, chart);
        }

        document.querySelectorAll('[data-tab-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = button.dataset.tabTarget;

                document.querySelectorAll('[data-tab-target]').forEach((item) => {
                    const isActive = item === button;
                    item.classList.toggle('active', isActive);
                    item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });

                document.querySelectorAll('tbody[data-group]').forEach((tbody) => {
                    tbody.classList.toggle('d-none', tbody.dataset.group !== target);
                });
            });
        });
    </script>
@endsection
