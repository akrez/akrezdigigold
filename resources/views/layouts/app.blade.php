@spaceless
    <!doctype html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="group/theme font-sans">
    <head>
        @include('layouts._head')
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
        @yield('content')
    </body>

    </html>
@endspaceless
