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

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
