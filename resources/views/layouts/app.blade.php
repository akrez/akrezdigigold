@spaceless
    <!doctype html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts._head')
        @yield('POS_HEAD')
    </head>
    <body dir="rtl">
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
