@extends('layouts.app')

@section('title', $searchTitle . ' — نمودار قیمت و کارکرد | دیوار')

@section('content')
    <script>
        window.__DIVAR_SHOW__ = {
            posts: @json($posts),
        };
    </script>

    <div x-data="divarChart()">
        <header class="pb-3 mb-3 border-b border-dashed border-stone-200 dark:border-stone-800"
            :class="$store.themeClasses.border">
            <h1
                class="m-0 mb-[0.35rem] text-stone-900 dark:text-stone-100 text-[clamp(1rem,2.6vw,1.3rem)] font-extrabold leading-[1.6]">
                {{ $searchTitle }} — قیمت در برابر کارکرد</h1>
            <p class="m-0 text-stone-500 dark:text-stone-400 text-[0.9rem]">
                استخراج‌شده از آگهی‌های دیوار · {{ $scrap->category->trans() }} · شهر {{ $scrap->cityName() }}</p>
            <p class="inline-flex items-center gap-1.5 mt-2 mb-0 text-stone-500 dark:text-stone-400 text-[0.8rem]">
                <span class="w-[7px] h-[7px] rounded-full bg-emerald-400 shadow-[0_0_0_3px_rgba(52,211,153,0.18)]"
                    aria-hidden="true"></span>
                <span>{{ count($posts) }} آگهی معتبر</span>
            </p>
        </header>

        <figure class="m-0">
            <figcaption class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 mb-3">
                <span class="text-stone-900 dark:text-stone-100 font-extrabold">نمودار قیمت و کارکرد</span>
            </figcaption>

            <div class="flex flex-col gap-3 mb-4">
                <div class="p-2.5 rounded-lg border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900/60"
                    :class="$store.themeClasses.border">
                    <span class="block mb-1.5 text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">انتشار
                        آگهی</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(day, index) in days" :key="day.key">
                            <button type="button" @click="toggleDay(index)"
                                class="inline-flex items-center gap-1 cursor-pointer select-none border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900 text-stone-700 dark:text-stone-300 rounded-full px-2.5 py-1 text-[0.72rem] font-bold transition-opacity duration-150 hover:border-stone-300 dark:hover:border-stone-700"
                                :class="day.active ? 'opacity-100' : 'opacity-35'">
                                <span x-text="day.label"></span>
                                <span class="text-[0.65rem] opacity-70 font-medium"
                                    x-text="'(' + fa(day.count) + ' آگهی)'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="p-2.5 rounded-lg border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900/60"
                    :class="$store.themeClasses.border">
                    <span class="block mb-1.5 text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">سال
                        آگهی</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(year, index) in years" :key="year.key">
                            <button type="button" @click="toggleYear(index)"
                                class="inline-flex items-center gap-1 cursor-pointer select-none border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900 text-stone-700 dark:text-stone-300 rounded-full px-2.5 py-1 text-[0.72rem] font-bold transition-opacity duration-150 hover:border-stone-300 dark:hover:border-stone-700"
                                :class="year.hidden ? 'opacity-35' : 'opacity-100'">
                                <span class="inline-block w-[7px] h-[7px] rounded-full"
                                    :style="`background:${year.color}`"></span>
                                <span x-text="year.label"></span>
                                <span class="text-[0.65rem] opacity-70 font-medium"
                                    x-text="'(' + fa(year.count) + ' آگهی)'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="p-2.5 rounded-lg border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900/60"
                    :class="$store.themeClasses.border">
                    <div class="flex items-baseline justify-between gap-2.5 mb-1">
                        <span class="text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">قیمت</span>
                        <span
                            class="inline-flex items-baseline gap-1 text-stone-900 dark:text-stone-100 text-[0.78rem] font-semibold">
                            <span class="text-[0.8rem] font-bold" x-text="fa(priceMax())"></span>
                            <span class="text-stone-500 dark:text-stone-400 font-medium">تا</span>
                            <span class="text-[0.8rem] font-bold" x-text="fa(priceMin())"></span>
                            <span class="text-stone-500 dark:text-stone-400 font-medium">میلیون&nbsp;تومان</span>
                        </span>
                    </div>
                    <div class="relative h-5" dir="ltr">
                        <div class="absolute top-2 left-0 right-0 h-1 rounded-full bg-stone-200 dark:bg-stone-800">
                            <div class="absolute inset-y-0 rounded-full bg-[var(--accent)]"
                                :style="rangeFillStyle(price)"></div>
                        </div>
                        <input type="range" min="0" :max="price.values.length - 1" step="1"
                            :value="price.minIndex" @input="onPriceMin($event)" :style="minThumbStyle(price)"
                            class="absolute top-0 left-0 w-full h-5 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-3.5 [&::-webkit-slider-thumb]:h-3.5 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer"
                            aria-label="حداقل قیمت">
                        <input type="range" min="0" :max="price.values.length - 1" step="1"
                            :value="price.maxIndex" @input="onPriceMax($event)"
                            class="absolute top-0 left-0 w-full h-5 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-3.5 [&::-webkit-slider-thumb]:h-3.5 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer z-[2]"
                            aria-label="حداکثر قیمت">
                    </div>
                </div>

                <div class="p-2.5 rounded-lg border border-stone-200 dark:border-stone-800 bg-white dark:bg-stone-900/60"
                    :class="$store.themeClasses.border">
                    <div class="flex items-baseline justify-between gap-2.5 mb-1">
                        <span class="text-stone-700 dark:text-stone-300 text-[0.8rem] font-bold">کارکرد</span>
                        <span
                            class="inline-flex items-baseline gap-1 text-stone-900 dark:text-stone-100 text-[0.78rem] font-semibold">
                            <span class="text-[0.8rem] font-bold" x-text="fa(mileageMax())"></span>
                            <span class="text-stone-500 dark:text-stone-400 font-medium">تا</span>
                            <span class="text-[0.8rem] font-bold" x-text="fa(mileageMin())"></span>
                            <span class="text-stone-500 dark:text-stone-400 font-medium">هزار&nbsp;کیلومتر</span>
                        </span>
                    </div>
                    <div class="relative h-5" dir="ltr">
                        <div class="absolute top-2 left-0 right-0 h-1 rounded-full bg-stone-200 dark:bg-stone-800">
                            <div class="absolute inset-y-0 rounded-full bg-[var(--accent)]"
                                :style="rangeFillStyle(mileage)"></div>
                        </div>
                        <input type="range" min="0" :max="mileage.values.length - 1" step="1"
                            :value="mileage.minIndex" @input="onMileageMin($event)" :style="minThumbStyle(mileage)"
                            class="absolute top-0 left-0 w-full h-5 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-3.5 [&::-webkit-slider-thumb]:h-3.5 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer"
                            aria-label="حداقل کارکرد">
                        <input type="range" min="0" :max="mileage.values.length - 1" step="1"
                            :value="mileage.maxIndex" @input="onMileageMax($event)"
                            class="absolute top-0 left-0 w-full h-5 m-0 p-0 bg-transparent pointer-events-none appearance-none [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent [&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-3.5 [&::-webkit-slider-thumb]:h-3.5 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-[var(--accent)] [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:border-white dark:[&::-webkit-slider-thumb]:border-stone-900 [&::-webkit-slider-thumb]:cursor-pointer [&::-webkit-slider-thumb]:shadow-[0_0_0_1px_var(--accent)] [&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:w-3.5 [&::-moz-range-thumb]:h-3.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-[var(--accent)] [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:border-white dark:[&::-moz-range-thumb]:border-stone-900 [&::-moz-range-thumb]:cursor-pointer z-[2]"
                            aria-label="حداکثر کارکرد">
                    </div>
                </div>
            </div>

            <div class="relative h-[420px] sm:h-[520px] p-2 rounded-xl bg-white dark:bg-stone-950 border border-stone-200 dark:border-stone-800"
                :class="$store.themeClasses.border" x-ref="chartBox">
                <canvas x-ref="chart" role="img" aria-label="نمودار قیمت در برابر کارکرد"></canvas>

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
        </figure>
    </div>
@endsection
