@extends('layouts.app')

@section('title', $searchTitle . ' — نمودار قیمت و کارکرد | دیوار')

@section('content')
    <script>
        window.__DIVAR_SHOW__ = {
            posts: @json($posts),
        };
    </script>


    <div x-data="divarChart()">
        <header class="pb-3 mb-4 border-b border-dashed border-stone-200 dark:border-stone-800"
            :class="$store.themeClasses.border">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1
                    class="m-0 text-stone-900 dark:text-stone-100 text-[clamp(1rem,2.6vw,1.3rem)] font-extrabold leading-[1.6]">
                    {{ $searchTitle }} — قیمت در برابر کارکرد</h1>
                <a href="{{ route('divar.index') }}"
                    class="inline-flex items-center gap-1.5 min-h-[38px] px-4 text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-full no-underline transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]"
                    :class="$store.themeClasses.interactive">
                    → بازگشت به لیست
                </a>
            </div>
            <p class="m-0 mt-1 text-stone-500 dark:text-stone-400 text-[0.9rem]">
                استخراج‌شده از آگهی‌های دیوار · {{ $scrap->category->trans() }} · شهر {{ $scrap->cityName() }}</p>
            <span
                class="inline-block mt-3 px-3 py-1 rounded-full bg-stone-100 dark:bg-stone-800 text-stone-600 dark:text-stone-300 border border-stone-200 dark:border-stone-700 text-[0.75rem] font-bold">
                {{ count($posts) }} آگهی معتبر · قیمت به میلیون تومان · کارکرد به هزار کیلومتر
            </span>
        </header>

        <section
            class="bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-2xl p-4 sm:p-[1.125rem] my-5"
            :class="$store.themeClasses.border">
            <h2 class="m-0 mb-3 text-stone-900 dark:text-stone-100 text-[1.05rem] font-extrabold">
                نمودار قیمت و کارکرد</h2>

            <div
                class="p-3 px-3.5 mb-3.5 border border-stone-200 dark:border-stone-700 rounded-xl bg-stone-50 dark:bg-stone-800/60">
                <span class="block mb-2 text-stone-900 dark:text-stone-100 text-[13px] font-semibold">انتشار آگهی</span>
                <div class="flex flex-wrap gap-2">
                    <template x-for="(day, index) in days" :key="day.key">
                        <button type="button" @click="toggleDay(index)"
                            class="cursor-pointer select-none border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 text-stone-900 dark:text-stone-100 rounded-full px-3 py-1.5 font-[inherit] text-xs transition-opacity duration-150"
                            :class="day.active ? 'opacity-100' : 'opacity-35'">
                            <span x-text="day.label"></span>
                            <span class="text-[10px] opacity-75 font-medium" x-text="'(' + fa(day.count) + ' آگهی)'"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div
                class="p-3 px-3.5 mb-3.5 border border-stone-200 dark:border-stone-700 rounded-xl bg-stone-50 dark:bg-stone-800/60">
                <span class="block mb-2 text-stone-900 dark:text-stone-100 text-[13px] font-semibold">سال آگهی</span>
                <div class="flex flex-wrap gap-2">
                    <template x-for="(year, index) in years" :key="year.key">
                        <button type="button" @click="toggleYear(index)"
                            class="cursor-pointer select-none border border-stone-200 dark:border-stone-700 bg-white dark:bg-stone-900 text-stone-900 dark:text-stone-100 rounded-full px-3 py-1.5 font-[inherit] text-xs transition-opacity duration-150"
                            :class="year.hidden ? 'opacity-35' : 'opacity-100'">
                            <span class="inline-block w-[9px] h-[9px] rounded-full ml-1.5"
                                :style="`background:${year.color}`"></span>
                            <span x-text="year.label"></span>
                            <span class="text-[10px] opacity-75 font-medium" x-text="'(' + fa(year.count) + ' آگهی)'"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div
                class="p-3 px-3.5 mb-2 border border-stone-200 dark:border-stone-700 rounded-xl bg-stone-50 dark:bg-stone-800/60">
                <div class="flex items-baseline justify-between gap-2.5 mb-1.5">
                    <span class="text-stone-900 dark:text-stone-100 text-[13px] font-semibold">قیمت</span>
                    <span class="text-stone-900 dark:text-stone-100 text-xs font-semibold">
                        <span class="text-[13px] font-bold" x-text="fa(priceMax())"></span>
                        <span class="text-[13px] font-medium text-stone-500 dark:text-stone-400">تا</span>
                        <span class="text-[13px] font-bold" x-text="fa(priceMin())"></span>
                        <span class="text-[13px] font-medium text-stone-500 dark:text-stone-400">میلیون تومان</span>
                    </span>
                </div>
                <div class="relative">
                    <div class="relative h-7" dir="ltr">
                        <div class="absolute top-3 left-0 right-0 h-1 rounded-full bg-stone-200 dark:bg-stone-700">
                        </div>
                        <div class="absolute top-0 bottom-0 rounded-full bg-[var(--accent)]"
                            :style="rangeFillStyle(price)"></div>
                        <input type="range" min="0" :max="price.values.length - 1" step="1"
                            :value="price.minIndex" @input="onPriceMin($event)" :style="minThumbStyle(price)"
                            class="absolute top-0 left-0 w-full h-7 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer" aria-label="حداقل قیمت">
                        <input type="range" min="0" :max="price.values.length - 1" step="1"
                            :value="price.maxIndex" @input="onPriceMax($event)"
                            class="absolute top-0 left-0 w-full h-7 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer z-[2]" aria-label="حداکثر قیمت">
                    </div>
                </div>
            </div>

            <div
                class="p-3 px-3.5 mb-3 border border-stone-200 dark:border-stone-700 rounded-xl bg-stone-50 dark:bg-stone-800/60">
                <div class="flex items-baseline justify-between gap-2.5 mb-1.5">
                    <span class="text-stone-900 dark:text-stone-100 text-[13px] font-semibold">کارکرد</span>
                    <span class="text-stone-900 dark:text-stone-100 text-xs font-semibold">
                        <span class="text-[13px] font-bold" x-text="fa(mileageMax())"></span>
                        <span class="text-[13px] font-medium text-stone-500 dark:text-stone-400">تا</span>
                        <span class="text-[13px] font-bold" x-text="fa(mileageMin())"></span>
                        <span class="text-[13px] font-medium text-stone-500 dark:text-stone-400">هزار کیلومتر</span>
                    </span>
                </div>
                <div class="relative">
                    <div class="relative h-7" dir="ltr">
                        <div class="absolute top-3 left-0 right-0 h-1 rounded-full bg-stone-200 dark:bg-stone-700">
                        </div>
                        <div class="absolute top-0 bottom-0 rounded-full bg-[var(--accent)]"
                            :style="rangeFillStyle(mileage)"></div>
                        <input type="range" min="0" :max="mileage.values.length - 1" step="1"
                            :value="mileage.minIndex" @input="onMileageMin($event)" :style="minThumbStyle(mileage)"
                            class="absolute top-0 left-0 w-full h-7 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer" aria-label="حداقل کارکرد">
                        <input type="range" min="0" :max="mileage.values.length - 1" step="1"
                            :value="mileage.maxIndex" @input="onMileageMax($event)"
                            class="absolute top-0 left-0 w-full h-7 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-4 [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer z-[2]" aria-label="حداکثر کارکرد">
                    </div>
                </div>
            </div>

            <div class="relative h-[420px] sm:h-[520px] mt-3" x-ref="chartBox">
                <canvas x-ref="chart"></canvas>

                <div x-ref="tooltip" x-show="tooltip.visible" x-cloak dir="rtl"
                    class="absolute z-10 pointer-events-none w-[140px] sm:w-[150px] text-right bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-[10px] p-1.5 shadow-[0_18px_40px_rgb(0_0_0/0.25)]"
                    :class="$store.themeClasses.border"
                    :style="`left:${tooltip.left}px;top:${tooltip.top}px`">
                    <template x-if="tooltip.post">
                        <div class="flex flex-col gap-px">
                            <template x-if="tooltip.post.image_url">
                                <img :src="tooltip.post.image_url" alt=""
                                    class="w-full h-[72px] object-cover rounded-md bg-stone-100 dark:bg-stone-800 mb-0.5"
                                    x-on:error="$el.style.display='none'">
                            </template>
                            <div class="text-[11px] font-extrabold leading-[1.35] text-stone-900 dark:text-stone-100"
                                x-text="tooltip.post.title"></div>
                            <div class="text-stone-500 dark:text-stone-400 text-[10px] leading-[1.35]"
                                x-text="tooltip.post.district || 'نامشخص'"></div>
                            <div class="text-stone-500 dark:text-stone-400 text-[10px] leading-[1.35]"
                                x-text="'سال ' + faNoGroup(tooltip.post.year)"></div>
                            <div class="text-stone-500 dark:text-stone-400 text-[10px] leading-[1.35]"
                                x-text="fa(tooltip.post.price) + ' میلیون تومان'"></div>
                            <div class="text-stone-500 dark:text-stone-400 text-[10px] leading-[1.35]"
                                x-text="'کارکرد ' + fa(tooltip.post.mileage / 1000) + ' هزار کیلومتر'"></div>
                            <div class="text-stone-500 dark:text-stone-400 text-[10px] leading-[1.35]"
                                x-text="'انتشار ' + ageLabel(tooltip.post)"></div>
                            <template x-if="isTouch">
                                <a :href="tooltip.post.url" target="_blank" rel="noopener"
                                    class="block mt-1.5 px-2 py-1 rounded-lg bg-[var(--accent)] text-white text-[10px] font-bold text-center no-underline pointer-events-auto cursor-pointer">باز
                                    کردن آگهی</a>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </div>
@endsection
