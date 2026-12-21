import "@fontsource-variable/vazirmatn";
import Alpine from "alpinejs";
import Chart from "chart.js/auto";

window.Chart = Chart;
window.Alpine = Alpine;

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

Alpine.start();
