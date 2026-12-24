<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $searchTitle }} — نمودار قیمت و کارکرد | دیوار</title>
    <link rel="shortcut icon" href="/favicon/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon/favicon-16x16.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/js/app.js'])
    @endif
    <style>
        :root {
            --bg: #0f172a;
            --panel: #1e293b;
            --panel-2: #273449;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --good: #22c55e;
            --border: #334155;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: radial-gradient(1200px 600px at 80% -10%, #1e3a5f 0%, var(--bg) 55%);
            color: var(--text);
            font-family: "Vazirmatn Variable", Vazirmatn, Tahoma, sans-serif;
            min-height: 100vh;
        }
        .wrap { max-width: 1180px; margin: 0 auto; padding: 28px 18px 60px; }
        header h1 { margin: 0 0 6px; font-size: 26px; font-weight: 800; }
        header p { margin: 0; color: var(--muted); font-size: 14px; }
        .badge {
            display: inline-block; margin-top: 12px; padding: 5px 12px; border-radius: 999px;
            background: rgba(56,189,248,.12); color: var(--accent); font-size: 12px;
            border: 1px solid rgba(56,189,248,.3);
        }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: 16px; padding: 18px; margin: 22px 0 20px; }
        .card h2 { margin: 0 0 4px; font-size: 17px; }
        .card .hint { color: var(--muted); font-size: 12px; margin: 0 0 14px; }
        .chart-box { position: relative; height: 520px; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
        .chip {
            cursor: pointer; user-select: none; border: 1px solid var(--border); background: var(--panel-2);
            color: var(--text); border-radius: 999px; padding: 6px 12px; font-family: inherit; font-size: 12px;
            transition: .15s;
        }
        .chip.off { opacity: .35; }
        .chip .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-left: 6px; }
        .filter-row {
            display: flex; flex-direction: column; align-items: stretch; gap: 8px;
            margin-bottom: 12px; padding: 10px 14px; border: 1px solid var(--border);
            border-radius: 12px; background: var(--panel-2); color: var(--muted); font-size: 13px;
        }
        .filter-row .filter-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .filter-row .filter-title { font-size: 12px; }
        .filter-row .filter-values { color: var(--text); font-size: 12px; }
        .filter-row .filter-values b { color: var(--accent); font-weight: 700; }
        .dual-range { position: relative; height: 28px; direction: rtl; }
        .dual-range .range-track {
            position: absolute; top: 12px; left: 0; right: 0; height: 4px;
            border-radius: 999px; background: var(--border);
        }
        .dual-range .range-fill {
            position: absolute; top: 0; bottom: 0; border-radius: 999px; background: var(--accent);
        }
        .dual-range input[type="range"] {
            position: absolute; top: 0; left: 0; width: 100%; height: 28px; margin: 0;
            background: transparent; pointer-events: none; -webkit-appearance: none; appearance: none;
        }
        .dual-range input[type="range"]::-webkit-slider-thumb {
            pointer-events: auto; -webkit-appearance: none; appearance: none;
            width: 16px; height: 16px; border-radius: 50%; background: var(--accent);
            border: 2px solid #0b1220; cursor: pointer; box-shadow: 0 0 0 1px var(--accent);
        }
        .dual-range input[type="range"]::-moz-range-thumb {
            pointer-events: auto; width: 14px; height: 14px; border-radius: 50%;
            background: var(--accent); border: 2px solid #0b1220; cursor: pointer;
        }
        .dual-range input[type="range"]::-webkit-slider-runnable-track { background: transparent; }
        .dual-range input[type="range"]::-moz-range-track { background: transparent; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .back {
            display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
            border: 1px solid var(--border); border-radius: 999px; background: var(--panel);
            color: var(--text); text-decoration: none; font-size: 13px; transition: .15s;
        }
        .back:hover { border-color: var(--accent); color: var(--accent); }
        .chart-tooltip {
            position: absolute; z-index: 10; pointer-events: none; width: 150px;
            background: #0b1220; border: 1px solid #334155; border-radius: 10px;
            padding: 7px; box-shadow: 0 18px 40px rgb(0 0 0 / .45);
        }
        .chart-tooltip[hidden] { display: none; }
        .tt-card { display: flex; flex-direction: column; gap: 3px; }
        .tt-card img { width: 100%; height: 72px; object-fit: cover; border-radius: 6px; background: #1e293b; margin-bottom: 2px; }
        .tt-title { font-size: 11px; font-weight: 800; line-height: 1.5; color: var(--text); }
        .tt-meta { color: var(--muted); font-size: 10px; line-height: 1.5; }
        @media (max-width: 640px) {
            .chart-box { height: 420px; }
            .chart-tooltip { width: 140px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <div class="topbar">
            <h1>{{ $searchTitle }} — قیمت در برابر کارکرد</h1>
            <a class="back" href="{{ route('divar.index') }}">→ بازگشت به لیست</a>
        </div>
        <p>استخراج‌شده از آگهی‌های دیوار · {{ $scrap->category->trans() }} · شهر {{ $scrap->cityName() }}</p>
        <span class="badge">{{ count($posts) }} آگهی معتبر · قیمت به میلیون تومان · کارکرد به هزار کیلومتر</span>
    </header>

    <section class="card">
        <h2>نمودار قیمت و کارکرد</h2>
        <p class="hint">عدد داخل هر نقطه تعداد روزهای گذشته از انتشار آگهی است (؟ = نامشخص). روی عدد کلیک کن تا آگهی باز شود.</p>
        <div class="filter-row">
            <div class="filter-head">
                <span class="filter-title">فیلتر روزهای گذشته:</span>
                <span class="filter-values" id="ageValues"></span>
            </div>
            <div class="dual-range">
                <div class="range-track"><div class="range-fill" id="ageFill"></div></div>
                <input type="range" id="ageMinRange" min="0" max="0" value="0" aria-label="حداقل روز">
                <input type="range" id="ageMaxRange" min="0" max="0" value="0" aria-label="حداکثر روز">
            </div>
        </div>
        <div class="filter-row">
            <div class="filter-head">
                <span class="filter-title">فیلتر قیمت:</span>
                <span class="filter-values" id="priceValues"></span>
            </div>
            <div class="dual-range">
                <div class="range-track"><div class="range-fill" id="priceFill"></div></div>
                <input type="range" id="priceMinRange" min="0" max="0" value="0" step="1" aria-label="حداقل قیمت">
                <input type="range" id="priceMaxRange" min="0" max="0" value="0" step="1" aria-label="حداکثر قیمت">
            </div>
        </div>
        <div class="toolbar" id="legend"></div>
        <div class="chart-box">
            <canvas id="chart"></canvas>
            <div id="chartTooltip" class="chart-tooltip" hidden></div>
        </div>
    </section>
</div>

<script type="module">
const posts = @json($posts);

const faDigits = '۰۱۲۳۴۵۶۷۸۹';
const faToEn = value => String(value).replace(/[۰-۹]/g, d => faDigits.indexOf(d));
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
}[char]));

function daysSince(publishedAt) {
    if (!publishedAt) return null;

    const timestamp = Date.parse(publishedAt);
    if (Number.isNaN(timestamp)) return null;

    return Math.max(0, Math.floor((Date.now() - timestamp) / 86400000));
}

posts.forEach(p => { p.days = daysSince(p.published_at); });

const knownDays = posts.map(p => p.days).filter(d => d !== null && d !== undefined);
const ageMaxDay = knownDays.length ? Math.max(...knownDays) : 0;

const priceFloor = Math.floor(Math.min(...posts.map(p => p.price)));
const priceCeil = Math.max(priceFloor + 1, Math.ceil(Math.max(...posts.map(p => p.price))));

let ageMin = 0;
let ageMax = ageMaxDay;
let priceMin = priceFloor;
let priceMax = priceCeil;

const passesFilters = p => {
    const ageOk = (ageMin === 0 && ageMax === ageMaxDay)
        ? true
        : (p.days !== null && p.days !== undefined && p.days >= ageMin && p.days <= ageMax);

    return ageOk && p.price >= priceMin && p.price <= priceMax;
};

const years = [...new Set(posts.map(p => p.year))].sort((a, b) => a - b);
const groups = years.map((year, i) => ({
    key: String(year),
    label: String(year),
    color: `hsl(${Math.round((i * 360) / Math.max(years.length, 1))}, 70%, 60%)`,
    test: p => p.year === year,
}));

const byToken = Object.fromEntries(posts.map(p => [p.token, p]));
const hidden = new Set();

const datasets = groups.map(g => ({
    label: g.label,
    data: posts.filter(g.test).map(p => ({ x: p.mileage / 1000, y: p.price, token: p.token })),
    backgroundColor: g.color,
    borderColor: g.color,
    pointRadius: 0,
    pointHoverRadius: 8,
    pointHoverBorderWidth: 2,
    pointHoverBorderColor: g.color,
    pointHoverBackgroundColor: 'rgba(15,23,42,.9)',
    pointHitRadius: 14,
    clip: false,
}));

// Rebuild every dataset's points from the current filters.
function rebuildData() {
    datasets.forEach((dataset, i) => {
        dataset.data = posts
            .filter(groups[i].test)
            .filter(passesFilters)
            .map(p => ({ x: p.mileage / 1000, y: p.price, token: p.token }));
    });
}

// Draw the elapsed-days number in place of each point, using the dataset color.
const dayLabels = {
    id: 'dayLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (!chart.isDatasetVisible(datasetIndex)) return;

            chart.getDatasetMeta(datasetIndex).data.forEach((element, index) => {
                const raw = dataset.data[index];
                const post = raw && byToken[raw.token];
                if (!post) return;

                const { x, y } = element.getProps(['x', 'y'], true);
                const label = post.days === null || post.days === undefined
                    ? '؟'
                    : post.days.toLocaleString('fa-IR');

                ctx.save();
                ctx.font = '700 11px "Vazirmatn Variable", Tahoma, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.lineWidth = 3;
                ctx.strokeStyle = 'rgba(15,23,42,.85)';
                ctx.strokeText(label, x, y);
                ctx.fillStyle = dataset.backgroundColor;
                ctx.fillText(label, x, y);
                ctx.restore();
            });
        });
    },
};

const xValues = posts.map(p => p.mileage / 1000);
const yValues = posts.map(p => p.price);

let xMin = Math.floor(Math.min(...xValues));
let xMax = Math.ceil(Math.max(...xValues));
let yMin = Math.floor(Math.min(...yValues));
let yMax = Math.ceil(Math.max(...yValues));

if (xMin === xMax) { xMin -= 1; xMax += 1; }
if (yMin === yMax) { yMin -= 1; yMax += 1; }

const tooltipEl = document.getElementById('chartTooltip');

function externalTooltip(context) {
    const { chart, tooltip } = context;

    if (tooltip.opacity === 0) {
        tooltipEl.hidden = true;
        return;
    }

    const raw = tooltip.dataPoints?.[0]?.raw;
    const p = raw ? byToken[raw.token] : null;

    if (!p) {
        tooltipEl.hidden = true;
        return;
    }

    const age = p.days === null || p.days === undefined
        ? 'نامشخص'
        : (p.days === 0 ? 'امروز' : `${p.days.toLocaleString('fa-IR')} روز پیش`);

    tooltipEl.innerHTML = `
        <div class="tt-card">
            ${p.image_url ? `<img src="${escapeHtml(p.image_url)}" alt="" onerror="this.style.display='none'">` : ''}
            <div class="tt-title">${escapeHtml(p.title)}</div>
            <div class="tt-meta">محله: ${escapeHtml(p.district || 'نامشخص')}</div>
            <div class="tt-meta">سال: ${p.year.toLocaleString('fa-IR')}</div>
            <div class="tt-meta">قیمت: ${p.price.toLocaleString('fa-IR')} میلیون تومان</div>
            <div class="tt-meta">کارکرد: ${(p.mileage / 1000).toLocaleString('fa-IR')} هزار کیلومتر</div>
            <div class="tt-meta">انتشار: ${age}</div>
        </div>
    `;
    tooltipEl.hidden = false;

    const box = tooltipEl.parentElement;
    const boxRect = box.getBoundingClientRect();
    const canvasRect = chart.canvas.getBoundingClientRect();
    const anchorX = (canvasRect.left - boxRect.left) + tooltip.caretX;
    const anchorY = (canvasRect.top - boxRect.top) + tooltip.caretY;

    let left = anchorX + 16;
    let top = anchorY - 20;

    if (left + tooltipEl.offsetWidth > box.clientWidth) {
        left = anchorX - tooltipEl.offsetWidth - 16;
    }
    if (top + tooltipEl.offsetHeight > box.clientHeight) {
        top = box.clientHeight - tooltipEl.offsetHeight - 8;
    }
    if (top < 8) top = 8;
    if (left < 8) left = 8;

    tooltipEl.style.left = `${left}px`;
    tooltipEl.style.top = `${top}px`;
}

Chart.defaults.font.family = '"Vazirmatn Variable", Tahoma, sans-serif';

const ctx = document.getElementById('chart').getContext('2d');
const chart = new Chart(ctx, {
    type: 'scatter',
    data: { datasets },
    plugins: [dayLabels],
    options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 500 },
        layout: { padding: 10 },
        scales: {
            x: {
                title: { display: true, text: 'کارکرد (هزار کیلومتر)', color: '#94a3b8', font: { family: '"Vazirmatn Variable", Tahoma, sans-serif', size: 13 } },
                grid: { color: 'rgba(148,163,184,.12)' },
                ticks: { color: '#94a3b8', callback: v => v.toLocaleString('fa-IR') },
                min: xMin,
                max: xMax,
            },
            y: {
                title: { display: true, text: 'قیمت (میلیون تومان)', color: '#94a3b8', font: { family: '"Vazirmatn Variable", Tahoma, sans-serif', size: 13 } },
                grid: { color: 'rgba(148,163,184,.12)' },
                ticks: { color: '#94a3b8', callback: v => v.toLocaleString('fa-IR') },
                min: yMin,
                max: yMax,
            },
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                enabled: false,
                external: externalTooltip,
            },
        },
        onClick: (evt, elements) => {
            if (!elements.length) return;
            const raw = chart.data.datasets[elements[0].datasetIndex].data[elements[0].index];
            const p = byToken[raw.token];
            if (p) window.open(p.url, '_blank', 'noopener');
        },
    },
});

// Recompute the axes range from the currently visible ads only.
function updateAxes() {
    const visibleX = [];
    const visibleY = [];

    datasets.forEach((dataset, index) => {
        if (!chart.isDatasetVisible(index)) return;
        dataset.data.forEach(point => {
            visibleX.push(point.x);
            visibleY.push(point.y);
        });
    });

    if (!visibleX.length) return;

    let xMin = Math.floor(Math.min(...visibleX));
    let xMax = Math.ceil(Math.max(...visibleX));
    let yMin = Math.floor(Math.min(...visibleY));
    let yMax = Math.ceil(Math.max(...visibleY));

    if (xMin === xMax) { xMin -= 1; xMax += 1; }
    if (yMin === yMax) { yMin -= 1; yMax += 1; }

    chart.options.scales.x.min = xMin;
    chart.options.scales.x.max = xMax;
    chart.options.scales.y.min = yMin;
    chart.options.scales.y.max = yMax;
}

const legend = document.getElementById('legend');
const legendButtons = [];
groups.forEach((g, i) => {
    const btn = document.createElement('button');
    btn.className = 'chip';
    btn.innerHTML = `<span class="dot" style="background:${g.color}"></span>${g.label} <span class="count">(${datasets[i].data.length.toLocaleString('fa-IR')})</span>`;
    btn.onclick = () => {
        if (hidden.has(g.key)) { hidden.delete(g.key); btn.classList.remove('off'); }
        else { hidden.add(g.key); btn.classList.add('off'); }
        chart.setDatasetVisibility(i, !hidden.has(g.key));
        updateAxes();
        chart.update();
    };
    legend.appendChild(btn);
    legendButtons.push(btn);
});

function updateLegendCounts() {
    legendButtons.forEach((btn, i) => {
        btn.querySelector('.count').textContent = `(${datasets[i].data.length.toLocaleString('fa-IR')})`;
    });
}

function setupDualRange({ minEl, maxEl, fillEl, valuesEl, min, max, step, format, onChange }) {
    minEl.min = maxEl.min = min;
    minEl.max = maxEl.max = max;
    minEl.step = maxEl.step = step;
    minEl.value = min;
    maxEl.value = max;

    function render() {
        let lo = Number(minEl.value);
        let hi = Number(maxEl.value);

        if (lo > hi) {
            if (document.activeElement === minEl) {
                hi = lo;
                maxEl.value = hi;
            } else {
                lo = hi;
                minEl.value = lo;
            }
        }

        const span = (max - min) || 1;
        fillEl.style.left = `${((max - hi) / span) * 100}%`;
        fillEl.style.width = `${((hi - lo) / span) * 100}%`;
        valuesEl.innerHTML = format(lo, hi);

        minEl.style.zIndex = lo >= max - step ? 5 : 1;
        maxEl.style.zIndex = 2;

        onChange(lo, hi);
    }

    minEl.addEventListener('input', render);
    maxEl.addEventListener('input', render);
    render();
}

function applyFilters() {
    rebuildData();
    updateLegendCounts();
    updateAxes();
    chart.update();
}

setupDualRange({
    minEl: document.getElementById('ageMinRange'),
    maxEl: document.getElementById('ageMaxRange'),
    fillEl: document.getElementById('ageFill'),
    valuesEl: document.getElementById('ageValues'),
    min: 0,
    max: ageMaxDay,
    step: 1,
    format: (lo, hi) => `از <b>${hi.toLocaleString('fa-IR')}</b> تا <b>${lo.toLocaleString('fa-IR')}</b> روز`,
    onChange: (lo, hi) => {
        ageMin = lo;
        ageMax = hi;
        applyFilters();
    },
});

setupDualRange({
    minEl: document.getElementById('priceMinRange'),
    maxEl: document.getElementById('priceMaxRange'),
    fillEl: document.getElementById('priceFill'),
    valuesEl: document.getElementById('priceValues'),
    min: priceFloor,
    max: priceCeil,
    step: 1,
    format: (lo, hi) => `از <b>${lo.toLocaleString('fa-IR')}</b> تا <b>${hi.toLocaleString('fa-IR')}</b> میلیون تومان`,
    onChange: (lo, hi) => {
        priceMin = lo;
        priceMax = hi;
        applyFilters();
    },
});
</script>
</body>
</html>
