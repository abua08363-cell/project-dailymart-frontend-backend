<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { useAuth } from "../../../store/auth";
import { fetchDashboardSummary } from "../../../api/dashboard";
import { fetchSalesReport } from "../../../api/reports";

const auth = useAuth();

const dashboard = ref(null);
const isLoading = ref(true);
const errorMessage = ref("");
const chartReady = ref(false);

const currencyFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

const numberFormatter = new Intl.NumberFormat("id-ID");

const currentDate = new Intl.DateTimeFormat("id-ID", {
  weekday: "long",
  day: "numeric",
  month: "long",
  year: "numeric",
}).format(new Date());

const greeting = computed(() => {
  const hour = new Date().getHours();

  if (hour < 11) return "Selamat pagi";
  if (hour < 15) return "Selamat siang";
  if (hour < 18) return "Selamat sore";
  return "Selamat malam";
});

const orderStatusLabels = {
  pending: "Menunggu",
  processing: "Diproses",
  shipped: "Dikirim",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};

const orderStatusRows = computed(() => {
  const statuses = dashboard.value?.order_statuses || {};

  return Object.entries(orderStatusLabels).map(([status, label]) => ({
    status,
    label,
    total: Number(statuses[status] || 0),
  }));
});

const statusTotal = computed(() =>
  orderStatusRows.value.reduce((sum, item) => sum + item.total, 0),
);

// Segmen donat: panjang busur dalam persen dari keliling (100)
const donutSegments = computed(() => {
  let start = 0;

  return orderStatusRows.value
    .filter((item) => item.total > 0)
    .map((item) => {
      const percent = (item.total / statusTotal.value) * 100;
      const segment = { ...item, percent, start };
      start += percent;
      return segment;
    });
});

const salesValue = computed(() =>
  currencyFormatter.format(dashboard.value?.total_sales ?? 0),
);

const miniStats = computed(() => [
  {
    label: "Produk",
    value: numberFormatter.format(dashboard.value?.total_products ?? 0),
    icon: "box",
    link: "/admin/products",
  },
  {
    label: "Pesanan",
    value: numberFormatter.format(dashboard.value?.total_orders ?? 0),
    icon: "shopping",
    link: "/admin/orders",
  },
  {
    label: "Pelanggan",
    value: numberFormatter.format(dashboard.value?.total_customers ?? 0),
    icon: "users",
    link: "/admin/customers",
  },
  {
    label: "Stok Menipis",
    value: numberFormatter.format(dashboard.value?.low_stock_products ?? 0),
    icon: "box",
    link: "/admin/products",
  },
]);

const quickLinks = [
  {
    to: "/admin/products",
    title: "Manajemen produk",
    description: "Atur katalog dan harga",
    icon: "box",
    tone: "bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700",
  },
  {
    to: "/admin/categories",
    title: "Kategori produk",
    description: "Kelompokkan produk toko",
    icon: "grid",
    tone: "bg-amber-50 text-amber-600 group-hover:bg-amber-500",
  },
  {
    to: "/admin/employees",
    title: "Data karyawan",
    description: "Kelola informasi karyawan",
    icon: "user",
    tone: "bg-violet-50 text-violet-600 group-hover:bg-violet-600",
  },
  {
    to: "/admin/reports/sales",
    title: "Laporan penjualan",
    description: "Periksa hasil penjualan",
    icon: "chart",
    tone: "bg-sky-50 text-sky-600 group-hover:bg-sky-600",
  },
];

function statusColor(status) {
  return (
    {
      pending: "bg-amber-500",
      processing: "bg-blue-500",
      shipped: "bg-violet-500",
      completed: "bg-emerald-500",
      cancelled: "bg-rose-500",
    }[status] || "bg-slate-400"
  );
}

function statusStroke(status) {
  return (
    {
      pending: "stroke-amber-500",
      processing: "stroke-blue-500",
      shipped: "stroke-violet-500",
      completed: "stroke-emerald-500",
      cancelled: "stroke-rose-500",
    }[status] || "stroke-slate-400"
  );
}

async function loadDashboard() {
  isLoading.value = true;
  errorMessage.value = "";
  chartReady.value = false;

  try {
    const response = await fetchDashboardSummary();
    dashboard.value = response.data;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal memuat ringkasan dashboard.";
  } finally {
    isLoading.value = false;

    // Jalankan animasi donat sekali setelah data tampil
    await nextTick();
    requestAnimationFrame(() => {
      chartReady.value = true;
    });
  }
}

// ---------- Grafik penjualan ----------
// Data harian dihitung dari transaksi lunas pada laporan penjualan.
// Tinggi tetap; lebar mengikuti kotak grafik agar teks tidak ikut membesar
const CHART_H = 200;
const PAD_L = 48;
const PAD_R = 28;
const PAD_T = 12;
const PAD_B = 28;

const chartBox = ref(null);
const chartWidth = ref(720);
let resizeObserver = null;
const MAX_REPORT_PAGES = 50;

const rangeOptions = [
  { value: 7, label: "7 hari" },
  { value: 30, label: "30 hari" },
];

const chartRange = ref(7);
const chartDays = ref([]);
const chartLoading = ref(true);
const chartError = ref("");
const chartTruncated = ref(false);
const hoverIndex = ref(null);

const shortDateFormatter = new Intl.DateTimeFormat("id-ID", {
  day: "numeric",
  month: "short",
});

const fullDateFormatter = new Intl.DateTimeFormat("id-ID", {
  weekday: "long",
  day: "numeric",
  month: "long",
});

const compactFormatter = new Intl.NumberFormat("id-ID", {
  notation: "compact",
  maximumFractionDigits: 1,
});

function localDateString(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

function formatPrice(value) {
  return currencyFormatter.format(Number(value || 0));
}

function niceMax(value) {
  if (value <= 0) return 1;

  const power = Math.pow(10, Math.floor(Math.log10(value)));
  const ratio = value / power;
  const nice = ratio <= 1 ? 1 : ratio <= 2 ? 2 : ratio <= 5 ? 5 : 10;

  return nice * power;
}

async function loadSalesChart() {
  chartLoading.value = true;
  chartError.value = "";
  chartTruncated.value = false;
  hoverIndex.value = null;

  const now = new Date();
  const days = [];

  for (let i = chartRange.value - 1; i >= 0; i--) {
    const date = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
    days.push({ key: localDateString(date), date, total: 0, count: 0 });
  }

  const byKey = Object.fromEntries(days.map((day) => [day.key, day]));

  try {
    let page = 1;
    let lastPage = 1;

    do {
      const response = await fetchSalesReport({
        start_date: days[0].key,
        end_date: days[days.length - 1].key,
        page,
      });

      (response.data?.transactions || []).forEach((transaction) => {
        const day = byKey[localDateString(new Date(transaction.created_at))];

        if (day) {
          day.total += Number(transaction.total || 0);
          day.count += 1;
        }
      });

      lastPage = response.meta?.last_page || 1;
      page += 1;
    } while (page <= lastPage && page <= MAX_REPORT_PAGES);

    chartTruncated.value = lastPage > MAX_REPORT_PAGES;
    chartDays.value = days;
  } catch (error) {
    chartDays.value = [];
    chartError.value =
      error.response?.data?.message || "Gagal memuat grafik penjualan.";
  } finally {
    chartLoading.value = false;
  }
}

function setRange(value) {
  if (chartRange.value === value) return;

  chartRange.value = value;
  loadSalesChart();
}

const chart = computed(() => {
  const days = chartDays.value;
  const count = days.length;
  const innerW = chartWidth.value - PAD_L - PAD_R;
  const innerH = CHART_H - PAD_T - PAD_B;
  const max = niceMax(Math.max(0, ...days.map((day) => day.total)));
  const step = count > 1 ? innerW / (count - 1) : 0;
  const baseY = PAD_T + innerH;

  const points = days.map((day, index) => ({
    ...day,
    x: PAD_L + index * step,
    y: PAD_T + innerH * (1 - day.total / max),
  }));

  const line = points
    .map((p, i) => `${i ? "L" : "M"}${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
    .join(" ");

  const area = count
    ? `${line} L${points[count - 1].x.toFixed(1)} ${baseY} L${points[0].x.toFixed(1)} ${baseY} Z`
    : "";

  const grid = [0, 1, 2, 3, 4].map((k) => ({
    y: PAD_T + innerH * (1 - k / 4),
    label: k === 0 ? "0" : compactFormatter.format((max * k) / 4),
  }));

  return { points, line, area, grid, step, innerH };
});

const labelEvery = computed(() => (chartRange.value <= 7 ? 1 : 5));

const chartSummary = computed(() => {
  const days = chartDays.value;
  const total = days.reduce((sum, day) => sum + day.total, 0);
  const transactions = days.reduce((sum, day) => sum + day.count, 0);
  const best = days.reduce(
    (top, day) => (day.total > (top?.total ?? 0) ? day : top),
    null,
  );

  return {
    total,
    transactions,
    average: days.length ? total / days.length : 0,
    best,
  };
});

const hoverPoint = computed(() =>
  hoverIndex.value === null ? null : chart.value.points[hoverIndex.value],
);

const tooltipStyle = computed(() => {
  if (!hoverPoint.value) return {};

  const left = Math.min(
    Math.max((hoverPoint.value.x / chartWidth.value) * 100, 12),
    88,
  );
  const top = (hoverPoint.value.y / CHART_H) * 100;

  return { left: `${left}%`, top: `calc(${top}% - 14px)` };
});

function refreshAll() {
  loadDashboard();
  loadSalesChart();
}

onMounted(() => {
  loadDashboard();
  loadSalesChart();

  if (chartBox.value && "ResizeObserver" in window) {
    resizeObserver = new ResizeObserver((entries) => {
      const width = Math.round(entries[0].contentRect.width);

      if (width > 0) chartWidth.value = Math.max(320, width);
    });
    resizeObserver.observe(chartBox.value);
  }
});

onBeforeUnmount(() => resizeObserver?.disconnect());
</script>

<template>
  <div class="w-full space-y-6 pb-6">
    <!-- Header -->
    <div
      class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
      <div>
        <p class="text-sm text-slate-500 dark:text-[#91AA98]">{{ currentDate }}</p>
        <h1
          class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1] sm:text-3xl"
        >
          {{ greeting
          }}<template v-if="auth.user?.name">, {{ auth.user.name }}</template>
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Berikut perkembangan toko DailyMart hari ini.
        </p>
      </div>

      <button
        type="button"
        :disabled="isLoading || chartLoading"
        class="inline-flex items-center gap-2 self-start rounded-lg border border-slate-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:self-auto"
        @click="refreshAll"
      >
        <svg
          class="h-4 w-4"
          :class="{ 'animate-spin': isLoading || chartLoading }"
          viewBox="0 0 20 20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6" />
          <path d="M16.5 3.5v3h-3" />
        </svg>
        {{ isLoading || chartLoading ? "Memuat..." : "Muat ulang" }}
      </button>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage"
      role="alert"
      class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 dark:bg-red-950/30 px-4 py-3 text-sm text-red-800"
    >
      <svg
        class="mt-0.5 h-4 w-4 shrink-0 text-red-500"
        viewBox="0 0 20 20"
        fill="currentColor"
        aria-hidden="true"
      >
        <path
          fill-rule="evenodd"
          d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm0-11a.9.9 0 0 1 .9.9v3.2a.9.9 0 1 1-1.8 0V7.9A.9.9 0 0 1 10 7Zm0 7.6a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"
          clip-rule="evenodd"
        />
      </svg>
      <div>
        <p class="font-medium">Data dashboard gagal dimuat</p>
        <p class="mt-0.5">{{ errorMessage }}</p>
        <button
          type="button"
          class="mt-2 font-medium underline underline-offset-2"
          @click="loadDashboard"
        >
          Coba lagi
        </button>
      </div>
    </div>

    <section class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
      <!-- Kartu utama: penjualan -->
      <div
        class="relative isolate flex flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-emerald-950 to-emerald-700 p-6 text-white shadow-lg shadow-emerald-900/20 sm:p-8"
      >
        <div
          class="pointer-events-none absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full border-[40px] border-white/5"
        ></div>
        <div
          class="pointer-events-none absolute -bottom-24 right-24 -z-10 h-64 w-64 rounded-full bg-emerald-400/20 blur-3xl"
        ></div>

        <div class="flex items-start justify-between gap-4">
          <div>
            <p class="text-sm font-medium text-emerald-200">Total penjualan</p>
            <div
              v-if="isLoading"
              class="mt-3 h-12 w-72 max-w-full animate-pulse rounded-lg bg-white/10"
            ></div>
            <p
              v-else
              class="mt-2 break-words text-4xl font-semibold tabular-nums tracking-tight sm:text-5xl"
            >
              {{ salesValue }}
            </p>
            <p class="mt-2 text-sm text-emerald-200/80">
              Dari pembayaran yang sudah lunas
            </p>
          </div>

          <RouterLink
            to="/admin/reports/sales"
            class="hidden shrink-0 items-center gap-1.5 rounded-lg bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-emerald-900 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-900 sm:inline-flex"
          >
            Lihat laporan
            <svg
              class="h-4 w-4"
              viewBox="0 0 20 20"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="m8 5 5 5-5 5" />
            </svg>
          </RouterLink>
        </div>

        <div class="mt-8 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <RouterLink
            v-for="item in miniStats"
            :key="item.label"
            :to="item.link"
            class="group rounded-xl border border-white/10 bg-white/[0.07] p-4 backdrop-blur-sm transition hover:bg-white/[0.12] focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
          >
            <div class="flex items-center gap-2 text-sm text-emerald-200">
              <svg
                v-if="item.icon === 'box'"
                class="h-4 w-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path d="m12 3 9 5-9 5-9-5 9-5Z" />
                <path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9" />
              </svg>
              <svg
                v-else-if="item.icon === 'shopping'"
                class="h-4 w-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path
                  d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.4L22 8H6"
                />
                <circle cx="10" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
              </svg>
              <svg
                v-else-if="item.icon === 'users'"
                class="h-4 w-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <circle cx="9" cy="8" r="3.5" />
                <path
                  d="M2.5 20v-1.5a6.5 6.5 0 0 1 13 0V20M16 5a3.5 3.5 0 0 1 0 7m2 2a5 5 0 0 1 3.5 4.8V20"
                />
              </svg>
              {{ item.label }}
            </div>
            <div
              v-if="isLoading"
              class="mt-3 h-7 w-16 animate-pulse rounded bg-white/10"
            ></div>
            <p
              v-else
              class="mt-2 text-2xl font-semibold tabular-nums tracking-tight"
            >
              {{ item.value }}
            </p>
          </RouterLink>
        </div>
      </div>

      <!-- Donat: status pesanan -->
      <div class="rounded-2xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
              Status pesanan
            </h2>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-[#91AA98]">
              Sebaran seluruh pesanan.
            </p>
          </div>
          <RouterLink
            to="/admin/orders"
            class="rounded-lg border border-slate-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322]"
          >
            Semua pesanan
          </RouterLink>
        </div>

        <div
          v-if="isLoading"
          class="mt-6 flex animate-pulse flex-col items-center gap-6 sm:flex-row"
        >
          <div class="h-40 w-40 rounded-full bg-slate-200 dark:bg-[#153322]"></div>
          <div class="w-full space-y-3">
            <div v-for="n in 5" :key="n" class="h-4 rounded bg-slate-200 dark:bg-[#153322]"></div>
          </div>
        </div>

        <div
          v-else
          class="mt-6 flex flex-col items-center gap-6 sm:flex-row xl:flex-col 2xl:flex-row"
        >
          <div class="relative h-40 w-40 shrink-0">
            <svg
              viewBox="0 0 36 36"
              class="h-full w-full"
              role="img"
              :aria-label="`Total ${statusTotal} pesanan`"
            >
              <g transform="rotate(-90 18 18)">
                <circle
                  cx="18"
                  cy="18"
                  r="15.915"
                  fill="none"
                  stroke-width="4"
                  class="stroke-slate-100 dark:stroke-[#244632]"
                />
                <circle
                  v-for="segment in donutSegments"
                  :key="segment.status"
                  cx="18"
                  cy="18"
                  r="15.915"
                  fill="none"
                  stroke-width="4"
                  :class="[
                    statusStroke(segment.status),
                    'transition-[stroke-dasharray] duration-700 ease-out',
                  ]"
                  :stroke-dasharray="
                    chartReady
                      ? `${Math.max(segment.percent - (donutSegments.length > 1 ? 0.8 : 0), 0)} ${100 - Math.max(segment.percent - (donutSegments.length > 1 ? 0.8 : 0), 0)}`
                      : '0 100'
                  "
                  :stroke-dashoffset="-segment.start"
                />
              </g>
            </svg>
            <div
              class="absolute inset-0 flex flex-col items-center justify-center"
            >
              <span
                class="text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
              >
                {{ numberFormatter.format(statusTotal) }}
              </span>
              <span class="text-xs text-slate-500 dark:text-[#91AA98]">pesanan</span>
            </div>
          </div>

          <ul class="w-full space-y-2.5">
            <li
              v-for="item in orderStatusRows"
              :key="item.status"
              class="flex items-center justify-between gap-3 text-sm"
            >
              <span class="inline-flex items-center gap-2.5 text-slate-700 dark:text-[#D1E3D5]">
                <span
                  class="h-2.5 w-2.5 rounded-full"
                  :class="statusColor(item.status)"
                ></span>
                {{ item.label }}
              </span>
              <span class="font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]">
                {{ numberFormatter.format(item.total) }}
                <span
                  class="ml-1 w-9 text-right text-xs font-normal text-slate-400 dark:text-[#789381]"
                >
                  {{
                    statusTotal
                      ? Math.round((item.total / statusTotal) * 100)
                      : 0
                  }}%
                </span>
              </span>
            </li>
          </ul>
        </div>

        <p
          v-if="!isLoading && statusTotal === 0"
          class="mt-4 rounded-lg bg-slate-50 dark:bg-[#10251A] px-4 py-3 text-center text-sm text-slate-500 dark:text-[#91AA98]"
        >
          Belum ada data pesanan.
        </p>
      </div>
    </section>

    <!-- Grafik penjualan -->
    <section class="rounded-2xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
            Grafik penjualan
          </h2>
          <p class="mt-0.5 text-sm text-slate-500 dark:text-[#91AA98]">
            Penjualan harian dari transaksi yang sudah lunas.
          </p>
        </div>

        <div
          class="inline-flex rounded-lg border border-slate-200 dark:border-[#244632] bg-slate-50 dark:bg-[#10251A] p-0.5"
          role="group"
          aria-label="Rentang waktu grafik"
        >
          <button
            v-for="option in rangeOptions"
            :key="option.value"
            type="button"
            :aria-pressed="chartRange === option.value"
            class="rounded-md px-3 py-1.5 text-xs font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
            :class="
              chartRange === option.value
                ? 'bg-white dark:bg-[#0B1B12] text-slate-900 dark:text-[#F0F7F1] shadow-sm'
                : 'text-slate-500 dark:text-[#91AA98] hover:text-emerald-700 dark:hover:text-emerald-300'"
            @click="setRange(option.value)"
          >
            {{ option.label }}
          </button>
        </div>
      </div>

      <dl class="mt-5 grid gap-4 sm:grid-cols-3">
        <div>
          <dt class="text-xs text-slate-500 dark:text-[#91AA98]">
            Total {{ chartRange }} hari terakhir
          </dt>
          <dd
            v-if="chartLoading"
            class="mt-1.5 h-7 w-32 animate-pulse rounded bg-slate-200 dark:bg-[#153322]"
          ></dd>
          <dd
            v-else
            class="mt-1 text-xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
          >
            {{ formatPrice(chartSummary.total) }}
          </dd>
        </div>
        <div>
          <dt class="text-xs text-slate-500 dark:text-[#91AA98]">Rata-rata per hari</dt>
          <dd
            v-if="chartLoading"
            class="mt-1.5 h-7 w-28 animate-pulse rounded bg-slate-200 dark:bg-[#153322]"
          ></dd>
          <dd
            v-else
            class="mt-1 text-xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
          >
            {{ formatPrice(chartSummary.average) }}
          </dd>
        </div>
        <div>
          <dt class="text-xs text-slate-500 dark:text-[#91AA98]">Hari terbaik</dt>
          <dd
            v-if="chartLoading"
            class="mt-1.5 h-7 w-28 animate-pulse rounded bg-slate-200 dark:bg-[#153322]"
          ></dd>
          <dd
            v-else-if="chartSummary.best"
            class="mt-1 text-xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]"
          >
            {{ shortDateFormatter.format(chartSummary.best.date) }}
            <span class="ml-1 text-sm font-normal tabular-nums text-slate-500 dark:text-[#91AA98]">
              {{ formatPrice(chartSummary.best.total) }}
            </span>
          </dd>
          <dd v-else class="mt-1 text-xl font-semibold text-slate-400 dark:text-[#789381]">-</dd>
        </div>
      </dl>

      <div ref="chartBox">
        <div
          v-if="chartLoading"
          class="mt-6 h-[200px] animate-pulse rounded-xl bg-slate-100 dark:bg-[#10251A]"
          aria-busy="true"
        ></div>

        <div
          v-else-if="chartError"
          role="alert"
          class="mt-6 rounded-lg border border-red-200 bg-red-50 dark:bg-red-950/30 px-4 py-6 text-center text-sm text-red-800"
        >
          {{ chartError }}
          <button
            type="button"
            class="ml-1 font-medium text-red-700 underline underline-offset-2 dark:text-red-300"
            @click="loadSalesChart"
          >
            Coba lagi
          </button>
        </div>

        <p
          v-else-if="chartSummary.total === 0"
          class="mt-6 rounded-xl bg-slate-50 dark:bg-[#10251A] px-4 py-14 text-center text-sm text-slate-500 dark:text-[#91AA98]"
        >
          Belum ada penjualan lunas dalam {{ chartRange }} hari terakhir.
        </p>

        <div v-else class="relative mt-6" @mouseleave="hoverIndex = null">
          <svg
            :viewBox="`0 0 ${chartWidth} ${CHART_H}`"
            :width="chartWidth"
            :height="CHART_H"
            class="block text-emerald-700"
            role="img"
            :aria-label="`Grafik penjualan ${chartRange} hari terakhir, total ${formatPrice(chartSummary.total)}`"
          >
            <defs>
              <linearGradient id="sales-fill" x1="0" y1="0" x2="0" y2="1">
                <stop
                  offset="0"
                  stop-color="currentColor"
                  stop-opacity="0.22"
                />
                <stop offset="1" stop-color="currentColor" stop-opacity="0" />
              </linearGradient>
            </defs>

            <g v-for="(g, index) in chart.grid" :key="index">
              <line
                :x1="PAD_L"
                :x2="chartWidth - PAD_R"
                :y1="g.y"
                :y2="g.y"
                :class="index === 0 ? 'stroke-slate-300 dark:stroke-[#45634f]' : 'stroke-slate-100 dark:stroke-[#244632]'"
              />
              <text
                :x="PAD_L - 8"
                :y="g.y + 4"
                text-anchor="end"
                font-size="11"
                class="fill-slate-400 dark:fill-[#789381]"
              >
                {{ g.label }}
              </text>
            </g>

            <path :d="chart.area" fill="url(#sales-fill)" />
            <path
              :d="chart.line"
              fill="none"
              stroke="currentColor"
              stroke-width="2.5"
              stroke-linejoin="round"
              stroke-linecap="round"
            />

            <line
              v-if="hoverPoint"
              :x1="hoverPoint.x"
              :x2="hoverPoint.x"
              :y1="PAD_T"
              :y2="PAD_T + chart.innerH"
              stroke-dasharray="3 3"
              class="stroke-slate-300 dark:stroke-[#45634f]"
            />

            <template v-for="(p, i) in chart.points" :key="p.key">
              <circle
                v-if="chart.points.length <= 7 || hoverIndex === i"
                :cx="p.x"
                :cy="p.y"
                :r="hoverIndex === i ? 5 : 3.5"
                fill="white"
                stroke="currentColor"
                stroke-width="2"
              />
              <text
                v-if="i % labelEvery === 0"
                :x="p.x"
                :y="CHART_H - 10"
                text-anchor="middle"
                font-size="11"
                class="fill-slate-500 dark:fill-[#91AA98]"
              >
                {{ shortDateFormatter.format(p.date) }}
              </text>
              <rect
                :x="p.x - chart.step / 2"
                :y="PAD_T"
                :width="chart.step"
                :height="chart.innerH"
                fill="transparent"
                @mouseenter="hoverIndex = i"
              />
            </template>
          </svg>

          <div
            v-if="hoverPoint"
            class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg bg-slate-900 px-3 py-2 text-xs text-white shadow-lg"
            :style="tooltipStyle"
          >
            <p class="text-slate-300">
              {{ fullDateFormatter.format(hoverPoint.date) }}
            </p>
            <p class="mt-0.5 text-sm font-semibold tabular-nums">
              {{ formatPrice(hoverPoint.total) }}
            </p>
            <p class="text-slate-400 dark:text-[#789381]">{{ hoverPoint.count }} transaksi</p>
          </div>
        </div>
      </div>

      <p v-if="chartTruncated" class="mt-3 text-xs text-amber-700 dark:text-amber-300">
        Data sangat banyak, grafik hanya memuat {{ MAX_REPORT_PAGES }} halaman
        pertama dari laporan.
      </p>
    </section>

    <!-- Akses cepat -->
    <section>
      <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">Akses cepat</h2>
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <RouterLink
          v-for="link in quickLinks"
          :key="link.to"
          :to="link.to"
          class="group flex items-center gap-4 rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-4 shadow-sm transition hover:border-emerald-400 dark:hover:border-emerald-500/50 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
        >
          <div
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition-colors group-hover:text-white"
            :class="link.tone"
          >
            <svg
              v-if="link.icon === 'box'"
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="m12 3 9 5-9 5-9-5 9-5Z" />
              <path d="m3 8 9 5 9-5M3 8v9l9 5 9-5V8M12 13v9" />
            </svg>
            <svg
              v-else-if="link.icon === 'grid'"
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <rect x="3" y="3" width="8" height="8" rx="2" />
              <rect x="13" y="3" width="8" height="8" rx="2" />
              <rect x="3" y="13" width="8" height="8" rx="2" />
              <rect x="13" y="13" width="8" height="8" rx="2" />
            </svg>
            <svg
              v-else-if="link.icon === 'user'"
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <circle cx="12" cy="8" r="3.5" />
              <path d="M4 21v-1.5a8 8 0 0 1 16 0V21" />
            </svg>
            <svg
              v-else-if="link.icon === 'chart'"
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M4 19V5m0 14h17M8 15v-4m5 4V7m5 8v-6" />
            </svg>
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-slate-900 dark:text-[#F0F7F1]">
              {{ link.title }}
            </p>
            <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-[#91AA98]">
              {{ link.description }}
            </p>
          </div>
          <svg
            class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-500"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="m8 5 5 5-5 5" />
          </svg>
        </RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>

/* ===== Masuk berurutan ===== */
.space-y-6 > * { animation: rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) backwards; }
.space-y-6 > :nth-child(2) { animation-delay: 0.08s; }
.space-y-6 > :nth-child(3) { animation-delay: 0.16s; }
.space-y-6 > :nth-child(4) { animation-delay: 0.24s; }

/* ===== Kartu penjualan: aurora, cincin emas, kilau ===== */
.isolate {
  background-size: 220% 220%;
  animation: aurora 12s ease-in-out infinite alternate;
  box-shadow: 0 24px 48px -24px rgb(6 78 59 / 70%), inset 0 0 0 1px rgb(217 180 91 / 28%);
}
.isolate::after {
  content: "";
  position: absolute;
  inset: 0;
  z-index: -1;
  background: linear-gradient(110deg, transparent 40%, rgb(241 213 133 / 16%) 50%, transparent 60%);
  transform: translateX(-100%);
  animation: sweep 8s ease-in-out infinite;
  pointer-events: none;
}
.isolate > div:first-child { border-top-color: rgb(217 180 91 / 35%); animation: spin 24s linear infinite; }
.isolate > div:nth-child(2) { animation: float 7s ease-in-out infinite alternate; }
.isolate p.tabular-nums { animation: rise 0.8s cubic-bezier(0.22, 1, 0.36, 1) backwards; }
.isolate a[href="/admin/reports/sales"] { background: #fff; }

.isolate .grid > a {
  animation: rise 0.6s 0.2s backwards;
  transition: transform 0.35s, background-color 0.35s, border-color 0.35s;
}
.isolate .grid > a:nth-child(2) { animation-delay: 0.28s; }
.isolate .grid > a:nth-child(3) { animation-delay: 0.36s; }
.isolate .grid > a:nth-child(4) { animation-delay: 0.44s; }
.isolate .grid > a:hover { transform: translateY(-5px); border-color: rgb(241 213 133 / 60%); }

/* ===== Donat ===== */
svg[viewBox="0 0 36 36"] { transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1); }
svg[viewBox="0 0 36 36"]:hover { transform: scale(1.07) rotate(4deg); }
ul > li { animation: slide 0.5s 0.15s backwards; transition: transform 0.3s; }
ul > li:nth-child(2) { animation-delay: 0.22s; }
ul > li:nth-child(3) { animation-delay: 0.29s; }
ul > li:nth-child(4) { animation-delay: 0.36s; }
ul > li:nth-child(5) { animation-delay: 0.43s; }
ul > li:hover { transform: translateX(4px); }

/* ===== Grafik: garis tergambar dari kiri ===== */
svg[role="img"] > path { animation: reveal 1.6s cubic-bezier(0.65, 0, 0.35, 1) backwards; }
svg[role="img"] > path[stroke-width="2.5"] { filter: drop-shadow(0 5px 6px rgb(4 120 87 / 35%)); }
svg[role="img"] > circle { animation: fade 0.4s 1.2s backwards; transition: r 0.2s; }
.pointer-events-none.z-10 { animation: fade 0.2s; transition: left 0.2s ease, top 0.2s ease; }

/* ===== Kartu dan akses cepat ===== */
section.rounded-2xl,
section > div.rounded-2xl:not(.isolate) { transition: box-shadow 0.4s; }
section.rounded-2xl:hover,
section > div.rounded-2xl:not(.isolate):hover { box-shadow: 0 18px 36px -22px rgb(6 95 70 / 45%); }

section:last-child .grid > a {
  position: relative;
  overflow: hidden;
  animation: rise 0.6s 0.3s backwards;
  transition: transform 0.35s, box-shadow 0.35s, border-color 0.35s;
}
section:last-child .grid > a:nth-child(2) { animation-delay: 0.37s; }
section:last-child .grid > a:nth-child(3) { animation-delay: 0.44s; }
section:last-child .grid > a:nth-child(4) { animation-delay: 0.51s; }
section:last-child .grid > a::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 2px;
  background: linear-gradient(90deg, #10b981, #d9b45b);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.45s;
}
section:last-child .grid > a:hover { transform: translateY(-5px); }
section:last-child .grid > a:hover::before { transform: scaleX(1); }
section:last-child .grid > a > div:first-child { transition: transform 0.4s, background-color 0.3s, color 0.3s; }
section:last-child .grid > a:hover > div:first-child { transform: rotate(-8deg) scale(1.1); }

/* ===== Keyframes ===== */
@keyframes rise { from { opacity: 0; transform: translateY(18px); } }
@keyframes slide { from { opacity: 0; transform: translateX(14px); } }
@keyframes fade { from { opacity: 0; } }
@keyframes aurora { from { background-position: 0% 0%; } to { background-position: 100% 100%; } }
@keyframes sweep { 55%, 100% { transform: translateX(100%); } }
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes float { to { transform: translate(-60px, -30px) scale(1.25); } }
@keyframes reveal { from { clip-path: inset(-10% 100% -10% 0); } to { clip-path: inset(-10% 0 -10% 0); } }

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
}

</style>
