<script setup>
import { onMounted, ref } from "vue";
import { fetchCustomers } from "../../../api/customers";

const customers = ref([]);
const search = ref("");

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});

const isLoading = ref(false);
const errorMessage = ref("");

let searchTimeout = null;

async function loadCustomers(page = 1) {
  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchCustomers(page, search.value.trim());

    customers.value = response.data || [];
    pagination.value = response.meta || pagination.value;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data pelanggan.";
  } finally {
    isLoading.value = false;
  }
}

function handleSearch() {
  clearTimeout(searchTimeout);

  searchTimeout = setTimeout(() => {
    loadCustomers(1);
  }, 400);
}

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
}

function formatDate(value) {
  if (!value) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
  }).format(new Date(value));
}

onMounted(() => loadCustomers());
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
          Data Pelanggan
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Informasi pelanggan yang melakukan transaksi di DailyMart.
        </p>
      </div>
        <button
          type="button"
          :disabled="isLoading"
          @click="loadCustomers(pagination.current_page)"
          class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-spin': isLoading }"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6" />
            <path d="M16.5 3.5v3h-3" />
          </svg>
          {{ isLoading ? "Memuat..." : "Muat ulang" }}
        </button>
    </div>

    <!-- Ringkasan -->
    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Total pelanggan</p>
        <p
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ pagination.total }}
        </p>
        <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">Berdasarkan nomor HP unik</p>
      </div>

      <div class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Pelanggan ditampilkan</p>
        <p
          class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          {{ customers.length }}
        </p>
        <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">Pada halaman ini</p>
      </div>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage"
      role="alert"
      class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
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
      <div
        class="flex flex-col gap-3 border-b border-slate-200 dark:border-[#244632] px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
      >
        <p class="text-sm text-slate-600">
          Daftar pelanggan
          <span
            class="ml-1 rounded-full bg-slate-100 dark:bg-[#10251A] px-2 py-0.5 text-xs font-medium tabular-nums text-slate-700 dark:text-[#D1E3D5]"
          >
            {{ pagination.total }}
          </span>
        </p>

        <div class="relative w-full sm:max-w-xs">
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
            aria-label="Cari pelanggan"
            placeholder="Cari nama atau nomor HP..."
            class="block w-full rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] py-2 pl-10 pr-3.5 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
            @input="handleSearch"
            @keyup.enter="loadCustomers(1)"
          />
        </div>
      </div>

      <!-- Skeleton -->
      <div
        v-if="isLoading"
        class="divide-y divide-slate-100"
        aria-busy="true"
        aria-label="Memuat data pelanggan"
      >
        <div
          v-for="n in 6"
          :key="n"
          class="flex animate-pulse items-center gap-4 px-5 py-4"
        >
          <div class="h-10 w-10 shrink-0 rounded-full bg-slate-200"></div>
          <div class="space-y-2">
            <div class="h-3.5 w-36 rounded bg-slate-200"></div>
            <div class="h-3 w-24 rounded bg-slate-200"></div>
          </div>
          <div
            class="ml-auto hidden h-3.5 w-48 rounded bg-slate-200 md:block"
          ></div>
        </div>
      </div>

      <!-- Kosong -->
      <div v-else-if="customers.length === 0" class="px-5 py-16 text-center">
        <div
          class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 dark:bg-[#10251A] text-slate-400"
        >
          <svg
            class="h-6 w-6"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <circle cx="9" cy="8" r="3.5" />
            <path
              d="M2.5 20v-1.5a6.5 6.5 0 0 1 13 0V20M16 5a3.5 3.5 0 0 1 0 7m2 2a5 5 0 0 1 3.5 4.8V20"
            />
          </svg>
        </div>
        <p class="mt-3 text-sm font-medium text-slate-900 dark:text-[#F0F7F1]">
          {{
            search.trim()
              ? "Pelanggan tidak ditemukan"
              : "Belum ada data pelanggan"
          }}
        </p>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          {{
            search.trim()
              ? "Coba kata kunci lain atau periksa penulisan nomor HP."
              : "Data pelanggan akan muncul setelah ada pesanan dengan nomor HP."
          }}
        </p>
      </div>

      <div v-else class="overflow-x-auto">
        <table
          class="w-full min-w-[760px] divide-y divide-slate-200 text-left text-sm"
        >
          <thead class="bg-slate-50 dark:bg-[#10251A] text-slate-600">
            <tr>
              <th scope="col" class="px-5 py-3 font-medium">Pelanggan</th>
              <th scope="col" class="px-5 py-3 font-medium">Alamat terakhir</th>
              <th scope="col" class="px-5 py-3 text-center font-medium">
                Produk dibeli
              </th>
              <th scope="col" class="px-5 py-3 text-right font-medium">
                Total lunas
              </th>
              <th scope="col" class="px-5 py-3 font-medium">
                Pesanan terakhir
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="customer in customers"
              :key="customer.customer_phone"
              class="transition-colors hover:bg-emerald-50 dark:hover:bg-[#153322]/70"
            >
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                  <img
                    v-if="customer.photo_url"
                    :src="customer.photo_url"
                    :alt="'Foto ' + (customer.customer_name || 'pelanggan')"
                    class="h-10 w-10 shrink-0 rounded-full object-cover ring-1 ring-inset ring-emerald-100"
                    @error="customer.photo_url = null"
                  />
                  <div
                    v-else
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-sm font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-100"
                    aria-hidden="true"
                  >
                    {{ customer.customer_name?.charAt(0)?.toUpperCase() || "P" }}
                  </div>

                  <div class="min-w-0">
                    <p class="truncate font-medium text-slate-900 dark:text-[#F0F7F1]">
                      {{ customer.customer_name || "Tanpa nama" }}
                    </p>
                    <p class="mt-0.5 text-xs tabular-nums text-slate-500 dark:text-[#91AA98]">
                      {{ customer.customer_phone }}
                    </p>
                  </div>
                </div>
              </td>

              <td class="max-w-xs px-5 py-3.5 text-slate-600">
                <p class="line-clamp-2">
                  {{ customer.shipping_address || "-" }}
                </p>
              </td>

              <td
                class="px-5 py-3.5 text-center font-medium tabular-nums text-slate-900 dark:text-[#F0F7F1]"
              >
                {{ customer.products_count }}
              </td>

              <td
                class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
              >
                {{ formatCurrency(customer.paid_total) }}
              </td>

              <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                {{ formatDate(customer.last_order_at) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div
        v-if="pagination.last_page > 1"
        class="flex items-center justify-between border-t border-slate-200 dark:border-[#244632] bg-slate-50/60 px-5 py-3 text-sm"
      >
        <p class="text-slate-500 dark:text-[#91AA98]">
          Halaman
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            pagination.current_page
          }}</span>
          dari
          <span class="font-medium text-slate-900 dark:text-[#F0F7F1]">{{
            pagination.last_page
          }}</span>
        </p>

        <div class="flex gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-1.5 font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="pagination.current_page <= 1 || isLoading"
            @click="loadCustomers(pagination.current_page - 1)"
          >
            Sebelumnya
          </button>

          <button
            type="button"
            class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-1.5 font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="
              pagination.current_page >= pagination.last_page || isLoading
            "
            @click="loadCustomers(pagination.current_page + 1)"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
