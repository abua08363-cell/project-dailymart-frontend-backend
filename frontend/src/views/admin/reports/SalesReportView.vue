<script setup>
import { onMounted, ref } from "vue";
import { fetchSalesReport } from "../../../api/reports";

function localDateString(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

const today = new Date();
const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);

const startDate = ref(localDateString(firstDay));
const endDate = ref(localDateString(today));

const report = ref(null);
const meta = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});

const loading = ref(false);
const errorMessage = ref("");

const currencyFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

const numberFormatter = new Intl.NumberFormat("id-ID");

const statusLabels = {
  pending: "Menunggu",
  processing: "Diproses",
  shipped: "Dikirim",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};

const statusDots = {
  pending: "bg-amber-500",
  processing: "bg-sky-500",
  shipped: "bg-teal-500",
  completed: "bg-emerald-500",
  cancelled: "bg-red-500",
};

const paymentLabels = {
  qris: "QRIS",
  bank_transfer: "Transfer Bank",
  cod: "COD",
};

function formatPrice(value) {
  return currencyFormatter.format(Number(value || 0));
}

function formatDate(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  });
}

function paymentLabel(method) {
  return paymentLabels[method] || method || "Lainnya";
}

function percentOf(value, group) {
  const sum = Object.values(group || {}).reduce(
    (acc, item) => acc + Number(item || 0),
    0,
  );

  return sum ? Math.round((Number(value) / sum) * 100) : 0;
}

async function loadReport(page = 1) {
  if (startDate.value && endDate.value && startDate.value > endDate.value) {
    errorMessage.value = "Tanggal awal tidak boleh melewati tanggal akhir.";
    return;
  }

  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchSalesReport({
      start_date: startDate.value,
      end_date: endDate.value,
      page,
    });

    report.value = response.data;
    meta.value = response.meta || {
      current_page: 1,
      last_page: 1,
      total: 0,
    };
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal memuat laporan penjualan.";
  } finally {
    loading.value = false;
  }
}

onMounted(() => loadReport());
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1
          class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          Laporan Penjualan
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Pantau transaksi dan omzet penjualan berdasarkan periode.
        </p>
      </div>

      <button
        type="button"
        :disabled="loading"
        @click="loadReport(meta.current_page)"
        class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
      >
        <svg
          class="h-4 w-4"
          :class="{ 'animate-spin': loading }"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
        >
          <path d="M20 7v5h-5" />
          <path d="M20 12a8 8 0 1 1-2.34-5.66L20 12" />
        </svg>
        Muat ulang
      </button>
    </div>

    <!-- Filter -->
    <div
      class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
    >
      <form
        class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end"
        @submit.prevent="loadReport(1)"
      >
        <div>
          <label
            for="start-date"
            class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
          >
            Dari tanggal
          </label>
          <input
            id="start-date"
            v-model="startDate"
            type="date"
            required
            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#F0F7F1]"
          />
        </div>

        <div>
          <label
            for="end-date"
            class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
          >
            Sampai tanggal
          </label>
          <input
            id="end-date"
            v-model="endDate"
            type="date"
            required
            :min="startDate"
            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#F0F7F1]"
          />
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/50 disabled:cursor-not-allowed disabled:opacity-60"
        >
          <svg
            v-if="loading"
            class="h-4 w-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
          >
            <circle
              cx="12"
              cy="12"
              r="9"
              stroke="currentColor"
              stroke-opacity="0.3"
              stroke-width="3"
            />
            <path
              d="M21 12a9 9 0 0 0-9-9"
              stroke="currentColor"
              stroke-width="3"
              stroke-linecap="round"
            />
          </svg>
          {{ loading ? "Memuat..." : "Tampilkan laporan" }}
        </button>
      </form>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage"
      role="alert"
      class="mb-5 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-200"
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
      <p>{{ errorMessage }}</p>
    </div>

    <!-- Summary cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <div
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      >
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">
          Total pesanan
        </p>
        <div
          v-if="loading"
          class="mt-3 h-8 w-24 animate-pulse rounded bg-slate-200 dark:bg-[#153322]"
        ></div>
        <p
          v-else
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ numberFormatter.format(report?.total_orders ?? 0) }}
        </p>
        <p class="mt-2 text-xs text-slate-500 dark:text-[#91AA98]">
          Semua status pesanan
        </p>
      </div>

      <div
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      >
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">
          Transaksi lunas
        </p>
        <div
          v-if="loading"
          class="mt-3 h-8 w-24 animate-pulse rounded bg-slate-200 dark:bg-[#153322]"
        ></div>
        <p
          v-else
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ numberFormatter.format(report?.paid_orders ?? 0) }}
        </p>
        <p class="mt-2 text-xs text-slate-500 dark:text-[#91AA98]">
          Pembayaran berstatus lunas
        </p>
      </div>

      <div
        class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm sm:col-span-2 xl:col-span-1 dark:border-emerald-700/60 dark:bg-[#122D1E]"
      >
        <p class="text-sm font-medium text-emerald-900 dark:text-emerald-200">
          Total omzet
        </p>
        <div
          v-if="loading"
          class="mt-3 h-8 w-40 animate-pulse rounded bg-emerald-100 dark:bg-[#193C29]"
        ></div>
        <p
          v-else
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-emerald-700 dark:text-emerald-300"
        >
          {{ formatPrice(report?.total_sales) }}
        </p>
        <p class="mt-2 text-xs text-emerald-800/80 dark:text-[#98B9A3]">
          Tidak termasuk pembayaran yang belum lunas
        </p>
      </div>
    </div>

    <!-- Breakdown -->
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
      <section
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      >
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
          Status pesanan
        </h2>

        <div v-if="loading" class="mt-4 space-y-3 animate-pulse">
          <div
            v-for="n in 4"
            :key="n"
            class="h-5 rounded bg-slate-200 dark:bg-[#153322]"
          ></div>
        </div>

        <ul
          v-else-if="Object.keys(report?.order_statuses || {}).length"
          class="mt-3 divide-y divide-slate-100 dark:divide-[#1B3826]"
        >
          <li
            v-for="(total, status) in report.order_statuses"
            :key="status"
            class="flex items-center justify-between py-3 text-sm"
          >
            <span
              class="inline-flex items-center gap-2.5 text-slate-700 dark:text-[#D1E3D5]"
            >
              <span
                class="h-2 w-2 rounded-full"
                :class="statusDots[status] || 'bg-slate-400'"
              ></span>
              {{ statusLabels[status] || status }}
            </span>
            <span
              class="font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
            >
              {{ numberFormatter.format(total) }}
            </span>
          </li>
        </ul>

        <p v-else class="mt-4 text-sm text-slate-500 dark:text-[#91AA98]">
          Belum ada data pesanan pada periode ini.
        </p>
      </section>

      <section
        class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      >
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
          Metode pembayaran
        </h2>

        <div v-if="loading" class="mt-4 space-y-3 animate-pulse">
          <div
            v-for="n in 3"
            :key="n"
            class="h-8 rounded bg-slate-200 dark:bg-[#153322]"
          ></div>
        </div>

        <ul
          v-else-if="Object.keys(report?.payment_methods || {}).length"
          class="mt-4 space-y-4"
        >
          <li v-for="(total, method) in report.payment_methods" :key="method">
            <div class="mb-1.5 flex items-center justify-between text-sm">
              <span class="text-slate-700 dark:text-[#D1E3D5]">{{
                paymentLabel(method)
              }}</span>
              <span
                class="font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
              >
                {{ numberFormatter.format(total) }} transaksi
                <span
                  class="ml-1 font-normal text-slate-500 dark:text-[#91AA98]"
                >
                  ({{ percentOf(total, report.payment_methods) }}%)
                </span>
              </span>
            </div>
            <div
              class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-[#10251A]"
            >
              <div
                class="h-full rounded-full bg-emerald-500"
                :style="{
                  width: percentOf(total, report.payment_methods) + '%',
                }"
              ></div>
            </div>
          </li>
        </ul>

        <p v-else class="mt-4 text-sm text-slate-500 dark:text-[#91AA98]">
          Belum ada transaksi lunas pada periode ini.
        </p>
      </section>
    </div>

    <!-- Transactions -->
    <section
      class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
    >
      <div class="border-b border-slate-200 px-5 py-4 dark:border-[#244632]">
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
          Rincian transaksi lunas
        </h2>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-[#91AA98]">
          Daftar transaksi yang pembayarannya sudah dikonfirmasi.
        </p>
      </div>

      <div class="overflow-x-auto">
        <table
          class="w-full min-w-[750px] divide-y divide-slate-200 text-left text-sm dark:divide-[#1B3826]"
        >
          <thead
            class="bg-slate-50 text-slate-600 dark:bg-[#10251A] dark:text-[#91AA98]"
          >
            <tr>
              <th scope="col" class="px-5 py-3 font-medium">Nomor pesanan</th>
              <th scope="col" class="px-5 py-3 font-medium">Pelanggan</th>
              <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
              <th scope="col" class="px-5 py-3 font-medium">Metode</th>
              <th scope="col" class="px-5 py-3 text-right font-medium">
                Total
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100 dark:divide-[#1B3826]">
            <template v-if="loading">
              <tr v-for="n in 5" :key="`sk-${n}`" class="animate-pulse">
                <td v-for="c in 5" :key="c" class="px-5 py-4">
                  <div
                    class="h-3.5 rounded bg-slate-200 dark:bg-[#153322]"
                    :class="c === 5 ? 'ml-auto w-20' : 'w-28'"
                  ></div>
                </td>
              </tr>
            </template>

            <tr v-else-if="!report?.transactions?.length">
              <td colspan="5" class="px-5 py-14 text-center">
                <p
                  class="text-sm font-medium text-slate-900 dark:text-[#F0F7F1]"
                >
                  Tidak ada transaksi lunas
                </p>
                <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
                  Coba ubah rentang tanggal untuk melihat transaksi lain.
                </p>
              </td>
            </tr>

            <template v-else>
              <tr
                v-for="transaction in report.transactions"
                :key="transaction.id"
                class="transition-colors hover:bg-emerald-50 dark:hover:bg-[#153322]/70"
              >
                <td class="px-5 py-3.5">
                  <span
                    class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs font-medium text-slate-800 dark:bg-[#10251A] dark:text-[#D1E3D5]"
                  >
                    {{ transaction.order_number }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-slate-900 dark:text-[#F0F7F1]">
                  {{ transaction.customer_name }}
                </td>
                <td class="px-5 py-3.5 text-slate-600 dark:text-[#91AA98]">
                  {{ formatDate(transaction.created_at) }}
                </td>
                <td class="px-5 py-3.5">
                  <span
                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-[#10251A] dark:text-[#D1E3D5]"
                  >
                    {{ paymentLabel(transaction.payment_method) }}
                  </span>
                </td>
                <td
                  class="px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
                >
                  {{ formatPrice(transaction.total) }}
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div
        v-if="meta.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/60 px-5 py-3 text-sm dark:border-[#244632] dark:bg-[#10251A]/70"
      >
        <p class="text-slate-500 dark:text-[#91AA98]">
          Total
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            numberFormatter.format(meta.total)
          }}</span>
          transaksi &middot; Halaman
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            meta.current_page
          }}</span>
          dari
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            meta.last_page
          }}</span>
        </p>

        <div class="flex gap-2">
          <button
            type="button"
            :disabled="loading || meta.current_page <= 1"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 shadow-sm transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
            @click="loadReport(meta.current_page - 1)"
          >
            Sebelumnya
          </button>
          <button
            type="button"
            :disabled="loading || meta.current_page >= meta.last_page"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 shadow-sm transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
            @click="loadReport(meta.current_page + 1)"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </section>
  </div>
</template>
