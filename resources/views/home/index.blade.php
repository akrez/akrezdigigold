@extends('layouts.app')

@section('title', 'قیمت لحظه‌ای طلای ۱۸ عیار و ارزان‌ترین محصولات | اکرز دیجی گلد')
@section('meta_description', 'مقایسه لحظه‌ای قیمت طلای ۱۸ عیار از دیجی‌کالا، اسنپ‌شاپ، وال‌گلد و دیگر فروشگاه‌های معتبر و مشاهده ارزان‌ترین محصولات طلا بر اساس قیمت هر گرم.')
@section('canonical', url('/'))

@php
    $groups = $cheapest_variants ?? [];
    $sourceMeta = collect($sources)->keyBy('name');
    $chartSeries = collect($charts)->where('carat', 'CARAT_18')->values();

    $categoryLabel = function (string $category): string {
        $key = 'categories.' . $category;

        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : $category;
    };

    $groupKey = function (array $group): string {
        return implode('_', [$group['source'], $group['category'], $group['carat']]);
    };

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

                <section class="py-2" aria-labelledby="price-chart-title">
                    <h2 id="price-chart-title" class="h6 text-secondary mb-2">نمودار قیمت طلای ۱۸ عیار</h2>

                    @if ($chartSeries->isNotEmpty())
                        <div class="position-relative" style="height: clamp(210px, 31.5vh, 255px);">
                            <canvas id="price-chart" role="img"
                                aria-label="نمودار قیمت طلای ۱۸ عیار از منابع مختلف"></canvas>
                        </div>
                    @else
                        <div class="alert alert-light border mb-0">داده‌ای برای نمودار موجود نیست.</div>
                    @endif
                </section>

                <section class="py-2" aria-labelledby="products-title">
                    <h2 id="products-title" class="h6 text-secondary mb-2">ارزان‌ترین محصولات طلا</h2>

                    @if (count($groups))
                        <div class="row">
                            <div class="col-12">
                                <ul class="nav nav-pills flex-wrap gap-2 p-0" id="product-tabs">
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
                                                class="nav-link source-tab border rounded px-3 py-2 d-flex align-items-center gap-3 {{ $groupIndex === 0 ? 'active' : '' }}"
                                                style="--source-color: {{ $sourceColor }};"
                                                data-tab-target="{{ $key }}"
                                                aria-pressed="{{ $groupIndex === 0 ? 'true' : 'false' }}">
                                                @if ($sourceFavicon)
                                                    <img src="{{ $sourceFavicon }}"
                                                        class="source-favicon rounded"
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
                                                <tbody class="variant-group {{ $variantIndex % 2 === 1 ? 'table-secondary' : '' }} {{ $groupIndex === 0 ? '' : 'd-none' }}"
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

                return {
                    source: item.source,
                    label: meta.trans || item.source,
                    data: labels.map((time) => (time in priceMap ? priceMap[time] : null)),
                    borderColor: color,
                    backgroundColor: color + '22',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: color,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 1,
                    tension: 0.25,
                    fill: false,
                    spanGaps: true,
                };
            });

            return { labels, datasets };
        };

        const valueLabelsPlugin = {
            id: 'valueLabels',
            afterDatasetsDraw(chart) {
                const { ctx, chartArea } = chart;
                if (!chartArea) {
                    return;
                }

                const entries = [];

                chart.data.datasets.forEach((dataset, index) => {
                    const meta = chart.getDatasetMeta(index);
                    if (meta.hidden) {
                        return;
                    }

                    let lastIndex = -1;
                    for (let i = dataset.data.length - 1; i >= 0; i--) {
                        if (dataset.data[i] !== null && dataset.data[i] !== undefined) {
                            lastIndex = i;
                            break;
                        }
                    }
                    if (lastIndex === -1) {
                        return;
                    }

                    const middleX = (chartArea.left + chartArea.right) / 2;
                    let middleIndex = -1;
                    let middleDistance = Infinity;

                    for (let i = 0; i < dataset.data.length; i++) {
                        if (dataset.data[i] === null || dataset.data[i] === undefined) {
                            continue;
                        }

                        const candidate = meta.data[i];
                        if (!candidate) {
                            continue;
                        }

                        const distance = Math.abs(candidate.x - middleX);
                        if (distance < middleDistance) {
                            middleDistance = distance;
                            middleIndex = i;
                        }
                    }

                    if (middleIndex === -1) {
                        return;
                    }

                    const point = meta.data[middleIndex];
                    if (!point) {
                        return;
                    }

                    entries.push({
                        x: point.x,
                        y: point.y,
                        text: `${dataset.label} ${formatPrice(dataset.data[lastIndex])}`,
                        color: dataset.borderColor,
                    });
                });

                if (!entries.length) {
                    return;
                }

                entries.sort((a, b) => a.y - b.y);

                const availableHeight = chartArea.bottom - chartArea.top - 12;
                const gap = Math.min(26, availableHeight / Math.max(entries.length - 1, 1));
                const totalGap = (entries.length - 1) * gap;
                const averageY = entries.reduce((sum, entry) => sum + entry.y, 0) / entries.length;

                let startY = averageY - totalGap / 2;
                startY = Math.max(
                    chartArea.top + 6,
                    Math.min(startY, chartArea.bottom - 6 - totalGap),
                );

                entries.forEach((entry, index) => {
                    entry.labelY = startY + index * gap;
                });

                ctx.save();
                ctx.font = '700 14px "Vazirmatn Variable", sans-serif';
                ctx.textBaseline = 'middle';
                ctx.textAlign = 'center';
                ctx.direction = 'rtl';

                entries.forEach((entry) => {
                    const textWidth = ctx.measureText(entry.text).width;
                    const paddingX = 8;
                    const boxWidth = textWidth + paddingX * 2;
                    const boxHeight = 24;
                    const boxX = Math.max(
                        chartArea.left + 2,
                        Math.min(entry.x - boxWidth / 2, chartArea.right - boxWidth - 2),
                    );
                    const boxY = entry.labelY - boxHeight / 2;
                    const centerX = boxX + boxWidth / 2;

                    ctx.strokeStyle = entry.color;
                    ctx.globalAlpha = 0.35;
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    ctx.moveTo(entry.x, entry.y);
                    ctx.lineTo(centerX, entry.labelY);
                    ctx.stroke();
                    ctx.globalAlpha = 1;

                    ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
                    ctx.beginPath();
                    if (typeof ctx.roundRect === 'function') {
                        ctx.roundRect(boxX, boxY, boxWidth, boxHeight, 12);
                    } else {
                        ctx.rect(boxX, boxY, boxWidth, boxHeight);
                    }
                    ctx.fill();

                    ctx.strokeStyle = entry.color;
                    ctx.globalAlpha = 0.5;
                    ctx.stroke();
                    ctx.globalAlpha = 1;

                    ctx.fillStyle = entry.color;
                    ctx.fillText(entry.text, centerX, entry.labelY);
                });

                ctx.restore();
            },
        };

        const canvas = document.getElementById('price-chart');

        if (canvas && chartSeries.length) {
            const chartData = buildChartData(chartSeries);

            if (chartData.datasets.length) {
                new window.Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: chartData,
                    plugins: [valueLabelsPlugin],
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
