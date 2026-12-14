<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<meta name="csrf-token" content="{{ csrf_token() }}">

<link rel="shortcut icon" href="/favicon/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon/favicon-16x16.png">
<link rel="icon" type="image/png" sizes="192x192" href="/favicon/android-chrome-192x192.png">
<link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">

<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="اکرز دیجی گلد">

@php
    $pageTitle = trim($__env->yieldContent('title')) ?: config('app.name');
    $pageDescription = trim($__env->yieldContent('meta_description'));
    $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();
    $ogImage = trim($__env->yieldContent('og_image'));
@endphp

<title>{{ $pageTitle }}</title>

@if ($pageDescription !== '')
    <meta name="description" content="{{ $pageDescription }}">
@endif

<meta name="robots" content="@yield('robots', 'index, follow')">
<link rel="canonical" href="{{ $canonicalUrl }}">

<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="اکرز دیجی گلد">
<meta property="og:title" content="{{ $pageTitle }}">
@if ($pageDescription !== '')
    <meta property="og:description" content="{{ $pageDescription }}">
@endif
<meta property="og:url" content="{{ $canonicalUrl }}">
@if ($ogImage !== '')
    <meta property="og:image" content="{{ $ogImage }}">
@endif

<meta name="twitter:card" content="{{ $ogImage !== '' ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $pageTitle }}">
@if ($pageDescription !== '')
    <meta name="twitter:description" content="{{ $pageDescription }}">
@endif
@if ($ogImage !== '')
    <meta name="twitter:image" content="{{ $ogImage }}">
@endif

<meta name="theme-color" content="#c9a227">

@stack('head')

{{-- Apply the saved mode and accent before first paint so the page never flashes defaults. --}}
<script>
    (function () {
        var darkMedia = window.matchMedia('(prefers-color-scheme: dark)');

        function apply(mode, accent) {
            if (['light', 'dark', 'auto'].indexOf(mode) === -1) {
                mode = 'auto';
            }
            if (['gold', 'turquoise', 'ruby', 'emerald', 'lapis'].indexOf(accent) === -1) {
                accent = 'gold';
            }

            var theme = mode === 'auto' ? (darkMedia.matches ? 'dark' : 'light') : mode;
            var root = document.documentElement;
            root.dataset.themeMode = mode;
            root.dataset.accent = accent;
            root.dataset.theme = theme;
            root.style.colorScheme = theme;

            return { mode: mode, accent: accent, theme: theme };
        }

        window.__THEME__ = { apply: apply, darkMedia: darkMedia };

        var mode = null;
        var accent = null;
        try {
            mode = localStorage.getItem('theme');
            accent = localStorage.getItem('accent');
        } catch (e) {}

        apply(mode, accent);
    })();
</script>

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif

<script>
    !function(e,t,n){
        e.yektanetAnalyticsObject=n,
        e[n]=e[n]||function(){e[n].q.push(arguments)},
        e[n].q=e[n].q||[];
        var a=t.getElementsByTagName("head")[0],
            r=new Date,
            c="https://cdn.yektanet.ir/superscript-v2/6GfzhSOp/native-49568/yn_pub.js?v="
                +r.getFullYear().toString()+"0"+r.getMonth()+"0"+r.getDate()+"0"+r.getHours(),
            s=t.createElement("link");
        s.rel="preload",
        s.as="script",
        s.href=c,
        a.appendChild(s);
        var l=t.createElement("script");
        l.async=!0,
        l.src=c,
        a.appendChild(l);
    }(window, document, "yektanet");
</script>
