@extends('layouts.app')

@section('title', 'Akrez Gold')

@section('content')

    <div class="container-fluid">

        <div class="row" x-data="summary()">
            <div class="col-6 col-xl-2">
            </div>
            <div class="col-12 col-xl-8">
                <div class="row">
                    <div class="col-12 py-3">
                        <canvas id="chart-prices-CARAT_18" style="height: 256px;"></canvas>
                    </div>
                    <template x-if="tabs.length">
                        <div class="col-12">
                            <div class="row">
                                <div class="col-12">
                                    <ul class="nav nav-pills nav-fill gap-0 p-0">
                                        <template x-for="tab in tabs" :key="tab.key">
                                            <li class="nav-item">
                                                <button type="button" class="nav-link w-100 border border-primary p-2"
                                                    :class="activeTabKey === tab.key ? 'active' : ''"
                                                    @click="activeTabKey = tab.key">
                                                    <span class="small" x-text="tab.trans.source"></span><br>
                                                    <span class="small" x-text="tab.trans.category"></span><br>
                                                    <span class="small" x-text="tab.trans.carat"></span>
                                                </button>
                                            </li>
                                        </template>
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
                                            <template x-for="tab in tabs" :key="tab.key">
                                                <template x-for="(variant, index) in (tab.variants || []).slice(0, 10)"
                                                    :key="variant.id">
                                                    <tbody :class="{ 'table-secondary': index % 2 == 1 }"
                                                        x-show="activeTabKey === tab.key">
                                                        <tr>
                                                            <td rowspan="2" class="text-center p-0">
                                                                <img :src="variant.img" class="max-50px" alt="">
                                                            </td>
                                                            <td colspan="2">
                                                                <a class="text-decoration-none" target="_blank"
                                                                    :href="variant.url" x-text="variant.ttl"></a>
                                                            </td>
                                                            <td x-text="variant.sel"></td>
                                                        </tr>
                                                        <tr>
                                                            <td class="font-monospace" x-text="variant.ppgf"></td>
                                                            <td class="font-monospace" x-text="variant.siz"></td>
                                                            <td class="font-monospace" x-text="variant.prcf"></td>
                                                        </tr>
                                                    </tbody>
                                                </template>
                                            </template>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            <div class="col-6 col-xl-2">
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('summary', () => ({
                carats: [],
                scraps: [],
                sources: [],
                categories: [],
                tabs: [],
                activeTabKey: '',
                chartData: [],
                init() {
                    const summary = @json($summary);
                    const chart = @json($chart);

                    this.carats = summary.carats || [];
                    this.scraps = summary.scraps || [];
                    this.sources = summary.sources || [];
                    this.categories = summary.categories || [];

                    this.buildTabs();
                    this.activeTabKey = this.tabs[0]?.key || '';

                    this.initChart('CARAT_18', chart.prices.CARAT_18);
                    this.$nextTick(() => {
                        this.drawChart('CARAT_18', 'chart-prices-CARAT_18');
                    });
                },
                getSourceTrans(sourceName) {
                    const s = this.sources.find(x => x.name === sourceName);
                    return s ? s.trans : sourceName;
                },
                getCategoryTrans(categoryName) {
                    const c = this.categories.find(x => x.name === categoryName);
                    return c ? c.trans : categoryName;
                },
                getCaratTrans(caratKey) {
                    const c = this.carats.find(x => x.name === caratKey);
                    return c ? c.trans : caratKey;
                },
                buildTabs() {
                    const tabs = [];
                    this.scraps.forEach(scrap => {
                        if (!scrap.variants) return;
                        Object.entries(scrap.variants).forEach(([caratKey, variants]) => {
                            if (variants && variants.length > 0) {
                                tabs.push({
                                    key: scrap.source + '_' + scrap.category +
                                        '_' + caratKey,
                                    source: scrap.source,
                                    category: scrap.category,
                                    carat: caratKey,
                                    trans: {
                                        source: this.getSourceTrans(scrap
                                            .source),
                                        category: this.getCategoryTrans(scrap
                                            .category),
                                        carat: this.getCaratTrans(caratKey),
                                    },
                                    variants: variants,
                                });
                            }
                        });
                    });
                    this.tabs = tabs;
                },
                initChart(chartKey, chartData) {
                    if (!chartData) return;
                    const brands = Object.keys(chartData).filter(brand => chartData[brand].length > 0);
                    const allTimes = new Set();
                    brands.forEach(brand => {
                        chartData[brand].forEach(item => {
                            const date = new Date(item.created_at);
                            allTimes.add(
                                date.getHours().toString().padStart(2, '0') + ':' +
                                date.getMinutes().toString().padStart(2, '0')
                            );
                        });
                    });
                    const labels = Array.from(allTimes).sort();
                    const datasets = brands.map((brand, index) => {
                        const priceMap = {};
                        chartData[brand].forEach(item => {
                            const date = new Date(item.created_at);
                            priceMap[
                                date.getHours().toString().padStart(2, '0') + ':' +
                                date.getMinutes().toString().padStart(2, '0')
                            ] = item.price;
                        });
                        const prices = labels.map(time => priceMap[time] || null);
                        const color = `hsl(${index * 50}, 70%, 50%)`;
                        return {
                            label: brand,
                            data: prices,
                            borderColor: color,
                            backgroundColor: color + '33',
                            borderWidth: 2,
                            pointRadius: 0,
                            pointHoverRadius: 3,
                            tension: 0.1,
                            fill: false,
                            spanGaps: true
                        };
                    });
                    this.chartData[chartKey] = {
                        labels: labels,
                        datasets: datasets
                    };
                },
                drawChart(chartKey, chartDomId) {
                    const data = this.chartData[chartKey];

                    const canvas = document.getElementById(chartDomId);
                    if (!canvas) {
                        console.error('Canvas element not found');
                        return;
                    }

                    const ctx = canvas.getContext('2d');
                    if (!data || !data.datasets.length) {
                        console.error('No chart data available');
                        return;
                    }

                    new Chart(ctx, {
                        type: 'line',
                        data: data,
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            aspectRatio: 2,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'bottom',
                                    labels: {
                                        font: {
                                            family: '"Vazirmatn Variable", sans-serif'
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        maxRotation: 90,
                                        minRotation: 90,
                                        font: {
                                            family: '"Vazirmatn Variable", sans-serif'
                                        }
                                    }
                                },
                                y: {
                                    beginAtZero: false,
                                    grid: {
                                        color: 'rgba(0,0,0,0.05)'
                                    },
                                    ticks: {
                                        font: {
                                            family: '"Vazirmatn Variable", sans-serif'
                                        },
                                        callback: function(value, index, ticks) {
                                            return (value / 1000).toFixed(0);
                                        }
                                    }
                                }
                            },
                            interaction: {
                                mode: 'index',
                                intersect: false
                            }
                        }
                    });
                }
            }));
        });
    </script>

@endsection
