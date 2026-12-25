@extends('layouts.app')

@section('title', 'آگهی وسایل نقلیه در دیوار')

@section('content')
    <script>
        window.__DIVAR_INDEX__ = {
            scraps: @json($items),
            latestUpdate: @json($latestUpdate),
            latestUpdateIso: @json($latestUpdateIso),
        };
    </script>

    <section aria-labelledby="divar-title" x-data="divarIndex()">
        <div class="pb-3 mb-2 border-b border-dashed border-stone-200 dark:border-stone-800" :class="$store.themeClasses.border">
            <h1 id="divar-title"
                class="m-0 mb-[0.35rem] text-stone-900 dark:text-stone-100 text-[clamp(1rem,2.6vw,1.3rem)] font-extrabold leading-[1.6]">
                آگهی وسایل نقلیه در دیوار
            </h1>
            <p class="m-0 text-stone-500 dark:text-stone-400 text-[0.9rem]">
                آخرین آگهی‌های ثبت‌شده؛ روی هر مورد بزن تا نمودار قیمت و کارکردش را ببینی.</p>
            <template x-if="latestUpdate">
                <p class="inline-flex items-center gap-1.5 mt-2 mb-0 text-stone-500 dark:text-stone-400 text-[0.8rem]">
                    <span class="w-[7px] h-[7px] rounded-full bg-emerald-400 shadow-[0_0_0_3px_rgba(52,211,153,0.18)]"
                        aria-hidden="true"></span>
                    <span>آخرین به‌روزرسانی:</span>
                    <time :datetime="latestUpdateIso" class="text-stone-700 dark:text-stone-300 font-bold"
                        x-text="latestUpdate"></time>
                </p>
            </template>
        </div>

        <template x-if="scraps.length">
            <ol class="m-0 p-0 list-none" aria-label="فهرست آمارهای دیوار">
                <template x-for="scrap in scraps" :key="scrap.id">
                    <li>
                        <a :href="scrap.url"
                            class="group flex items-center gap-3 w-full min-h-[52px] px-3 py-2 max-sm:flex-wrap max-sm:gap-y-[0.1rem] max-sm:px-[0.4rem] text-inherit no-underline bg-transparent border-0 rounded-md transition-colors duration-200 ease-out motion-reduce:transition-none hover:bg-stone-100 dark:hover:bg-stone-800/80 focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                            :style="'--scrap-color: ' + scrap.color">
                            <span class="shrink-0 w-[18px] h-0 border-t-[3px] border-[var(--scrap-color)]" aria-hidden="true"></span>
                            <span class="inline-flex items-center gap-2 min-w-0 max-sm:flex-auto">
                                <span
                                    class="text-stone-500 dark:text-stone-400 text-[0.78rem] font-semibold whitespace-nowrap"
                                    x-text="scrap.category"></span>
                                <span class="text-stone-900 dark:text-stone-100 font-extrabold whitespace-nowrap" dir="auto"
                                    x-text="scrap.brand_model"></span>
                            </span>
                            <span
                                class="flex-auto min-w-4 self-center border-b-2 border-dotted border-stone-200 dark:border-stone-800 translate-y-1 max-sm:hidden"
                                aria-hidden="true"></span>
                            <span class="text-stone-500 dark:text-stone-400 text-[0.8rem] whitespace-nowrap"
                                x-text="scrap.city"></span>
                            <span
                                class="px-[0.55rem] py-[0.1rem] bg-stone-100 dark:bg-stone-800 text-stone-600 dark:text-stone-300 text-[0.75rem] font-bold whitespace-nowrap rounded-full"><span
                                    x-text="scrap.ads_count"></span> آگهی</span>
                            <span
                                class="min-w-[9.5ch] text-stone-900 dark:text-stone-100 text-[0.95rem] font-extrabold text-end tabular-nums max-sm:order-5 max-sm:basis-full max-sm:ps-[calc(18px+0.75rem)]"
                                x-text="scrap.updated_at"></span>
                            <svg class="shrink-0 w-4 h-4 text-stone-400 transition-transform duration-200 ease-out motion-reduce:transition-none group-hover:-translate-x-0.5"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m15 18-6-6 6-6" />
                            </svg>
                        </a>
                    </li>
                </template>
            </ol>
        </template>

        <template x-if="!scraps.length">
            <p
                class="mt-6 mb-0 p-5 text-stone-700 dark:text-stone-300 border border-dashed border-stone-300 dark:border-stone-700 rounded-md">
                هنوز هیچ آمار کاملی از دیوار ذخیره نشده است.</p>
        </template>
    </section>

    <footer class="mt-8 pt-4 text-stone-500 dark:text-stone-400 text-[0.8rem] leading-[1.9]">
        قیمت‌ها و کارکردها از آگهی‌های ثبت‌شده در دیوار خوانده می‌شوند و ممکن است با قیمت لحظه خرید کمی فرق داشته باشند.
    </footer>
@endsection
