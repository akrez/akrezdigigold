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

    // Built-in Tailwind palette mappings for the 5 gemstone accents.
    $accentText = implode(' ', [
        'group-data-[accent=gold]/theme:text-amber-700 dark:group-data-[accent=gold]/theme:text-amber-300',
        'group-data-[accent=turquoise]/theme:text-teal-700 dark:group-data-[accent=turquoise]/theme:text-teal-300',
        'group-data-[accent=ruby]/theme:text-rose-700 dark:group-data-[accent=ruby]/theme:text-rose-300',
        'group-data-[accent=emerald]/theme:text-emerald-700 dark:group-data-[accent=emerald]/theme:text-emerald-300',
        'group-data-[accent=lapis]/theme:text-blue-700 dark:group-data-[accent=lapis]/theme:text-blue-300',
    ]);

    $accentBorder = implode(' ', [
        'group-data-[accent=gold]/theme:border-amber-700/30 dark:group-data-[accent=gold]/theme:border-amber-400/40',
        'group-data-[accent=turquoise]/theme:border-teal-700/30 dark:group-data-[accent=turquoise]/theme:border-teal-400/40',
        'group-data-[accent=ruby]/theme:border-rose-700/30 dark:group-data-[accent=ruby]/theme:border-rose-400/40',
        'group-data-[accent=emerald]/theme:border-emerald-700/30 dark:group-data-[accent=emerald]/theme:border-emerald-400/40',
        'group-data-[accent=lapis]/theme:border-blue-700/30 dark:group-data-[accent=lapis]/theme:border-blue-400/40',
    ]);

    $accentBadge = implode(' ', [
        'group-data-[accent=gold]/theme:bg-amber-500 group-data-[accent=gold]/theme:text-stone-950',
        'group-data-[accent=turquoise]/theme:bg-teal-600 group-data-[accent=turquoise]/theme:text-white',
        'group-data-[accent=ruby]/theme:bg-rose-600 group-data-[accent=ruby]/theme:text-white',
        'group-data-[accent=emerald]/theme:bg-emerald-600 group-data-[accent=emerald]/theme:text-white',
        'group-data-[accent=lapis]/theme:bg-blue-600 group-data-[accent=lapis]/theme:text-white',
    ]);

    $accentRing = implode(' ', [
        'group-data-[accent=gold]/theme:ring-amber-500',
        'group-data-[accent=turquoise]/theme:ring-teal-600',
        'group-data-[accent=ruby]/theme:ring-rose-600',
        'group-data-[accent=emerald]/theme:ring-emerald-600',
        'group-data-[accent=lapis]/theme:ring-blue-600',
    ]);

    $accentInteractive = implode(' ', [
        'group-data-[accent=gold]/theme:hover:text-amber-700 dark:group-data-[accent=gold]/theme:hover:text-amber-300',
        'group-data-[accent=gold]/theme:aria-[expanded=true]:text-amber-700 dark:group-data-[accent=gold]/theme:aria-[expanded=true]:text-amber-300',
        'group-data-[accent=gold]/theme:hover:border-amber-700/40 dark:group-data-[accent=gold]/theme:hover:border-amber-400/50',
        'group-data-[accent=gold]/theme:aria-[expanded=true]:border-amber-700/40 dark:group-data-[accent=gold]/theme:aria-[expanded=true]:border-amber-400/50',
        'group-data-[accent=turquoise]/theme:hover:text-teal-700 dark:group-data-[accent=turquoise]/theme:hover:text-teal-300',
        'group-data-[accent=turquoise]/theme:aria-[expanded=true]:text-teal-700 dark:group-data-[accent=turquoise]/theme:aria-[expanded=true]:text-teal-300',
        'group-data-[accent=turquoise]/theme:hover:border-teal-700/40 dark:group-data-[accent=turquoise]/theme:hover:border-teal-400/50',
        'group-data-[accent=turquoise]/theme:aria-[expanded=true]:border-teal-700/40 dark:group-data-[accent=turquoise]/theme:aria-[expanded=true]:border-teal-400/50',
        'group-data-[accent=ruby]/theme:hover:text-rose-700 dark:group-data-[accent=ruby]/theme:hover:text-rose-300',
        'group-data-[accent=ruby]/theme:aria-[expanded=true]:text-rose-700 dark:group-data-[accent=ruby]/theme:aria-[expanded=true]:text-rose-300',
        'group-data-[accent=ruby]/theme:hover:border-rose-700/40 dark:group-data-[accent=ruby]/theme:hover:border-rose-400/50',
        'group-data-[accent=ruby]/theme:aria-[expanded=true]:border-rose-700/40 dark:group-data-[accent=ruby]/theme:aria-[expanded=true]:border-rose-400/50',
        'group-data-[accent=emerald]/theme:hover:text-emerald-700 dark:group-data-[accent=emerald]/theme:hover:text-emerald-300',
        'group-data-[accent=emerald]/theme:aria-[expanded=true]:text-emerald-700 dark:group-data-[accent=emerald]/theme:aria-[expanded=true]:text-emerald-300',
        'group-data-[accent=emerald]/theme:hover:border-emerald-700/40 dark:group-data-[accent=emerald]/theme:hover:border-emerald-400/50',
        'group-data-[accent=emerald]/theme:aria-[expanded=true]:border-emerald-700/40 dark:group-data-[accent=emerald]/theme:aria-[expanded=true]:border-emerald-400/50',
        'group-data-[accent=lapis]/theme:hover:text-blue-700 dark:group-data-[accent=lapis]/theme:hover:text-blue-300',
        'group-data-[accent=lapis]/theme:aria-[expanded=true]:text-blue-700 dark:group-data-[accent=lapis]/theme:aria-[expanded=true]:text-blue-300',
        'group-data-[accent=lapis]/theme:hover:border-blue-700/40 dark:group-data-[accent=lapis]/theme:hover:border-blue-400/50',
        'group-data-[accent=lapis]/theme:aria-[expanded=true]:border-blue-700/40 dark:group-data-[accent=lapis]/theme:aria-[expanded=true]:border-blue-400/50',
    ]);

    $accentSwatches = [
        'gold' => ['طلایی', 'bg-amber-500', 'group-has-[:checked]:ring-amber-500'],
        'turquoise' => ['فیروزه‌ای', 'bg-teal-600', 'group-has-[:checked]:ring-teal-600'],
        'ruby' => ['یاقوتی', 'bg-rose-600', 'group-has-[:checked]:ring-rose-600'],
        'emerald' => ['زمردی', 'bg-emerald-600', 'group-has-[:checked]:ring-emerald-600'],
        'lapis' => ['لاجوردی', 'bg-blue-600', 'group-has-[:checked]:ring-blue-600'],
    ];

    // Shared field styles for the sign-in modal.
    $inputClasses =
        'w-full min-h-[46px] px-3 text-[0.95rem] text-stone-900 dark:text-stone-100 bg-stone-50 dark:bg-stone-950 border border-stone-200 dark:border-stone-800 rounded-md transition-colors duration-200 ease-out motion-reduce:transition-none focus:outline-none focus:border-amber-500/70 focus:ring-2 focus:ring-amber-500/40';
    $buttonClasses =
        'inline-flex items-center justify-center gap-2 min-h-[46px] px-4 text-white text-[0.95rem] font-extrabold cursor-pointer bg-amber-600 hover:bg-amber-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-md transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]';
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

    <div class="w-full px-3 pb-6 xl:pb-0" x-data="goldBoard()">
        <div class="grid grid-cols-2 xl:grid-cols-12 gap-4 xl:gap-6 xl:max-w-none mx-auto">

            <aside class="min-w-0 order-2 col-span-1 xl:order-1 xl:col-span-2 xl:pt-3 overflow-hidden" aria-label="تبلیغات">
                <div class="w-full [&>div]:w-full [&>div>iframe]:w-full!" id="pos-article-display-124845"
                    data-ad-slot="side-1"></div>
            </aside>

            <main class="min-w-0 order-1 col-span-2 xl:order-2 xl:col-span-8 w-full mx-auto xl:pb-10">
                <div class="mt-3">
                    <div class="[&>div>iframe]:w-full!" id="ynpos-21948"></div>
                </div>

                <div
                    class="relative px-[clamp(1.25rem,4vw,2rem)] py-[clamp(0.625rem,2vw,1rem)] max-sm:-mx-1 max-sm:px-[0.9rem] max-sm:py-[1.1rem] bg-linear-to-b from-white to-stone-50 dark:from-stone-900 dark:to-stone-950 border {{ $accentBorder }} rounded-[10px] shadow-[inset_0_0_0_5px_var(--color-white),inset_0_0_0_6px_rgb(120_113_108/0.16),0_24px_48px_-24px_rgb(0_0_0/0.35)] dark:shadow-[inset_0_0_0_5px_var(--color-stone-900),inset_0_0_0_6px_rgb(214_211_209/0.14),0_24px_48px_-24px_rgb(0_0_0/0.75)]">

                    <header class="flex flex-wrap items-center justify-between gap-3 mb-0">
                        <a class="inline-flex items-center gap-[0.6rem] text-stone-900 dark:text-stone-100 text-[1.25rem] font-extrabold no-underline focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px] focus-visible:rounded-md"
                            href="{{ url('/') }}">
                            <img src="/favicon/favicon-32x32.png" alt="" width="28" height="28">
                            <span>اکرز دیجی گلد</span>
                        </a>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('divar.index') }}"
                                class="inline-flex items-center min-h-[38px] px-4 text-stone-700 dark:text-stone-300 text-[0.85rem] font-bold bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-full no-underline transition-colors duration-200 ease-out motion-reduce:transition-none {{ $accentInteractive }} focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]">
                                آمار دیوار
                            </a>
                            <div class="flex items-center gap-2" x-data="authMenu()">
                                <template x-if="token">
                                    <div class="relative flex" @click.outside="closeProfile()"
                                        @keydown.escape.window="closeProfile(true)">
                                        <button type="button" x-ref="profileButton" @click="toggleProfile()"
                                            class="inline-flex items-center gap-2 min-h-[38px] ps-1 pe-3 leading-none text-stone-700 dark:text-stone-300 text-[0.85rem] font-bold bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none {{ $accentInteractive }} focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                                            aria-label="حساب کاربری" aria-expanded="false"
                                            :aria-expanded="String(profileOpen)" aria-controls="profile-panel">
                                            <span class="inline-grid place-items-center w-7 h-7 text-[0.8rem] font-extrabold text-white bg-amber-600 rounded-full"
                                                aria-hidden="true"><span class="leading-none translate-y-0.5"
                                                    x-text="initial"></span></span>
                                            <span class="flex items-center h-7 max-w-[8rem] truncate leading-none translate-y-0.5"
                                                x-text="displayName"></span>
                                        </button>

                                        <div id="profile-panel" x-ref="profilePanel" x-cloak x-show="profileOpen"
                                            x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
                                            x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
                                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                            class="absolute top-[calc(100%+0.5rem)] end-0 z-30 w-[min(16rem,calc(100vw-2rem))] p-4 bg-white dark:bg-stone-900 border {{ $accentBorder }} rounded-xl shadow-2xl origin-top-left">
                                            <div
                                                class="flex flex-col gap-0.5 pb-3 mb-3 border-b border-dashed {{ $accentBorder }}">
                                                <span class="text-stone-900 dark:text-stone-100 text-[0.9rem] font-extrabold truncate"
                                                    x-text="displayName"></span>
                                                <span class="text-stone-500 dark:text-stone-400 text-[0.78rem] truncate"
                                                    dir="ltr" x-text="email"></span>
                                            </div>
                                            <button type="button" @click="logout()" :disabled="busy"
                                                class="inline-flex items-center justify-center w-full min-h-[40px] px-3 text-rose-600 dark:text-rose-400 text-[0.85rem] font-bold bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 rounded-lg cursor-pointer disabled:opacity-60 transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-rose-600 focus-visible:outline-offset-[3px]">
                                                خروج
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!token">
                                    <button type="button" @click="openAuth()"
                                        class="inline-flex items-center min-h-[38px] px-4 text-white text-[0.85rem] font-bold bg-amber-600 hover:bg-amber-700 rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]">
                                        ورود
                                    </button>
                                </template>

                                {{-- Sign-in modal; teleported to <body> so it can overlay the whole page. --}}
                                <template x-teleport="body">
                                    <div x-cloak x-show="open"
                                        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
                                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                        x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
                                        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                        class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog"
                                        aria-modal="true" aria-labelledby="auth-modal-title"
                                        @keydown.escape.window="closeAuth()">
                                        <div class="absolute inset-0 bg-stone-950/60 backdrop-blur-sm"
                                            @click="closeAuth()" aria-hidden="true"></div>

                                        <div class="relative w-full max-w-[26rem] p-6 sm:p-7 bg-white dark:bg-stone-900 border {{ $accentBorder }} rounded-[10px] shadow-2xl"
                                            @click.stop>
                                            <button type="button" @click="closeAuth()"
                                                class="absolute top-3 end-3 inline-grid place-items-center w-8 h-8 text-stone-500 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 bg-transparent border-0 rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                                                aria-label="بستن">
                                                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                    aria-hidden="true">
                                                    <path d="M6 6l12 12M18 6 6 18" />
                                                </svg>
                                            </button>

                                            <div x-show="step === 'email'">
                                                <h2 id="auth-modal-title"
                                                    class="m-0 mb-2 text-stone-900 dark:text-stone-100 text-[1.15rem] font-extrabold">
                                                    ورود به حساب</h2>
                                                <p
                                                    class="m-0 mb-5 text-stone-500 dark:text-stone-400 text-[0.88rem] leading-[1.9]">
                                                    ایمیل خود را وارد کنید تا یک کد ورود برایتان بفرستیم. نیازی به رمز
                                                    عبور نیست.</p>

                                                <form class="flex flex-col gap-3" @submit.prevent="requestCode">
                                                    <label class="flex flex-col gap-1.5">
                                                        <span
                                                            class="text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">ایمیل</span>
                                                        <input class="{{ $inputClasses }}" type="email" dir="ltr"
                                                            required autocomplete="email" inputmode="email"
                                                            placeholder="you@example.com" x-model="form.email"
                                                            x-ref="emailInput" :disabled="busy" autofocus>
                                                    </label>

                                                    <template x-if="error">
                                                        <p class="m-0 text-rose-600 dark:text-rose-400 text-[0.82rem] leading-[1.8]"
                                                            x-text="error" role="alert"></p>
                                                    </template>

                                                    <button class="{{ $buttonClasses }}" type="submit"
                                                        :disabled="busy || !form.email">
                                                        <span
                                                            class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"
                                                            x-show="busy" aria-hidden="true"></span>
                                                        <span
                                                            x-text="busy ? 'در حال ارسال…' : 'ارسال کد ورود'"></span>
                                                    </button>
                                                </form>
                                            </div>

                                            <div x-show="step === 'code'">
                                                <h2 id="auth-code-title"
                                                    class="m-0 mb-2 text-stone-900 dark:text-stone-100 text-[1.15rem] font-extrabold">
                                                    کد ورود</h2>
                                                <p
                                                    class="m-0 mb-5 text-stone-500 dark:text-stone-400 text-[0.88rem] leading-[1.9]">
                                                    کد ۶ رقمی ارسال‌شده به
                                                    <bdi class="font-bold text-stone-700 dark:text-stone-300" dir="ltr"
                                                        x-text="form.email"></bdi>
                                                    را وارد کنید.</p>

                                                <form class="flex flex-col gap-3" @submit.prevent="verifyCode">
                                                    <label class="flex flex-col gap-1.5">
                                                        <span
                                                            class="text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">کد
                                                            ۶ رقمی</span>
                                                        <input class="{{ $inputClasses }} text-center text-[1.4rem] font-extrabold tracking-[0.5em]"
                                                            type="text" dir="ltr" required
                                                            autocomplete="one-time-code" inputmode="numeric"
                                                            pattern="\d{6}" maxlength="6" placeholder="______"
                                                            x-model="form.code" x-ref="codeInput" :disabled="busy">
                                                    </label>

                                                    <template x-if="error">
                                                        <p class="m-0 text-rose-600 dark:text-rose-400 text-[0.82rem] leading-[1.8]"
                                                            x-text="error" role="alert"></p>
                                                    </template>

                                                    <template x-if="sent">
                                                        <p class="m-0 text-emerald-600 dark:text-emerald-400 text-[0.82rem] leading-[1.8]"
                                                            x-text="sent" role="status"></p>
                                                    </template>

                                                    <button class="{{ $buttonClasses }}" type="submit"
                                                        :disabled="busy || !form.email || form.code.length !== 6">
                                                        <span
                                                            class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"
                                                            x-show="busy" aria-hidden="true"></span>
                                                        <span x-text="busy ? 'در حال بررسی…' : 'ورود'"></span>
                                                    </button>
                                                </form>

                                                <div class="flex flex-wrap items-center justify-between gap-2 mt-4">
                                                    <button type="button" @click="resend()"
                                                        :disabled="busy || !form.email"
                                                        class="text-stone-500 dark:text-stone-400 hover:text-amber-700 dark:hover:text-amber-300 text-[0.82rem] font-bold bg-transparent border-0 p-0 cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none disabled:opacity-60">
                                                        ارسال دوباره کد
                                                    </button>
                                                    <button type="button" @click="changeEmail()"
                                                        class="text-stone-500 dark:text-stone-400 hover:text-amber-700 dark:hover:text-amber-300 text-[0.82rem] font-bold bg-transparent border-0 p-0 cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none">
                                                        تغییر ایمیل
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="relative" @click.outside="closeAppearance()"
                                @keydown.escape.window="closeAppearance(true)">
                                <button type="button" id="appearance-button" x-ref="appearanceButton"
                                    @click="toggleAppearance()"
                                    class="inline-grid place-items-center w-10 h-10 p-0 text-stone-700 dark:text-stone-300 bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none {{ $accentInteractive }} focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                                    aria-label="ظاهر صفحه" title="ظاهر صفحه" aria-expanded="false"
                                    :aria-expanded="String(appearanceOpen)" aria-controls="appearance-panel">
                                    <svg class="w-[19px] h-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                        aria-hidden="true">
                                        <path
                                            d="M12 3a9 9 0 1 0 0 18c1.1 0 1.8-.9 1.8-1.9 0-.5-.2-.9-.5-1.3-.3-.3-.5-.8-.5-1.3 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4C21 6.5 17 3 12 3Z" />
                                        <circle cx="7.5" cy="11" r="1.2" fill="currentColor" stroke="none" />
                                        <circle cx="10.5" cy="7" r="1.2" fill="currentColor" stroke="none" />
                                        <circle cx="15.5" cy="7.5" r="1.2" fill="currentColor" stroke="none" />
                                    </svg>
                                </button>
                                <div id="appearance-panel" x-ref="appearancePanel" style="display: none"
                                    x-show="appearanceOpen"
                                    x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
                                    x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    class="absolute top-[calc(100%+0.5rem)] end-0 z-30 w-[min(18rem,calc(100vw-2rem))] p-4 bg-white dark:bg-stone-900 border {{ $accentBorder }} rounded-xl shadow-2xl origin-top-left">
                                    <fieldset class="m-0 p-0 border-0">
                                        <legend
                                            class="float-none mb-2 text-stone-500 dark:text-stone-400 text-[0.8rem] font-semibold">
                                            حالت</legend>
                                        <div class="grid grid-cols-3 p-[3px] bg-stone-100 dark:bg-stone-800 rounded-full">
                                            @foreach (['light' => 'روشن', 'dark' => 'تیره', 'auto' => 'خودکار'] as $mode => $modeLabel)
                                                <label
                                                    class="py-[0.4rem] text-stone-700 dark:text-stone-300 text-[0.85rem] font-bold text-center rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none has-[:checked]:text-white dark:has-[:checked]:text-stone-950 has-[:checked]:bg-stone-900 dark:has-[:checked]:bg-stone-100 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-stone-900 dark:has-[:focus-visible]:outline-stone-100 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:rounded-md">
                                                    <input class="sr-only" type="radio" name="theme-mode"
                                                        value="{{ $mode }}" x-model="themeMode"
                                                        @change="setThemeMode('{{ $mode }}')">
                                                    {{ $modeLabel }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <fieldset class="m-0 mt-4 p-0 border-0">
                                        <legend
                                            class="float-none mb-2 text-stone-500 dark:text-stone-400 text-[0.8rem] font-semibold">
                                            رنگ اصلی</legend>
                                        <div class="grid grid-cols-5 gap-1">
                                            @foreach ($accentSwatches as $accentKey => [$accentLabel, $swatchBg, $swatchCheckedRing])
                                                <label
                                                    class="group flex flex-col items-center gap-[0.35rem] py-1 text-stone-500 dark:text-stone-400 text-[0.72rem] font-semibold cursor-pointer has-[:checked]:text-stone-900 dark:has-[:checked]:text-stone-100 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-stone-900 dark:has-[:focus-visible]:outline-stone-100 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:rounded-md">
                                                    <input class="sr-only" type="radio" name="theme-accent"
                                                        value="{{ $accentKey }}" x-model="accent"
                                                        @change="setAccent('{{ $accentKey }}')">
                                                    <span
                                                        class="w-[30px] h-[30px] rounded-full {{ $swatchBg }} shadow-[inset_0_-6px_10px_rgb(0_0_0/0.18),inset_0_4px_8px_rgb(255_255_255/0.3)] transition-all duration-200 ease-out motion-reduce:transition-none group-hover:-translate-y-px group-has-[:checked]:ring-2 group-has-[:checked]:ring-offset-2 group-has-[:checked]:ring-offset-white dark:group-has-[:checked]:ring-offset-stone-900 {{ $swatchCheckedRing }}"
                                                        aria-hidden="true"></span>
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

                <div
                    class="relative p-[clamp(1.25rem,4vw,2rem)] max-sm:-mx-1 max-sm:px-[0.9rem] max-sm:py-[1.1rem] bg-linear-to-b from-white to-stone-50 dark:from-stone-900 dark:to-stone-950 border {{ $accentBorder }} rounded-[10px] shadow-[inset_0_0_0_5px_var(--color-white),inset_0_0_0_6px_rgb(120_113_108/0.16),0_24px_48px_-24px_rgb(0_0_0/0.35)] dark:shadow-[inset_0_0_0_5px_var(--color-stone-900),inset_0_0_0_6px_rgb(214_211_209/0.14),0_24px_48px_-24px_rgb(0_0_0/0.75)]">

                    <section aria-labelledby="board-title">
                        <div class="pb-3 mb-2 border-b border-dashed {{ $accentBorder }}">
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
                            <ol class="m-0 p-0 list-none" aria-label="قیمت هر گرم در هر فروشگاه">
                                @foreach ($boardRows as $row)
                                    <li>
                                        <button type="button"
                                            class="group flex items-center gap-3 w-full min-h-[52px] px-3 py-2 max-sm:flex-wrap max-sm:gap-y-[0.1rem] max-sm:px-[0.4rem] text-inherit text-start bg-transparent border-0 rounded-md cursor-pointer disabled:cursor-default transition-colors duration-200 ease-out motion-reduce:transition-none hover:bg-stone-100 dark:hover:bg-stone-800/80 focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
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
                                                class="shrink-0 w-[18px] h-0 border-t-[3px] border-[var(--source-color)] transition-opacity duration-200 ease-out motion-reduce:transition-none group-aria-[pressed=false]:border-dashed group-aria-[pressed=false]:opacity-50"
                                                aria-hidden="true"></span>
                                            <span class="inline-flex items-center gap-2 min-w-0 max-sm:flex-auto">
                                                @if ($row['favicon'])
                                                    <img class="shrink-0 rounded-full bg-white object-contain"
                                                        src="{{ $row['favicon'] }}" alt="" width="22"
                                                        height="22" loading="lazy" onerror="this.remove()">
                                                @endif
                                                <span
                                                    class="text-stone-700 dark:text-stone-300 font-bold whitespace-nowrap transition-opacity duration-200 ease-out motion-reduce:transition-none group-aria-[pressed=false]:opacity-55">{{ $row['label'] }}</span>
                                            </span>
                                            <span
                                                class="flex-auto min-w-4 self-center border-b-2 border-dotted border-stone-200 dark:border-stone-800 translate-y-1 max-sm:hidden"
                                                aria-hidden="true"></span>
                                            @if ($loop->first)
                                                <span
                                                    class="px-[0.55rem] py-[0.1rem] {{ $accentBadge }} text-[0.8rem] font-extrabold whitespace-nowrap rounded-full">ارزان‌ترین</span>
                                            @else
                                                <span
                                                    class="text-stone-500 dark:text-stone-400 text-[0.8rem] whitespace-nowrap max-sm:order-5 max-sm:basis-full max-sm:ps-[calc(18px+0.75rem)]"><bdi
                                                        dir="ltr">+{{ $formatToman($row['price'] - $cheapestRow['price']) }}</bdi></span>
                                            @endif
                                            <span
                                                class="min-w-[7.5ch] {{ $loop->first ? $accentText : 'text-stone-900 dark:text-stone-100' }} text-[1.05rem] font-extrabold text-end tabular-nums transition-opacity duration-200 ease-out motion-reduce:transition-none group-aria-[pressed=false]:opacity-55">{{ $formatToman($row['price']) }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ol>

                            <figure class="mt-[0.8rem] mb-0">
                                <figcaption class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 mb-3">
                                    <span class="text-stone-900 dark:text-stone-100 font-extrabold">روند قیمت امروز</span>
                                    <span class="text-stone-500 dark:text-stone-400 text-[0.8rem]">برای پنهان یا نمایان
                                        کردن
                                        خط هر فروشگاه، روی ردیفش در تابلو بزنید.</span>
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

                    <section class="mt-12 pt-8 border-t border-dashed {{ $accentBorder }}"
                        aria-labelledby="products-title">
                        <h2 id="products-title"
                            class="m-0 mb-4 text-stone-900 dark:text-stone-100 text-[1.2rem] font-extrabold">
                            ارزان‌ترین محصولات طلا</h2>

                        @if (count($groups))
                            <div class="flex flex-wrap gap-2 mb-4" role="group" aria-label="سورس، دسته‌بندی و عیار">
                                @foreach ($productTypes as $type)
                                    @foreach ($type['stores'] as $store)
                                        <button type="button"
                                            class="group inline-flex items-center shrink-0 gap-[0.4rem] min-h-[44px] py-[0.45rem] ps-[0.45rem] pe-[0.95rem] text-stone-700 dark:text-stone-300 text-[0.9rem] font-bold whitespace-nowrap bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-full cursor-pointer transition-colors duration-200 ease-out motion-reduce:transition-none hover:text-[var(--source-color)] hover:border-[var(--source-color)] aria-[pressed=true]:text-white aria-[pressed=true]:bg-[var(--source-color)] aria-[pressed=true]:border-[var(--source-color)] focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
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
                                                    class="text-stone-500 dark:text-stone-400 text-[0.75rem] font-medium group-aria-[pressed=true]:text-white/85">{{ $type['carat'] }}
                                                    · {{ $store['label'] }}</span>
                                            </span>
                                        </button>
                                    @endforeach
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
                                                    class="shrink-0 w-16 h-16 max-sm:w-14 max-sm:h-14 overflow-hidden rounded-md {{ empty($variant['img']) ? 'bg-stone-100 dark:bg-stone-800' : 'bg-white' }} {{ $isBest ? 'ring-2 ' . $accentRing : 'ring-1 ring-stone-200 dark:ring-stone-800' }}">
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
                                                        class="{{ $isBest ? $accentText : 'text-stone-900 dark:text-stone-100' }} text-[1.05rem] font-extrabold whitespace-nowrap tabular-nums"><small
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
                </div>
            </main>

            <aside class="min-w-0 order-3 col-span-1 xl:order-3 xl:col-span-2 xl:pt-3 overflow-hidden"
                aria-label="تبلیغات">
                <div class="w-full [&>div]:w-full [&>div>iframe]:w-full!" id="pos-article-display-124655"
                    data-ad-slot="side-2"></div>
            </aside>
        </div>
    </div>
@endsection
