import "@fontsource-variable/vazirmatn";
import Alpine from "alpinejs";
import Chart from "chart.js/auto";

window.Chart = Chart;
window.Alpine = Alpine;

Alpine.store("themeClasses", {
    text: [
        "group-data-[accent=gold]/theme:text-amber-700 dark:group-data-[accent=gold]/theme:text-amber-300",
        "group-data-[accent=turquoise]/theme:text-teal-700 dark:group-data-[accent=turquoise]/theme:text-teal-300",
        "group-data-[accent=ruby]/theme:text-rose-700 dark:group-data-[accent=ruby]/theme:text-rose-300",
        "group-data-[accent=emerald]/theme:text-emerald-700 dark:group-data-[accent=emerald]/theme:text-emerald-300",
        "group-data-[accent=lapis]/theme:text-blue-700 dark:group-data-[accent=lapis]/theme:text-blue-300",
    ].join(" "),
    border: [
        "group-data-[accent=gold]/theme:border-amber-700/30 dark:group-data-[accent=gold]/theme:border-amber-400/40",
        "group-data-[accent=turquoise]/theme:border-teal-700/30 dark:group-data-[accent=turquoise]/theme:border-teal-400/40",
        "group-data-[accent=ruby]/theme:border-rose-700/30 dark:group-data-[accent=ruby]/theme:border-rose-400/40",
        "group-data-[accent=emerald]/theme:border-emerald-700/30 dark:group-data-[accent=emerald]/theme:border-emerald-400/40",
        "group-data-[accent=lapis]/theme:border-blue-700/30 dark:group-data-[accent=lapis]/theme:border-blue-400/40",
    ].join(" "),
    badge: [
        "group-data-[accent=gold]/theme:bg-amber-500 group-data-[accent=gold]/theme:text-stone-950",
        "group-data-[accent=turquoise]/theme:bg-teal-600 group-data-[accent=turquoise]/theme:text-white",
        "group-data-[accent=ruby]/theme:bg-rose-600 group-data-[accent=ruby]/theme:text-white",
        "group-data-[accent=emerald]/theme:bg-emerald-600 group-data-[accent=emerald]/theme:text-white",
        "group-data-[accent=lapis]/theme:bg-blue-600 group-data-[accent=lapis]/theme:text-white",
    ].join(" "),
    ring: [
        "group-data-[accent=gold]/theme:ring-amber-500",
        "group-data-[accent=turquoise]/theme:ring-teal-600",
        "group-data-[accent=ruby]/theme:ring-rose-600",
        "group-data-[accent=emerald]/theme:ring-emerald-600",
        "group-data-[accent=lapis]/theme:ring-blue-600",
    ].join(" "),
    interactive: [
        "group-data-[accent=gold]/theme:hover:text-amber-700 dark:group-data-[accent=gold]/theme:hover:text-amber-300",
        "group-data-[accent=gold]/theme:aria-[expanded=true]:text-amber-700 dark:group-data-[accent=gold]/theme:aria-[expanded=true]:text-amber-300",
        "group-data-[accent=gold]/theme:hover:border-amber-700/40 dark:group-data-[accent=gold]/theme:hover:border-amber-400/50",
        "group-data-[accent=gold]/theme:aria-[expanded=true]:border-amber-700/40 dark:group-data-[accent=gold]/theme:aria-[expanded=true]:border-amber-400/50",
        "group-data-[accent=turquoise]/theme:hover:text-teal-700 dark:group-data-[accent=turquoise]/theme:hover:text-teal-300",
        "group-data-[accent=turquoise]/theme:aria-[expanded=true]:text-teal-700 dark:group-data-[accent=turquoise]/theme:aria-[expanded=true]:text-teal-300",
        "group-data-[accent=turquoise]/theme:hover:border-teal-700/40 dark:group-data-[accent=turquoise]/theme:hover:border-teal-400/50",
        "group-data-[accent=turquoise]/theme:aria-[expanded=true]:border-teal-700/40 dark:group-data-[accent=turquoise]/theme:aria-[expanded=true]:border-teal-400/50",
        "group-data-[accent=ruby]/theme:hover:text-rose-700 dark:group-data-[accent=ruby]/theme:hover:text-rose-300",
        "group-data-[accent=ruby]/theme:aria-[expanded=true]:text-rose-700 dark:group-data-[accent=ruby]/theme:aria-[expanded=true]:text-rose-300",
        "group-data-[accent=ruby]/theme:hover:border-rose-700/40 dark:group-data-[accent=ruby]/theme:hover:border-rose-400/50",
        "group-data-[accent=ruby]/theme:aria-[expanded=true]:border-rose-700/40 dark:group-data-[accent=ruby]/theme:aria-[expanded=true]:border-rose-400/50",
        "group-data-[accent=emerald]/theme:hover:text-emerald-700 dark:group-data-[accent=emerald]/theme:hover:text-emerald-300",
        "group-data-[accent=emerald]/theme:aria-[expanded=true]:text-emerald-700 dark:group-data-[accent=emerald]/theme:aria-[expanded=true]:text-emerald-300",
        "group-data-[accent=emerald]/theme:hover:border-emerald-700/40 dark:group-data-[accent=emerald]/theme:hover:border-emerald-400/50",
        "group-data-[accent=emerald]/theme:aria-[expanded=true]:border-emerald-700/40 dark:group-data-[accent=emerald]/theme:aria-[expanded=true]:border-emerald-400/50",
        "group-data-[accent=lapis]/theme:hover:text-blue-700 dark:group-data-[accent=lapis]/theme:hover:text-blue-300",
        "group-data-[accent=lapis]/theme:aria-[expanded=true]:text-blue-700 dark:group-data-[accent=lapis]/theme:aria-[expanded=true]:text-blue-300",
        "group-data-[accent=lapis]/theme:hover:border-blue-700/40 dark:group-data-[accent=lapis]/theme:hover:border-blue-400/50",
        "group-data-[accent=lapis]/theme:aria-[expanded=true]:border-blue-700/40 dark:group-data-[accent=lapis]/theme:aria-[expanded=true]:border-blue-400/50",
    ].join(" "),
    swatches: [
        { key: "gold", label: "طلایی", bg: "bg-amber-500", checkedRing: "group-has-[:checked]:ring-amber-500" },
        { key: "turquoise", label: "فیروزه‌ای", bg: "bg-teal-600", checkedRing: "group-has-[:checked]:ring-teal-600" },
        { key: "ruby", label: "یاقوتی", bg: "bg-rose-600", checkedRing: "group-has-[:checked]:ring-rose-600" },
        { key: "emerald", label: "زمردی", bg: "bg-emerald-600", checkedRing: "group-has-[:checked]:ring-emerald-600" },
        { key: "lapis", label: "لاجوردی", bg: "bg-blue-600", checkedRing: "group-has-[:checked]:ring-blue-600" },
    ],
    input: "w-full min-h-[46px] px-3 text-[0.95rem] text-stone-900 dark:text-stone-100 bg-stone-50 dark:bg-stone-950 border border-stone-200 dark:border-stone-800 rounded-md transition-colors duration-200 ease-out motion-reduce:transition-none focus:outline-none focus:border-amber-500/70 focus:ring-2 focus:ring-amber-500/40",
    button: "inline-flex items-center justify-center gap-2 min-h-[46px] px-4 text-white text-[0.95rem] font-extrabold cursor-pointer bg-amber-600 hover:bg-amber-700 disabled:opacity-60 disabled:cursor-not-allowed rounded-md transition-colors duration-200 ease-out motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-stone-900 dark:focus-visible:outline-stone-100 focus-visible:outline-offset-[3px]",
});

if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => {
        navigator.serviceWorker.register("/sw.js").catch(() => {});
    });
}

const faNumber = new Intl.NumberFormat("fa-IR");
const formatPrice = (value) => faNumber.format(Math.round(value));
const toPersianDigits = (text) =>
    String(text).replace(/\d/g, (digit) => "۰۱۲۳۴۵۶۷۸۹"[digit]);

const savePreference = (key, value) => {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Private mode can block storage; the choice still applies for this visit.
    }
};

const createColorResolver = () => {
    const probe = document.createElement("span");
    probe.hidden = true;
    document.body.appendChild(probe);

    const pixel = document.createElement("canvas").getContext("2d", {
        willReadFrequently: true,
    });

    return (utilityClasses) => {
        probe.className = utilityClasses;
        pixel.clearRect(0, 0, 1, 1);
        pixel.fillStyle = getComputedStyle(probe).color;
        pixel.fillRect(0, 0, 1, 1);
        const [red, green, blue, alpha] = pixel.getImageData(0, 0, 1, 1).data;

        return alpha === 255
            ? `rgb(${red}, ${green}, ${blue})`
            : `rgba(${red}, ${green}, ${blue}, ${(alpha / 255).toFixed(2)})`;
    };
};

const PALETTE_CLASSES = {
    surface: "text-stone-100 dark:text-stone-950",
    surfaceRaised: "text-white dark:text-stone-900",
    chartSurface: "text-white dark:text-stone-950",
    line: "text-stone-300 dark:text-stone-700",
    lineFaint: "text-stone-200 dark:text-stone-800",
    text: "text-stone-900 dark:text-stone-100",
    text2: "text-stone-700 dark:text-stone-300",
    text3: "text-stone-500 dark:text-stone-400",
};

const buildChartData = (series, sourceMeta, fallbackColor, hiddenSources = new Set()) => {
    const times = new Set();
    series.forEach((item) => {
        (item.prices || []).forEach((price) => {
            const time = (price.created_at || "").slice(11, 16);
            if (time) {
                times.add(time);
            }
        });
    });

    const labels = Array.from(times).sort();
    const datasets = series.map((item) => {
        const priceByTime = {};
        (item.prices || []).forEach((price) => {
            const time = (price.created_at || "").slice(11, 16);
            if (time) {
                priceByTime[time] = price.price / 1000;
            }
        });

        const meta = sourceMeta[item.source] || {};
        const color = meta.color || fallbackColor;

        return {
            source: item.source,
            label: meta.trans || item.source,
            data: labels.map((time) => (time in priceByTime ? priceByTime[time] : null)),
            baseColor: color,
            borderColor: color,
            backgroundColor: color,
            borderWidth: 2,
            pointRadius: 0,
            pointHoverRadius: 4,
            tension: 0.25,
            fill: false,
            spanGaps: true,
            hidden: hiddenSources.has(item.source),
        };
    });

    return { labels, datasets };
};

Alpine.data("goldBoard", () => {
    const homeData = window.__HOME__ || {
        chartSeries: [],
        sourceMeta: {},
        defaultGroupKey: null,
        hiddenSources: ["TGJU"],
    };
    const chartSeries = Array.isArray(homeData.chartSeries) ? homeData.chartSeries : [];
    const sourceMeta = homeData.sourceMeta || {};
    const hiddenSources = new Set(
        Array.isArray(homeData.hiddenSources) ? homeData.hiddenSources : ["TGJU"],
    );
    const fontFamily = '"Vazirmatn Variable", Tahoma, sans-serif';
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    let chart = null;
    let resolveColor = null;
    const sourceIndexMap = new Map();

    chartSeries.forEach((item, index) => {
        sourceIndexMap.set(item.source, index);
    });

    const initialVisibleSources = {};
    chartSeries.forEach((item) => {
        initialVisibleSources[item.source] = !hiddenSources.has(item.source);
    });

    const emphasize = (activeIndex) => {
        if (!chart) {
            return;
        }
        chart.data.datasets.forEach((dataset, index) => {
            const isActive = activeIndex === null || index === activeIndex;
            dataset.borderWidth = activeIndex !== null && isActive ? 3.5 : 2;
            dataset.borderColor = isActive ? dataset.baseColor : `${dataset.baseColor}30`;
        });
        chart.update("none");
    };

    return {
        themeMode: document.documentElement.dataset.themeMode || "auto",
        accent: document.documentElement.dataset.accent || "gold",
        appearanceOpen: false,
        activeGroup: homeData.defaultGroupKey || null,
        visibleSources: initialVisibleSources,

        init() {
            resolveColor = createColorResolver();
            this.initChart();
            this.applyAppearance();

            window.__THEME__?.darkMedia?.addEventListener("change", () => {
                if (this.themeMode === "auto") {
                    this.applyAppearance();
                }
            });
        },

        initChart() {
            const canvas = this.$refs.priceChart;
            if (!canvas || !chartSeries.length || !resolveColor) {
                return;
            }

            const tickColor = resolveColor(PALETTE_CLASSES.text3);
            const gridColor = resolveColor(PALETTE_CLASSES.lineFaint);

            chart = new Chart(canvas.getContext("2d"), {
                type: "line",
                data: buildChartData(
                    chartSeries,
                    sourceMeta,
                    resolveColor(PALETTE_CLASSES.text2),
                    hiddenSources,
                ),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: reduceMotion
                        ? false
                        : {
                              duration: 700,
                              easing: "easeOutExpo",
                          },
                    layout: {
                        padding: {
                            top: 8,
                            right: 4,
                            bottom: 0,
                            left: 4,
                        },
                    },
                    interaction: {
                        mode: "index",
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            rtl: true,
                            textDirection: "rtl",
                            backgroundColor: resolveColor(PALETTE_CLASSES.surfaceRaised),
                            borderColor: resolveColor(PALETTE_CLASSES.line),
                            borderWidth: 1,
                            titleColor: resolveColor(PALETTE_CLASSES.text),
                            bodyColor: resolveColor(PALETTE_CLASSES.text2),
                            padding: 10,
                            boxPadding: 4,
                            usePointStyle: true,
                            titleFont: {
                                family: fontFamily,
                                size: 13,
                                weight: "700",
                            },
                            bodyFont: {
                                family: fontFamily,
                                size: 13,
                            },
                            itemSort: (a, b) => a.parsed.y - b.parsed.y,
                            callbacks: {
                                title: (items) => `ساعت ${toPersianDigits(items[0].label)}`,
                                label: (context) =>
                                    `${context.dataset.label}: ${formatPrice(context.parsed.y * 1000)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                            },
                            border: {
                                color: gridColor,
                            },
                            ticks: {
                                color: tickColor,
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 6,
                                font: {
                                    family: fontFamily,
                                    size: 12,
                                },
                                callback(value) {
                                    return toPersianDigits(this.getLabelForValue(value));
                                },
                            },
                        },
                        y: {
                            position: "right",
                            beginAtZero: false,
                            grace: "8%",
                            border: {
                                display: false,
                            },
                            grid: {
                                color: gridColor,
                            },
                            title: {
                                display: true,
                                text: "هزار تومان",
                                color: tickColor,
                                font: {
                                    family: fontFamily,
                                    size: 11,
                                },
                            },
                            ticks: {
                                color: tickColor,
                                maxTicksLimit: 5,
                                font: {
                                    family: fontFamily,
                                    size: 12,
                                },
                                callback: (value) => formatPrice(value),
                            },
                        },
                    },
                },
            });
        },

        applyChartTheme() {
            if (!chart || !resolveColor) {
                return;
            }
            const tickColor = resolveColor(PALETTE_CLASSES.text3);
            const gridColor = resolveColor(PALETTE_CLASSES.lineFaint);
            const { tooltip } = chart.options.plugins;

            tooltip.backgroundColor = resolveColor(PALETTE_CLASSES.surfaceRaised);
            tooltip.borderColor = resolveColor(PALETTE_CLASSES.line);
            tooltip.titleColor = resolveColor(PALETTE_CLASSES.text);
            tooltip.bodyColor = resolveColor(PALETTE_CLASSES.text2);
            chart.options.scales.x.border.color = gridColor;
            chart.options.scales.x.ticks.color = tickColor;
            chart.options.scales.y.grid.color = gridColor;
            chart.options.scales.y.ticks.color = tickColor;
            chart.options.scales.y.title.color = tickColor;
            chart.update("none");
        },

        applyAppearance() {
            window.__THEME__?.apply(this.themeMode, this.accent);
            if (resolveColor) {
                document
                    .querySelector('meta[name="theme-color"]')
                    ?.setAttribute("content", resolveColor(PALETTE_CLASSES.surface));
            }
            this.applyChartTheme();
        },

        setThemeMode(mode) {
            this.themeMode = mode;
            savePreference("theme", mode);
            this.applyAppearance();
        },

        setAccent(accent) {
            this.accent = accent;
            savePreference("accent", accent);
            this.applyAppearance();
        },

        toggleAppearance() {
            this.appearanceOpen = !this.appearanceOpen;
            if (this.appearanceOpen) {
                this.$nextTick(() => {
                    this.$refs.appearancePanel?.querySelector("input:checked")?.focus();
                });
            }
        },

        closeAppearance(restoreFocus = false) {
            if (!this.appearanceOpen) {
                return;
            }
            this.appearanceOpen = false;
            if (restoreFocus) {
                this.$refs.appearanceButton?.focus();
            }
        },

        hasChart(source) {
            return sourceIndexMap.has(source);
        },

        isSourceVisible(source) {
            return Boolean(this.visibleSources[source]);
        },

        toggleSource(source) {
            if (!chart || !sourceIndexMap.has(source)) {
                return;
            }
            const index = sourceIndexMap.get(source);
            const nextVisible = !chart.isDatasetVisible(index);
            chart.setDatasetVisibility(index, nextVisible);
            this.visibleSources[source] = nextVisible;
            emphasize(null);
            chart.update();
        },

        highlightSource(source) {
            if (!chart || !sourceIndexMap.has(source) || !this.isSourceVisible(source)) {
                return;
            }
            emphasize(sourceIndexMap.get(source));
        },

        clearHighlight() {
            emphasize(null);
        },

        selectGroup(groupKey) {
            this.activeGroup = groupKey;
        },
    };
});

const AUTH_TOKEN_KEY = "auth_token";
const AUTH_EMAIL_KEY = "auth_email";
const AUTH_NAME_KEY = "auth_name";

window.__AUTH__ = {
    token() {
        try {
            return localStorage.getItem(AUTH_TOKEN_KEY);
        } catch {
            return null;
        }
    },
    email() {
        try {
            return localStorage.getItem(AUTH_EMAIL_KEY) || "";
        } catch {
            return "";
        }
    },
    name() {
        try {
            return localStorage.getItem(AUTH_NAME_KEY) || "";
        } catch {
            return "";
        }
    },
    store(token, email, name) {
        try {
            localStorage.setItem(AUTH_TOKEN_KEY, token);
            localStorage.setItem(AUTH_EMAIL_KEY, email || "");
            localStorage.setItem(AUTH_NAME_KEY, name || "");
        } catch {
            // Private mode can block storage; the visitor stays signed out.
        }
    },
    clear() {
        try {
            localStorage.removeItem(AUTH_TOKEN_KEY);
            localStorage.removeItem(AUTH_EMAIL_KEY);
            localStorage.removeItem(AUTH_NAME_KEY);
        } catch {}
    },
};

Alpine.data("authMenu", () => ({
    token: null,
    email: "",
    name: "",
    busy: false,
    profileOpen: false,
    open: false,
    step: "email",
    error: "",
    sent: "",
    form: { email: "", code: "" },

    get displayName() {
        if (this.name) {
            return this.name;
        }
        return this.email ? this.email.split("@")[0] : "";
    },

    get initial() {
        const base = this.displayName;
        return base ? base.charAt(0).toUpperCase() : "@";
    },

    init() {
        this.token = window.__AUTH__.token();
        this.email = window.__AUTH__.email();
        this.name = window.__AUTH__.name();

        if (this.token && !this.name) {
            this.loadProfile();
        }

        // The emailed link lands on this page with the code and address.
        const params = new URLSearchParams(window.location.search);
        const code = (params.get("code") || "").trim();
        const email = (params.get("email") || "").trim();

        if (code.length === 6 && email) {
            this.form.email = email;
            this.form.code = code;
            this.step = "code";
            this.open = true;
            this.cleanUrl();
            this.verifyCode();
        }
    },

    async loadProfile() {
        try {
            const response = await fetch("/api/auth/me", {
                headers: {
                    Accept: "application/json",
                    Authorization: `Bearer ${this.token}`,
                },
            });

            if (response.status === 401) {
                this.clearAuth();
                return;
            }

            const data = await response.json().catch(() => null);

            if (data && (data.name || data.email)) {
                this.name = data.name || "";
                this.email = data.email || this.email;
                window.__AUTH__.store(this.token, this.email, this.name);
            }
        } catch {
            // Keep the cached profile when it cannot be refreshed.
        }
    },

    clearAuth() {
        window.__AUTH__.clear();
        this.token = null;
        this.email = "";
        this.name = "";
    },

    toggleProfile() {
        this.profileOpen = !this.profileOpen;
        if (this.profileOpen) {
            this.$nextTick(() => {
                this.$refs.profilePanel?.querySelector("button")?.focus();
            });
        }
    },

    closeProfile(restoreFocus = false) {
        if (!this.profileOpen) {
            return;
        }
        this.profileOpen = false;
        if (restoreFocus) {
            this.$refs.profileButton?.focus();
        }
    },

    cleanUrl() {
        const url = new URL(window.location.href);
        url.searchParams.delete("code");
        url.searchParams.delete("email");
        window.history.replaceState({}, "", url.pathname + url.search + url.hash);
    },

    openAuth() {
        this.error = "";
        this.sent = "";
        this.step = "email";
        this.form.email = this.form.email || this.email || "";
        this.open = true;
        this.$nextTick(() => this.$refs.emailInput?.focus());
    },

    closeAuth() {
        if (this.busy) {
            return;
        }
        this.open = false;
        this.form.code = "";
        this.error = "";
    },

    changeEmail() {
        this.step = "email";
        this.form.code = "";
        this.error = "";
        this.sent = "";
        this.$nextTick(() => this.$refs.emailInput?.focus());
    },

    async requestCode() {
        if (this.busy || !this.form.email) {
            return;
        }

        this.busy = true;
        this.error = "";
        this.sent = "";

        try {
            const response = await fetch("/api/auth/code", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify({ email: this.form.email }),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok) {
                this.error =
                    data?.errors?.email?.[0] ||
                    data?.message ||
                    `خطا در ارسال کد (${response.status})`;
                return;
            }

            this.step = "code";
            this.$nextTick(() => this.$refs.codeInput?.focus());
        } catch {
            this.error = "ارتباط با سرور برقرار نشد. دوباره تلاش کنید.";
        } finally {
            this.busy = false;
        }
    },

    async resend() {
        if (this.busy || !this.form.email) {
            return;
        }

        this.busy = true;
        this.error = "";
        this.sent = "";

        try {
            const response = await fetch("/api/auth/code", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify({ email: this.form.email }),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok) {
                this.error =
                    data?.errors?.email?.[0] ||
                    data?.message ||
                    `خطا در ارسال کد (${response.status})`;
                return;
            }

            this.sent = data?.message || "کد دوباره ارسال شد.";
        } catch {
            this.error = "ارتباط با سرور برقرار نشد. دوباره تلاش کنید.";
        } finally {
            this.busy = false;
        }
    },

    async verifyCode() {
        if (this.busy || !this.form.email || this.form.code.length !== 6) {
            return;
        }

        this.busy = true;
        this.error = "";
        this.sent = "";

        try {
            const response = await fetch("/api/auth/verify", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    email: this.form.email,
                    code: this.form.code,
                }),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok || !data?.token) {
                this.error =
                    data?.errors?.code?.[0] ||
                    data?.errors?.email?.[0] ||
                    data?.message ||
                    `کد نامعتبر است (${response.status})`;
                return;
            }

            window.__AUTH__.store(data.token, this.form.email, data.user?.name || "");
            this.token = data.token;
            this.email = this.form.email;
            this.name = data.user?.name || this.name || "";
            this.form.code = "";
            this.open = false;
        } catch {
            this.error = "ارتباط با سرور برقرار نشد. دوباره تلاش کنید.";
        } finally {
            this.busy = false;
        }
    },

    async logout() {
        if (this.busy) {
            return;
        }

        this.busy = true;
        const token = this.token;

        this.clearAuth();
        this.profileOpen = false;

        try {
            if (token) {
                await fetch("/api/auth/logout", {
                    method: "POST",
                    headers: {
                        Accept: "application/json",
                        Authorization: `Bearer ${token}`,
                    },
                });
            }
        } catch {
            // The local session is cleared either way; the server token expires on its own.
        }

        this.busy = false;
    },
}));

Alpine.data("divarIndex", () => ({
    scraps: window.__DIVAR_INDEX__?.scraps ?? [],
    latestUpdate: window.__DIVAR_INDEX__?.latestUpdate ?? null,
    latestUpdateIso: window.__DIVAR_INDEX__?.latestUpdateIso ?? null,
}));

Alpine.data("divarChart", () => {
    const fa = (value) =>
        value === null || value === undefined ? "" : Number(value).toLocaleString("fa-IR");
    const faNoGroup = (value) =>
        value === null || value === undefined
            ? ""
            : Number(value).toLocaleString("fa-IR", { useGrouping: false });

    const daysSince = (publishedAt) => {
        if (!publishedAt) return null;
        const timestamp = Date.parse(publishedAt);
        if (Number.isNaN(timestamp)) return null;
        return Math.max(0, Math.floor((Date.now() - timestamp) / 86400000));
    };

    const posts = (window.__DIVAR_SHOW__?.posts ?? []).map((post) => ({
        ...post,
        days: daysSince(post.published_at),
    }));

    const isTouchDevice =
        typeof window !== "undefined" &&
        ("ontouchstart" in window ||
            (typeof navigator !== "undefined" && (navigator.maxTouchPoints || 0) > 0) ||
            (typeof window.matchMedia === "function" && window.matchMedia("(pointer: coarse)").matches));

    const MILEAGE_DEFAULT_MAX = 400;
    const mileageOf = (post) => post.mileage / 1000;

    const priceValues = [...new Set(posts.map((post) => post.price))].sort((a, b) => a - b);
    const mileageValues = [...new Set(posts.map((post) => mileageOf(post)))].sort((a, b) => a - b);

    const priceDefaultMinIndex = 0;
    const priceDefaultMaxIndex = priceValues.length - 1;
    const mileageDefaultMinIndex = 0;
    let mileageDefaultMaxIndex = mileageValues.length - 1;
    while (mileageDefaultMaxIndex > 0 && mileageValues[mileageDefaultMaxIndex] > MILEAGE_DEFAULT_MAX) {
        mileageDefaultMaxIndex--;
    }

    const DAY_BUCKETS = [
        { key: "0", label: "امروز", test: (d) => d === 0 },
        { key: "1", label: "۱ روز پیش", test: (d) => d === 1 },
        { key: "2", label: "۲ روز پیش", test: (d) => d === 2 },
        { key: "3", label: "۳ روز پیش", test: (d) => d === 3 },
        { key: "4", label: "۴ روز پیش", test: (d) => d === 4 },
        { key: "5", label: "۵ روز پیش", test: (d) => d === 5 },
        { key: "6", label: "۶ روز پیش", test: (d) => d === 6 },
        { key: "7", label: "۷ روز پیش", test: (d) => d === 7 },
        { key: "8-14", label: "۸ تا ۱۴ روز پیش", test: (d) => d >= 8 && d <= 14 },
        { key: "15", label: "۱۵ روز پیش و بیشتر", test: (d) => d >= 15 },
    ];

    const years = [...new Set(posts.map((post) => post.year))].sort((a, b) => a - b);
    const groups = years.map((year, index) => ({
        key: String(year),
        label: String(year),
        color: `hsl(${Math.round((index * 360) / Math.max(years.length, 1))}, 70%, 60%)`,
        test: (post) => post.year === year,
    }));

    const byToken = Object.fromEntries(posts.map((post) => [post.token, post]));

    let chart = null;
    let datasets = [];
    let resolveColor = null;
    let panelColor = "#ffffff";
    let mutedColor = "#78716c";
    let labelStroke = "#1c1917";

    const updateAxes = () => {
        if (!chart) return;
        const visibleX = [];
        const visibleY = [];

        datasets.forEach((dataset, index) => {
            if (!chart.isDatasetVisible(index)) return;
            dataset.data.forEach((point) => {
                visibleX.push(point.x);
                visibleY.push(point.y);
            });
        });

        if (!visibleX.length) return;

        let xMin = Math.floor(Math.min(...visibleX));
        let xMax = Math.ceil(Math.max(...visibleX));
        let yMin = Math.floor(Math.min(...visibleY));
        let yMax = Math.ceil(Math.max(...visibleY));

        if (xMin === xMax) {
            xMin -= 1;
            xMax += 1;
        }
        if (yMin === yMax) {
            yMin -= 1;
            yMax += 1;
        }

        chart.options.scales.x.min = xMin;
        chart.options.scales.x.max = xMax;
        chart.options.scales.y.min = yMin;
        chart.options.scales.y.max = yMax;
    };

    return {
        days: DAY_BUCKETS.map((bucket) => ({
            key: bucket.key,
            label: bucket.label,
            active: true,
            count: 0,
        })),
        years: groups.map((group) => ({
            key: group.key,
            label: group.label,
            color: group.color,
            hidden: false,
            count: 0,
        })),
        price: {
            values: priceValues,
            minIndex: priceDefaultMinIndex,
            maxIndex: priceDefaultMaxIndex,
        },
        mileage: {
            values: mileageValues,
            minIndex: mileageDefaultMinIndex,
            maxIndex: mileageDefaultMaxIndex,
        },
        isTouch: isTouchDevice,
        tooltip: { visible: false, post: null, left: 0, top: 0 },

        init() {
            this.$nextTick(() => this.mountChart());
        },

        mountChart() {
            resolveColor = createColorResolver();
            panelColor = resolveColor(PALETTE_CLASSES.chartSurface);
            mutedColor = resolveColor(PALETTE_CLASSES.text3);
            labelStroke = resolveColor(PALETTE_CLASSES.text);

            datasets = groups.map((group) => ({
                label: group.label,
                data: posts
                    .filter(group.test)
                    .map((post) => ({ x: post.mileage / 1000, y: post.price, token: post.token })),
                backgroundColor: group.color,
                borderColor: group.color,
                pointRadius: 0,
                pointHoverRadius: 8,
                pointHoverBorderWidth: 2,
                pointHoverBorderColor: group.color,
                pointHoverBackgroundColor: panelColor,
                pointHitRadius: 7,
                clip: false,
            }));

            const dayLabels = {
                id: "dayLabels",
                afterDatasetsDraw(instance) {
                    const { ctx } = instance;

                    instance.data.datasets.forEach((dataset, datasetIndex) => {
                        if (!instance.isDatasetVisible(datasetIndex)) return;

                        instance.getDatasetMeta(datasetIndex).data.forEach((element, index) => {
                            const raw = dataset.data[index];
                            const post = raw && byToken[raw.token];
                            if (!post) return;

                            const { x, y } = element.getProps(["x", "y"], true);
                            const label =
                                post.days === null || post.days === undefined
                                    ? "؟"
                                    : post.days.toLocaleString("fa-IR");

                            ctx.save();
                            ctx.font = '700 11px "Vazirmatn Variable", Tahoma, sans-serif';
                            ctx.textAlign = "center";
                            ctx.textBaseline = "middle";
                            ctx.lineWidth = 2;
                            ctx.strokeStyle = labelStroke;
                            ctx.strokeText(label, x, y);
                            ctx.fillStyle = dataset.backgroundColor;
                            ctx.fillText(label, x, y);
                            ctx.restore();
                        });
                    });
                },
            };

            const xValues = posts.map((post) => post.mileage / 1000);
            const yValues = posts.map((post) => post.price);
            let xMin = Math.floor(Math.min(...xValues));
            let xMax = Math.ceil(Math.max(...xValues));
            let yMin = Math.floor(Math.min(...yValues));
            let yMax = Math.ceil(Math.max(...yValues));

            if (xMin === xMax) {
                xMin -= 1;
                xMax += 1;
            }
            if (yMin === yMax) {
                yMin -= 1;
                yMax += 1;
            }

            Chart.defaults.font.family = '"Vazirmatn Variable", Tahoma, sans-serif';

            chart = new Chart(this.$refs.chart.getContext("2d"), {
                type: "scatter",
                data: { datasets },
                plugins: [dayLabels],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 500 },
                    layout: { padding: 10 },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: "کارکرد (هزار کیلومتر)",
                                color: mutedColor,
                                font: {
                                    family: '"Vazirmatn Variable", Tahoma, sans-serif',
                                    size: 13,
                                },
                            },
                            grid: { color: "rgba(148,163,184,.18)" },
                            ticks: { color: mutedColor, callback: (value) => value.toLocaleString("fa-IR") },
                            min: xMin,
                            max: xMax,
                        },
                        y: {
                            title: {
                                display: true,
                                text: "قیمت (میلیون تومان)",
                                color: mutedColor,
                                font: {
                                    family: '"Vazirmatn Variable", Tahoma, sans-serif',
                                    size: 13,
                                },
                            },
                            grid: { color: "rgba(148,163,184,.18)" },
                            ticks: { color: mutedColor, callback: (value) => value.toLocaleString("fa-IR") },
                            min: yMin,
                            max: yMax,
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: false,
                            external: (context) => this.externalTooltip(context),
                        },
                    },
                    onClick: (event, elements) => this.handleChartClick(elements),
                },
            });

            this.refreshCounts();
        },

        fa,
        faNoGroup,

        ageLabel(post) {
            if (!post) return "";
            if (post.days === null || post.days === undefined) return "نامشخص";
            return post.days === 0 ? "امروز" : `${fa(post.days)} روز پیش`;
        },

        priceMin() {
            return this.price.values[this.price.minIndex];
        },

        priceMax() {
            return this.price.values[this.price.maxIndex];
        },

        mileageMin() {
            return this.mileage.values[this.mileage.minIndex];
        },

        mileageMax() {
            return this.mileage.values[this.mileage.maxIndex];
        },

        rangeFillStyle(range) {
            const hi0 = range.values.length - 1;
            const span = hi0 || 1;
            const loPct = (range.minIndex / span) * 100;
            const hiPct = (range.maxIndex / span) * 100;

            return `left:${loPct}%;width:${hiPct - loPct}%`;
        },

        minThumbStyle(range) {
            return { zIndex: range.minIndex >= range.values.length - 2 ? 5 : 1 };
        },

        passesRange(post) {
            return (
                post.price >= this.priceMin() &&
                post.price <= this.priceMax() &&
                mileageOf(post) >= this.mileageMin() &&
                mileageOf(post) <= this.mileageMax()
            );
        },

        passesDays(post) {
            if (post.days === null || post.days === undefined) return true;

            return DAY_BUCKETS.some((bucket, index) => this.days[index].active && bucket.test(post.days));
        },

        rebuildData() {
            datasets.forEach((dataset, index) => {
                dataset.data = posts
                    .filter(groups[index].test)
                    .filter((post) => this.passesRange(post) && this.passesDays(post))
                    .map((post) => ({ x: post.mileage / 1000, y: post.price, token: post.token }));
            });
        },

        refreshCounts() {
            this.years.forEach((year, index) => {
                year.count = datasets[index]?.data.length ?? 0;
            });

            this.days.forEach((day, index) => {
                const bucket = DAY_BUCKETS[index];
                day.count = posts.filter(
                    (post) =>
                        this.passesRange(post) &&
                        post.days !== null &&
                        post.days !== undefined &&
                        bucket.test(post.days),
                ).length;
            });
        },

        applyFilters() {
            if (!chart) return;
            this.rebuildData();
            this.refreshCounts();
            updateAxes();
            chart.update();
        },

        toggleDay(index) {
            this.days[index].active = !this.days[index].active;
            this.applyFilters();
        },

        toggleYear(index) {
            const year = this.years[index];
            year.hidden = !year.hidden;
            if (!chart) return;
            chart.setDatasetVisibility(index, !year.hidden);
            updateAxes();
            chart.update();
        },

        onPriceMin(event) {
            const value = Number(event.target.value);
            this.price.minIndex = value;
            if (value > this.price.maxIndex) this.price.maxIndex = value;
            event.target.value = this.price.minIndex;
            this.applyFilters();
        },

        onPriceMax(event) {
            const value = Number(event.target.value);
            this.price.maxIndex = value;
            if (value < this.price.minIndex) this.price.minIndex = value;
            event.target.value = this.price.maxIndex;
            this.applyFilters();
        },

        onMileageMin(event) {
            const value = Number(event.target.value);
            this.mileage.minIndex = value;
            if (value > this.mileage.maxIndex) this.mileage.maxIndex = value;
            event.target.value = this.mileage.minIndex;
            this.applyFilters();
        },

        onMileageMax(event) {
            const value = Number(event.target.value);
            this.mileage.maxIndex = value;
            if (value < this.mileage.minIndex) this.mileage.minIndex = value;
            event.target.value = this.mileage.maxIndex;
            this.applyFilters();
        },

        showTooltip(post, anchorX, anchorY) {
            this.tooltip.post = post;
            this.tooltip.visible = true;
            this.$nextTick(() => this.placeTooltip(anchorX, anchorY));
        },

        hideTooltip() {
            this.tooltip.visible = false;
            this.tooltip.post = null;
        },

        placeTooltip(anchorX, anchorY) {
            if (!chart || !this.$refs.tooltip || !this.$refs.chartBox) return;

            const tooltipEl = this.$refs.tooltip;
            const box = this.$refs.chartBox;
            const boxRect = box.getBoundingClientRect();
            const canvasRect = chart.canvas.getBoundingClientRect();
            const x = canvasRect.left - boxRect.left + anchorX;
            const y = canvasRect.top - boxRect.top + anchorY;

            let left = x + 16;
            let top = y - 20;

            if (left + tooltipEl.offsetWidth > box.clientWidth) {
                left = x - tooltipEl.offsetWidth - 16;
            }
            if (top + tooltipEl.offsetHeight > box.clientHeight) {
                top = box.clientHeight - tooltipEl.offsetHeight - 8;
            }
            if (top < 8) top = 8;
            if (left < 8) left = 8;

            this.tooltip.left = left;
            this.tooltip.top = top;
        },

        externalTooltip(context) {
            const { tooltip } = context;

            if (tooltip.opacity === 0) {
                this.hideTooltip();
                return;
            }

            const raw = tooltip.dataPoints?.[0]?.raw;
            const post = raw ? byToken[raw.token] : null;

            if (!post) {
                this.hideTooltip();
                return;
            }

            this.showTooltip(post, tooltip.caretX, tooltip.caretY);
        },

        handleChartClick(elements) {
            if (!elements.length) {
                if (isTouchDevice) this.hideTooltip();
                return;
            }

            const { datasetIndex, index } = elements[0];
            const raw = chart.data.datasets[datasetIndex].data[index];
            const post = byToken[raw.token];

            if (!post) return;

            if (isTouchDevice) {
                const point = chart.getDatasetMeta(datasetIndex).data[index];
                const { x, y } = point.getProps(["x", "y"], true);
                this.showTooltip(post, x, y);
                return;
            }

            window.open(post.url, "_blank", "noopener");
        },
    };
});

Alpine.start();
