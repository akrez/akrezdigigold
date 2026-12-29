@spaceless
    <!doctype html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="group/theme font-sans">
    <head>
        @include('layouts._head')
        <style>
            :root {
                --panel: light-dark(#ffffff, #1c1917);
                --panel-2: light-dark(#f5f5f4, #292524);
                --text: light-dark(#1c1917, #f5f5f4);
                --muted: light-dark(#78716c, #a8a29e);
                --accent: light-dark(#0284c7, #38bdf8);
                --border: light-dark(#e7e5e4, #44403c);
            }
        </style>
        @yield('POS_HEAD')
    </head>
    <body dir="rtl" class="min-h-screen font-sans text-stone-700 dark:text-stone-300 bg-stone-100 dark:bg-stone-950 bg-linear-to-b group-data-[accent=gold]/theme:from-amber-500/10 group-data-[accent=turquoise]/theme:from-teal-500/10 group-data-[accent=ruby]/theme:from-rose-500/10 group-data-[accent=emerald]/theme:from-emerald-500/10 group-data-[accent=lapis]/theme:from-blue-500/10 via-stone-100 to-stone-100 dark:via-stone-950 dark:to-stone-950 bg-fixed antialiased [-webkit-tap-highlight-color:transparent] transition-colors duration-300 ease-out motion-reduce:transition-none selection:bg-stone-900 selection:text-stone-50 dark:selection:bg-stone-100 dark:selection:text-stone-950">
        <!--
        THESIS: The page is the lit price board in a bazaar gold-shop window; the cheapest gram leads and every store is one line on the board. Refuses the white card-grid price dashboard.
        OWN-WORLD: Maroon-black velvet ground, brass double-rule frame and dotted leaders, warm lit numerals; store colors only as small line swatches; brass reserved for "cheapest".
        STORY: A buyer sees today's cheapest 18k gram and who sells it, compares stores on the board and chart, filters products by type and store, taps through to buy.
        FIRST VIEWPORT: Brand bar with freshness time; framed board with the lead price at display size, then store rows sorted cheapest-first; chart directly under.
        FORM: Jeweler's window price board, user's choice (pick card) over assigned candidate 6; seed c3eb7a8d.
        FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, and DESIGN.md
        -->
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
                    class="relative px-[clamp(1.25rem,4vw,2rem)] py-[clamp(0.625rem,2vw,1rem)] max-sm:-mx-1 max-sm:px-[0.9rem] max-sm:py-[1.1rem] bg-linear-to-b from-white to-stone-50 dark:from-stone-900 dark:to-stone-950 border border-stone-200 dark:border-stone-800 rounded-[10px] shadow-[inset_0_0_0_5px_var(--color-white),inset_0_0_0_6px_rgb(120_113_108/0.16),0_24px_48px_-24px_rgb(0_0_0/0.35)] dark:shadow-[inset_0_0_0_5px_var(--color-stone-900),inset_0_0_0_6px_rgb(214_211_209/0.14),0_24px_48px_-24px_rgb(0_0_0/0.75)]" :class="$store.themeClasses.border">

                    <header class="mb-4 flex flex-col gap-3 border-b border-stone-200/80 pb-3 dark:border-stone-800 sm:flex-row sm:items-center sm:justify-between">
                        <a class="inline-flex shrink-0 items-center gap-2.5 self-start whitespace-nowrap rounded-lg text-xl font-extrabold text-stone-900 no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 dark:text-stone-100 dark:focus-visible:outline-stone-100 sm:self-auto"
                            href="{{ url('/') }}">
                            <img src="/favicon/favicon-32x32.png" alt="" width="28" height="28">
                            <span>اکرز دیجی گلد</span>
                        </a>
                        <div class="relative flex min-w-0 items-center gap-2">
                            <a href="{{ route('divar.index') }}"
                                class="inline-flex min-h-11 min-w-0 flex-1 items-center justify-center gap-1.5 rounded-lg border border-stone-200 bg-white px-2 py-1 text-center text-[0.85rem] leading-tight font-bold text-stone-700 no-underline transition-colors hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 motion-reduce:transition-none dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800 dark:focus-visible:outline-stone-100 sm:flex-none sm:px-3"
                                :class="$store.themeClasses.interactive">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 11 1.5-4.5A2 2 0 0 1 8.4 5h7.2a2 2 0 0 1 1.9 1.5L19 11M5 17v2m14-2v2M7.5 14h.01m8.99 0h.01" />
                                    <rect x="3" y="11" width="18" height="6" rx="2" />
                                </svg>
                                <span>آگهی‌های دیوار</span>
                            </a>
                            <div class="flex shrink-0 items-center gap-2">
                                <div class="flex" @click.outside="closeAppearance()"
                                    @keydown.escape.window="closeAppearance(true)">
                                    <button type="button" id="appearance-button" x-ref="appearanceButton"
                                        @click="toggleAppearance()"
                                        class="inline-grid size-11 cursor-pointer place-items-center rounded-lg border border-stone-200 bg-white text-stone-700 transition-colors hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 motion-reduce:transition-none aria-expanded:bg-stone-100 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800 dark:focus-visible:outline-stone-100 dark:aria-expanded:bg-stone-800"
                                        :class="$store.themeClasses.interactive"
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
                                        class="absolute top-full end-0 z-30 mt-2 w-[min(18rem,calc(100vw-3rem))] p-4 bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-xl shadow-2xl origin-top-left" :class="$store.themeClasses.border">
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
                                                <template x-for="swatch in $store.themeClasses.swatches" :key="swatch.key">
                                                    <label
                                                        class="group flex flex-col items-center gap-[0.35rem] py-1 text-stone-500 dark:text-stone-400 text-[0.72rem] font-semibold cursor-pointer has-[:checked]:text-stone-900 dark:has-[:checked]:text-stone-100 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-stone-900 dark:has-[:focus-visible]:outline-stone-100 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:rounded-md">
                                                        <input class="sr-only" type="radio" name="theme-accent"
                                                            :value="swatch.key" x-model="accent"
                                                            @change="setAccent(swatch.key)">
                                                        <span
                                                            class="w-[30px] h-[30px] rounded-full shadow-[inset_0_-6px_10px_rgb(0_0_0/0.18),inset_0_4px_8px_rgb(255_255_255/0.3)] transition-all duration-200 ease-out motion-reduce:transition-none group-hover:-translate-y-px group-has-[:checked]:ring-2 group-has-[:checked]:ring-offset-2 group-has-[:checked]:ring-offset-white dark:group-has-[:checked]:ring-offset-stone-900"
                                                            :class="[swatch.bg, swatch.checkedRing]" aria-hidden="true"></span>
                                                        <span x-text="swatch.label"></span>
                                                    </label>
                                                </template>
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>
                                <div class="flex items-center" x-data="authMenu()">
                                    <template x-if="token">
                                        <div class="flex" @click.outside="closeProfile()"
                                            @keydown.escape.window="closeProfile(true)">
                                            <button type="button" x-ref="profileButton" @click="toggleProfile()"
                                                class="inline-flex h-11 cursor-pointer items-center gap-1.5 rounded-lg border border-stone-200 bg-white ps-1.5 pe-2.5 text-[0.85rem] font-bold text-stone-700 transition-colors hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 motion-reduce:transition-none aria-expanded:bg-stone-100 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800 dark:focus-visible:outline-stone-100 dark:aria-expanded:bg-stone-800 sm:gap-2 sm:pe-3"
                                                :class="$store.themeClasses.interactive"
                                                aria-label="حساب کاربری" aria-expanded="false"
                                                :aria-expanded="String(profileOpen)" aria-controls="profile-panel">
                                                <span class="inline-grid size-7 shrink-0 place-items-center rounded-md bg-amber-100 text-[0.8rem] font-extrabold text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                                                    aria-hidden="true" x-text="initial"></span>
                                                <bdi class="max-w-10 truncate min-[360px]:max-w-14 sm:max-w-28" x-text="displayName"></bdi>
                                            </button>

                                            <div id="profile-panel" x-ref="profilePanel" x-cloak x-show="profileOpen"
                                                x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
                                                x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
                                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                class="absolute top-full end-0 z-30 mt-2 w-[min(16rem,calc(100vw-3rem))] p-4 bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-xl shadow-2xl origin-top-left" :class="$store.themeClasses.border">
                                                <div
                                                    class="flex flex-col gap-0.5 pb-3 mb-3 border-b border-dashed border-stone-200 dark:border-stone-800" :class="$store.themeClasses.border">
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
                                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-amber-700 px-3 text-[0.85rem] font-bold whitespace-nowrap text-white transition-colors hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-900 motion-reduce:transition-none dark:bg-amber-400 dark:text-stone-950 dark:hover:bg-amber-300 dark:focus-visible:outline-stone-100 sm:px-4">
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="8" r="3.5" />
                                                <path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1" />
                                            </svg>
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

                                            <div class="relative w-full max-w-[26rem] p-6 sm:p-7 bg-white dark:bg-stone-900 border border-stone-200 dark:border-stone-800 rounded-[10px] shadow-2xl" :class="$store.themeClasses.border"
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
                                                            <input :class="$store.themeClasses.input" type="email" dir="ltr"
                                                                required autocomplete="email" inputmode="email"
                                                                placeholder="you@example.com" x-model="form.email"
                                                                x-ref="emailInput" :disabled="busy" autofocus>
                                                        </label>

                                                        <template x-if="error">
                                                            <p class="m-0 text-rose-600 dark:text-rose-400 text-[0.82rem] leading-[1.8]"
                                                                x-text="error" role="alert"></p>
                                                        </template>

                                                        <button :class="$store.themeClasses.button" type="submit"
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
                                                            <input :class="$store.themeClasses.input" class="text-center text-[1.4rem] font-extrabold tracking-[0.5em]"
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

                                                        <button :class="$store.themeClasses.button" type="submit"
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
                                </div>
                            </div>
                    </header>
                    @yield('content')
                </div>
            </main>

            <aside class="min-w-0 order-3 col-span-1 xl:order-3 xl:col-span-2 xl:pt-3 overflow-hidden"
                aria-label="تبلیغات">
                <div class="w-full [&>div]:w-full [&>div>iframe]:w-full!" id="pos-article-display-124655"
                    data-ad-slot="side-2"></div>
            </aside>
        </div>
    </div>
    </body>

    </html>
@endspaceless
