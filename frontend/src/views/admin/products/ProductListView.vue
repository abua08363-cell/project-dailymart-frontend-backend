<script setup>
import { onMounted, ref } from "vue";
import { deleteProduct, fetchProducts } from "../../../api/products";

const products = ref([]);
const meta = ref(null);
const isLoading = ref(false);
const errorMessage = ref("");
const deletingId = ref(null);

const priceFormatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

const dateFormatter = new Intl.DateTimeFormat("id-ID", {
  dateStyle: "medium",
});

function formatDate(value) {
  return value ? dateFormatter.format(new Date(value)) : "-";
}

function isExpired(value) {
  return value ? new Date(value) < new Date() : false;
}

async function loadProducts(page = 1) {
  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchProducts(page);
    products.value = response.data;
    meta.value = response.meta;
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    isLoading.value = false;
  }
}

async function removeProduct(product) {
  if (!confirm(`Hapus produk "${product.name}"?`)) return;

  deletingId.value = product.id;
  errorMessage.value = "";

  try {
    await deleteProduct(product.id);

    const page = meta.value?.current_page ?? 1;
    const target = products.value.length === 1 && page > 1 ? page - 1 : page;

    await loadProducts(target);
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    deletingId.value = null;
  }
}

onMounted(() => loadProducts());
</script>

<template>
  <div class="mx-auto w-full max-w-7xl space-y-6">
    <!-- HEADER -->
    <section
      class="relative overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-white via-white to-emerald-50 p-5 shadow-sm dark:border-emerald-900/40 dark:from-[#172820] dark:via-[#14251e] dark:to-[#102d22] sm:p-7"
    >
      <div
        class="pointer-events-none absolute -right-10 -top-20 h-56 w-56 rounded-full bg-emerald-400/10 blur-3xl"
      ></div>

      <div
        class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
      >
        <div>
          <div
            class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            Manajemen Inventaris
          </div>

          <h1
            class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl"
          >
            Daftar Produk
          </h1>

          <p class="mt-2 max-w-lg text-sm leading-6 text-slate-500 dark:text-[#91AA98]">
            Kelola informasi produk, harga, supplier, dan tanggal kedaluwarsa
            dengan mudah.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            :disabled="isLoading"
            @click="loadProducts(meta?.current_page ?? 1)"
            class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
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
            Muat ulang
          </button>

          <RouterLink
            to="/admin/products/create"
            class="inline-flex h-10 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white shadow-lg shadow-emerald-900/15 transition hover:-translate-y-0.5 hover:bg-emerald-700 hover:shadow-emerald-900/25 dark:bg-emerald-500 dark:text-[#062317] dark:hover:bg-emerald-400"
          >
            <svg
              class="h-4 w-4"
              viewBox="0 0 20 20"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
            >
              <path d="M10 4v12M4 10h12" />
            </svg>
            Tambah produk
          </RouterLink>
        </div>
      </div>

      <div class="relative mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div
          class="rounded-xl border border-slate-200/80 bg-white/80 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.04]"
        >
          <p class="text-xs text-slate-500 dark:text-[#91AA98]">
            Total produk
          </p>
          <p
            class="mt-1 text-xl font-bold tabular-nums text-slate-900 dark:text-white"
          >
            {{ meta?.total ?? products.length }}
          </p>
        </div>

        <div
          class="rounded-xl border border-slate-200/80 bg-white/80 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.04]"
        >
          <p class="text-xs text-slate-500 dark:text-[#91AA98]">
            Halaman aktif
          </p>
          <p
            class="mt-1 text-xl font-bold tabular-nums text-slate-900 dark:text-white"
          >
            {{ meta?.current_page ?? 1 }}
          </p>
        </div>

        <div
          class="rounded-xl border border-slate-200/80 bg-white/80 p-3.5 dark:border-white/[0.07] dark:bg-white/[0.04]"
        >
          <p class="text-xs text-slate-500 dark:text-[#91AA98]">
            Total halaman
          </p>
          <p
            class="mt-1 text-xl font-bold tabular-nums text-slate-900 dark:text-white"
          >
            {{ meta?.last_page ?? 1 }}
          </p>
        </div>
      </div>
    </section>

    <!-- ERROR -->
    <div
      v-if="errorMessage"
      role="alert"
      class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300"
    >
      <svg
        class="mt-0.5 h-5 w-5 shrink-0"
        viewBox="0 0 20 20"
        fill="currentColor"
      >
        <path
          fill-rule="evenodd"
          d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm0-11a.9.9 0 0 1 .9.9v3.2a.9.9 0 1 1-1.8 0V7.9A.9.9 0 0 1 10 7Zm0 7.6a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"
          clip-rule="evenodd"
        />
      </svg>
      <p>
        {{ errorMessage }}. Pastikan backend berjalan di localhost:8000.
      </p>
    </div>

    <!-- PRODUCT TABLE -->
    <section
      class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/[0.07] dark:bg-[#10251A] dark:shadow-xl dark:shadow-black/10"
    >
      <div
        class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 dark:border-white/[0.07] sm:flex-row sm:items-center sm:justify-between"
      >
        <div>
          <h2 class="text-sm font-bold text-slate-900 dark:text-white">
            Semua Produk
          </h2>
          <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
            Daftar produk yang terdaftar di DailyMart.
          </p>
        </div>

        <span
          class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300"
        >
          <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
          {{ meta?.total ?? products.length }} produk
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead
            class="border-b border-slate-200 bg-slate-50 text-[10px] uppercase tracking-[0.12em] text-slate-500 dark:border-white/[0.07] dark:bg-[#153322] dark:text-[#91AA98]"
          >
            <tr>
              <th class="px-5 py-4 text-left font-bold">Produk</th>
              <th class="px-5 py-4 text-left font-bold">Kode</th>
              <th class="px-5 py-4 text-right font-bold">Harga</th>
              <th class="px-5 py-4 text-center font-bold">Stok</th>
              <th class="px-5 py-4 text-left font-bold">Kedaluwarsa</th>
              <th class="px-5 py-4 text-left font-bold">Supplier</th>
              <th class="px-5 py-4 text-center font-bold">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
            <!-- LOADING -->
            <template v-if="isLoading">
              <tr v-for="n in 5" :key="n">
                <td v-for="cell in 7" :key="cell" class="px-5 py-5">
                  <div
                    class="h-4 animate-pulse rounded-lg bg-slate-100 dark:bg-[#153322]/70"
                    :class="cell === 1 ? 'w-36' : 'w-20'"
                  ></div>
                </td>
              </tr>
            </template>

            <!-- EMPTY -->
            <tr v-else-if="products.length === 0">
              <td colspan="7" class="px-5 py-16 text-center">
                <div
                  class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300"
                >
                  <svg
                    class="h-8 w-8"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                  >
                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                    <path d="m3 8 9 5 9-5M12 13v8" />
                  </svg>
                </div>
                <p class="mt-4 font-semibold text-slate-900 dark:text-white">
                  Belum ada produk
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  Tambahkan produk pertama untuk mulai mengelola inventaris.
                </p>
                <RouterLink
                  to="/admin/products/create"
                  class="mt-5 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-700 dark:bg-emerald-500 dark:text-[#062317] dark:hover:bg-emerald-400"
                >
                  Tambah produk
                </RouterLink>
              </td>
            </tr>

            <!-- PRODUCT ROWS -->
            <template v-else>
              <tr
                v-for="product in products"
                :key="product.id"
                class="group transition-colors hover:bg-emerald-50/50 dark:hover:bg-emerald-400/[0.045]"
              >
                <td class="px-5 py-3.5">
                  <div class="flex min-w-[190px] items-center gap-3">
                    <div
                      class="h-12 w-12 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.05]"
                    >
                      <img
                        v-if="product.image_url"
                        :src="product.image_url"
                        :alt="product.name"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-110"
                      />
                      <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-slate-400 dark:text-[#789381]"
                      >
                        <svg
                          class="h-5 w-5"
                          viewBox="0 0 24 24"
                          fill="none"
                          stroke="currentColor"
                          stroke-width="1.6"
                        >
                          <rect x="3" y="4" width="18" height="16" rx="2" />
                          <circle cx="9" cy="10" r="1.5" />
                          <path d="m21 16-5-5-9 9" />
                        </svg>
                      </div>
                    </div>

                    <span
                      class="font-semibold text-slate-800 dark:text-[#F0F7F1]"
                    >
                      {{ product.name }}
                    </span>
                  </div>
                </td>

                <td class="whitespace-nowrap px-5 py-3.5">
                  <span
                    class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-[11px] text-slate-600 dark:bg-white/[0.06] dark:text-[#B5CCBA]"
                  >
                    {{ product.code }}
                  </span>
                </td>

                <td
                  class="whitespace-nowrap px-5 py-3.5 text-right font-bold tabular-nums text-slate-800 dark:text-[#F0F7F1]"
                >
                  {{ priceFormatter.format(product.price) }}
                </td>

                <td class="whitespace-nowrap px-5 py-3.5 text-center">
                  <div class="flex flex-col items-center gap-1.5">
                    <span class="font-bold tabular-nums text-slate-800 dark:text-white">
                      {{ product.stock ?? 0 }}
                    </span>
                    <span
                      v-if="Number(product.stock ?? 0) === 0"
                      class="rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-bold text-red-700 dark:bg-red-500/10 dark:text-red-300"
                    >
                      Habis
                    </span>
                    <span
                      v-else-if="Number(product.stock) < Number(product.minimum_stock ?? 5)"
                      class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"
                    >
                      Menipis
                    </span>
                    <span
                      v-else
                      class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                    >
                      Aman
                    </span>
                  </div>
                </td>

                <td class="whitespace-nowrap px-5 py-3.5">
                  <span
                    v-if="isExpired(product.expired_date)"
                    class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1.5 text-[11px] font-semibold text-red-700 ring-1 ring-inset ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/20"
                  >
                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                    {{ formatDate(product.expired_date) }}
                  </span>
                  <span
                    v-else
                    class="text-xs text-slate-500 dark:text-[#91AA98]"
                  >
                    {{ formatDate(product.expired_date) }}
                  </span>
                </td>

                <td
                  class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 dark:text-[#91AA98]"
                >
                  {{ product.supplier_name || "-" }}
                </td>

                <td class="whitespace-nowrap px-5 py-3.5">
                  <div class="flex items-center justify-center gap-2">
                    <RouterLink
                      :to="{
                        name: 'products.edit',
                        params: { id: product.id },
                      }"
                      class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#D1E3D5] dark:hover:border-emerald-400/30 dark:hover:bg-emerald-400/10 dark:hover:text-emerald-300"
                    >
                      Ubah
                    </RouterLink>

                    <button
                      type="button"
                      :disabled="deletingId === product.id"
                      @click="removeProduct(product)"
                      class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] font-bold text-red-600 transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20"
                    >
                      {{
                        deletingId === product.id ? "Menghapus..." : "Hapus"
                      }}
                    </button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <div
        v-if="meta && meta.last_page > 1"
        class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 dark:border-white/[0.07] dark:bg-[#0B1B12] sm:flex-row sm:items-center sm:justify-between"
      >
        <p class="text-xs text-slate-500 dark:text-[#91AA98]">
          Halaman
          <span class="font-bold text-slate-900 dark:text-white">
            {{ meta.current_page }}
          </span>
          dari
          <span class="font-bold text-slate-900 dark:text-white">
            {{ meta.last_page }}
          </span>
        </p>

        <div class="flex gap-2">
          <button
            type="button"
            :disabled="isLoading || meta.current_page <= 1"
            @click="loadProducts(meta.current_page - 1)"
            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#D1E3D5] dark:hover:bg-emerald-400/10"
          >
            Sebelumnya
          </button>

          <button
            type="button"
            :disabled="isLoading || meta.current_page >= meta.last_page"
            @click="loadProducts(meta.current_page + 1)"
            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-white/10 dark:bg-white/[0.04] dark:text-[#D1E3D5] dark:hover:bg-emerald-400/10"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </section>
  </div>
</template>
