<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>آمار دیوار</title>
    <link rel="shortcut icon" href="/favicon/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon/favicon-16x16.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/js/app.js'])
    @endif
    <style>
        :root { --bg:#0f172a; --panel:#1e293b; --text:#e2e8f0; --muted:#94a3b8; --border:#334155; --accent:#38bdf8; }
        * { box-sizing: border-box; }
        body { margin:0; background:radial-gradient(1200px 600px at 80% -10%, #1e3a5f 0%, var(--bg) 55%); color:var(--text); font-family:"Vazirmatn Variable", Vazirmatn, Tahoma, sans-serif; min-height:100vh; }
        .wrap { max-width:900px; margin:0 auto; padding:32px 18px 60px; }
        h1 { margin:0 0 6px; font-size:24px; }
        p { color:var(--muted); font-size:13px; margin:0 0 22px; }
        .item { display:flex; align-items:center; justify-content:space-between; gap:12px; background:var(--panel); border:1px solid var(--border); border-radius:14px; padding:14px 16px; margin-bottom:10px; text-decoration:none; color:var(--text); transition:.15s; }
        .item:hover { border-color:var(--accent); transform:translateY(-1px); }
        .title { font-weight:800; font-size:15px; }
        .meta { color:var(--muted); font-size:12px; margin-top:4px; line-height:1.9; }
        .pill { font-size:11px; padding:4px 10px; border-radius:999px; background:rgba(56,189,248,.12); color:var(--accent); white-space:nowrap; }
        .empty { color:var(--muted); background:var(--panel); border:1px dashed var(--border); border-radius:14px; padding:24px; text-align:center; }
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; }
        .back { display:inline-flex; align-items:center; gap:6px; padding:7px 14px; border:1px solid var(--border); border-radius:999px; background:var(--panel); color:var(--text); text-decoration:none; font-size:13px; transition:.15s; }
        .back:hover { border-color:var(--accent); color:var(--accent); }
    </style>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <h1>آمار دیوار</h1>
        <a class="back" href="{{ route('home') }}">→ بازگشت به صفحه اصلی</a>
    </div>
    <p>اسکرپ‌های کامل‌شده‌ی دیوار؛ روی هرکدام بزن تا نمودار قیمت و کارکردش باز شود.</p>

    @forelse ($scraps as $scrap)
        <a class="item" href="{{ route('divar.show', $scrap->id) }}">
            <div>
                <div class="title">{{ $scrap->category->trans() }}@if ($scrap->brand_model) · {{ $scrap->brand_model }}@endif</div>
                <div class="meta">
                    دسته‌بندی: {{ $scrap->category->trans() }} ·
                    شهر: {{ $scrap->cityName() }} ·
                    مدل: {{ $scrap->brand_model ?: 'همه' }} ·
                    جزییات ذخیره‌شده: {{ $scrap->ads_detail_saved_at?->format('Y-m-d H:i') }}
                </div>
            </div>
            <span class="pill">{{ $scrap->scrap_key }}</span>
        </a>
    @empty
        <div class="empty">هنوز هیچ اسکرپ کاملی ذخیره نشده است.</div>
    @endforelse
</div>
</body>
</html>
