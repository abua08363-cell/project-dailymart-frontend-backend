<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { fetchOrders } from "../../../api/orders";

const router = useRouter();

const orders = ref([]);
const loading = ref(false);
const errorMessage = ref("");
const search = ref("");
const statusFilter = ref("all");

const meta = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});

const formatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

function formatPrice(value) {
  return formatter.format(Number(value || 0));
}

function formatDate(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  });
}

function statusLabel(status) {
  const labels = {
    pending: "Menunggu",
    processing: "Diproses",
    shipped: "Dikirim",
    completed: "Selesai",
    cancelled: "Dibatalkan",
  };

  return labels[status] || status || "-";
}

function statusClass(status) {
  const classes = {
    pending: "bg-amber-50 text-amber-800 ring-amber-200",
    processing: "bg-blue-50 text-blue-800 ring-blue-200",
    shipped: "bg-violet-50 text-violet-800 ring-violet-200",
    completed: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    cancelled: "bg-red-50 text-red-800 ring-red-200",
  };

  return classes[status] || "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200";
}

function statusDot(status) {
  const dots = {
    pending: "bg-amber-500",
    processing: "bg-blue-500",
    shipped: "bg-violet-500",
    completed: "bg-emerald-500",
    cancelled: "bg-red-500",
  };

  return dots[status] || "bg-slate-400";
}

function paymentLabel(status) {
  const labels = {
    unpaid: "Belum dibayar",
    pending_verification: "Menunggu verifikasi",
    paid: "Sudah dibayar",
    rejected: "Bukti ditolak",
    cod_due: "COD belum dibayar",
    refunded: "Dikembalikan",
  };

  return labels[status] || status || "-";
}

function paymentClass(status) {
  const classes = {
    unpaid: "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200",
    pending_verification: "bg-amber-50 text-amber-800 ring-amber-200",
    paid: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    rejected: "bg-red-50 text-red-800 ring-red-200",
    cod_due: "bg-sky-50 text-sky-800 ring-sky-200",
    refunded: "bg-violet-50 text-violet-800 ring-violet-200",
  };

  return classes[status] || "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200";
}

const filteredOrders = computed(() => {
  const keyword = search.value.toLowerCase();

  return orders.value.filter((order) => {
    const matchesSearch =
      order.order_number?.toLowerCase().includes(keyword) ||
      order.customer_name?.toLowerCase().includes(keyword) ||
      order.customer_phone?.toLowerCase().includes(keyword);

    const matchesStatus =
      statusFilter.value === "all" || order.order_status === statusFilter.value;

    return matchesSearch && matchesStatus;
  });
});

async function loadOrders(page = 1) {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchOrders(page);

    orders.value = response.data || [];
    meta.value = response.meta || {
      current_page: 1,
      last_page: 1,
      total: orders.value.length,
    };
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data pesanan.";
  } finally {
    loading.value = false;
  }
}

function openDetail(order) {
  router.push({
    name: "orders.detail",
    params: { id: order.id },
  });
}

onMounted(() => loadOrders());
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div
      class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
      <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
          Manajemen Pesanan
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Kelola dan pantau seluruh pesanan pelanggan.
        </p>
      </div>

      <button
        type="button"
        :disabled="loading"
        class="inline-flex items-center gap-2 self-start rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:self-auto"
        @click="loadOrders(meta.current_page)"
      >
        <svg
          class="h-4 w-4"
          :class="{ 'animate-spin': loading }"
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
        {{ loading ? "Memuat..." : "Muat ulang" }}
      </button>
    </div>

    <!-- Ringkasan -->
    <div class="mb-5 grid gap-4 sm:grid-cols-2">
      <div class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Total pesanan</p>
        <p
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ meta.total }}
        </p>
      </div>

      <div class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Pesanan di halaman ini</p>
        <p
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ orders.length }}
        </p>
      </div>
    </div>

    <!-- Filter -->
    <div class="mb-5 flex flex-col gap-3 sm:flex-row">
      <div class="relative min-w-0 flex-1">
        <svg
          class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
          viewBox="0 0 20 20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          aria-hidden="true"
        >
          <circle cx="9" cy="9" r="5.5" />
          <path d="m13.5 13.5 3 3" />
        </svg>
        <input
          v-model="search"
          type="search"
          aria-label="Cari pesanan"
          placeholder="Cari nomor pesanan, nama, atau telepon..."
          class="block w-full rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] py-2.5 pl-10 pr-3.5 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
        />
      </div>

      <select
        v-model="statusFilter"
        aria-label="Filter status pesanan"
        class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2.5 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
      >
        <option value="all">Semua status</option>
        <option value="pending">Menunggu</option>
        <option value="processing">Diproses</option>
        <option value="shipped">Dikirim</option>
        <option value="completed">Selesai</option>
        <option value="cancelled">Dibatalkan</option>
      </select>
    </div>

    <div
      v-if="errorMessage"
      role="alert"
      class="mb-5 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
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

    <!-- Tabel -->
    <div
      class="overflow-hidden rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
    >
      <div class="overflow-x-auto">
        <table
          class="w-full min-w-[850px] divide-y divide-slate-200 text-left text-sm"
        >
          <thead class="bg-slate-50 dark:bg-[#10251A] text-slate-600">
            <tr>
              <th scope="col" class="px-5 py-3 font-medium">Nomor pesanan</th>
              <th scope="col" class="px-5 py-3 font-medium">Pelanggan</th>
              <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
              <th scope="col" class="px-5 py-3 text-right font-medium">
                Total
              </th>
              <th scope="col" class="px-5 py-3 font-medium">Status</th>
              <th scope="col" class="px-5 py-3 font-medium">Pembayaran</th>
              <th scope="col" class="px-5 py-3 text-center font-medium">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <template v-if="loading">
              <tr v-for="n in 6" :key="`sk-${n}`" class="animate-pulse">
                <td v-for="c in 7" :key="c" class="px-5 py-4">
                  <div
                    class="h-3.5 rounded bg-slate-200"
                    :class="c === 4 || c === 7 ? 'ml-auto w-20' : 'w-28'"
                  ></div>
                </td>
              </tr>
            </template>

            <tr v-else-if="filteredOrders.length === 0">
              <td colspan="7" class="px-5 py-16 text-center">
                <p class="text-sm font-medium text-slate-900 dark:text-[#F0F7F1]">
                  {{
                    orders.length === 0
                      ? "Belum ada pesanan"
                      : "Pesanan tidak ditemukan"
                  }}
                </p>
                <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
                  {{
                    orders.length === 0
                      ? "Pesanan dari pelanggan akan muncul di sini."
                      : "Coba ubah kata kunci atau filter status."
                  }}
                </p>
              </td>
            </tr>

            <template v-else>
              <tr
                v-for="order in filteredOrders"
                :key="order.id"
                class="transition-colors hover:bg-emerald-50 dark:hover:bg-[#153322]/70"
              >
                <td class="px-5 py-3.5">
                  <span
                    class="rounded-md bg-slate-100 dark:bg-[#10251A] px-2 py-1 font-mono text-xs font-medium text-slate-800"
                  >
                    {{ order.order_number }}
                  </span>
                </td>

                <td class="px-5 py-3.5">
                  <p class="font-medium text-slate-900 dark:text-[#F0F7F1]">
                    {{ order.customer_name }}
                  </p>
                  <p class="mt-0.5 text-xs text-slate-500 dark:text-[#91AA98]">
                    {{ order.customer_phone }}
                  </p>
                </td>

                <td class="px-5 py-3.5 text-slate-600">
                  {{ formatDate(order.created_at) }}
                </td>

                <td
                  class="px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
                >
                  {{ formatPrice(order.total) }}
                </td>

                <td class="px-5 py-3.5">
                  <span
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                    :class="statusClass(order.order_status)"
                  >
                    <span
                      class="h-1.5 w-1.5 rounded-full"
                      :class="statusDot(order.order_status)"
                    ></span>
                    {{ statusLabel(order.order_status) }}
                  </span>
                </td>

                <td class="px-5 py-3.5">
                  <span
                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                    :class="paymentClass(order.payment_status)"
                  >
                    {{ paymentLabel(order.payment_status) }}
                  </span>
                </td>

                <td class="px-5 py-3.5 text-center">
                  <button
                    type="button"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                    @click="openDetail(order)"
                  >
                    Detail
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 dark:border-[#244632] bg-slate-50/60 px-5 py-3 text-sm"
      >
        <p class="text-slate-500 dark:text-[#91AA98]">
          Halaman
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            meta.current_page
          }}</span>
          dari
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{ meta.last_page }}</span>
          &middot;
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{ meta.total }}</span>
          pesanan
        </p>

        <div class="flex gap-2">
          <button
            type="button"
            :disabled="loading || meta.current_page <= 1"
            class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-1.5 font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] disabled:cursor-not-allowed disabled:opacity-50"
            @click="loadOrders(meta.current_page - 1)"
          >
            Sebelumnya
          </button>
          <button
            type="button"
            :disabled="loading || meta.current_page >= meta.last_page"
            class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-1.5 font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] disabled:cursor-not-allowed disabled:opacity-50"
            @click="loadOrders(meta.current_page + 1)"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
