<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { fetchAdminReviews } from "../../../api/reviews";

const reviews = ref([]);
const search = ref("");
const selectedRating = ref("");
const loading = ref(false);
const errorMessage = ref("");

const stats = ref({
  total: 0,
  average_rating: 0,
  positive_total: 0,
  positive_percentage: 0,
});

const distribution = ref([]);
const topProducts = ref([]);

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});

let searchTimeout = null;

const ratingOptions = [
  { label: "Semua rating", value: "" },
  { label: "5 bintang", value: "5" },
  { label: "4 bintang", value: "4" },
  { label: "3 bintang", value: "3" },
  { label: "2 bintang", value: "2" },
  { label: "1 bintang", value: "1" },
];

const positivePercentage = computed(() => stats.value.positive_percentage || 0);

async function loadReviews(page = 1) {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchAdminReviews(
      page,
      search.value.trim(),
      selectedRating.value,
    );

    reviews.value = response.data?.data || [];
    stats.value = response.stats || stats.value;
    distribution.value = response.rating_distribution || [];
    topProducts.value = response.top_products || [];

    pagination.value = {
      current_page: response.data?.current_page || 1,
      last_page: response.data?.last_page || 1,
      total: response.data?.total || 0,
    };
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data ulasan.";
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => loadReviews(1), 400);
}

function changeRating(value) {
  selectedRating.value = value;
  loadReviews(1);
}

function goToPage(page) {
  if (page < 1 || page > pagination.value.last_page || loading.value) return;
  loadReviews(page);
}

function formatDate(value) {
  if (!value) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
}

function ratingCount(star) {
  return distribution.value.find((item) => Number(item.rating) === star)?.total || 0;
}

function ratingWidth(star) {
  if (!stats.value.total) return "0%";
  return `${(ratingCount(star) / stats.value.total) * 100}%`;
}

onMounted(() => loadReviews());
onUnmounted(() => clearTimeout(searchTimeout));
</script>

<template>
  <main class="w-full space-y-6 pb-8">
    <!-- HEADER -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#123D2B] via-[#145237] to-[#0B2B1D] p-6 text-white shadow-lg sm:p-8">
      <div class="pointer-events-none absolute -right-12 -top-20 h-64 w-64 rounded-full border-[35px] border-white/[0.05]"></div>
      <div class="pointer-events-none absolute -bottom-28 right-32 h-56 w-56 rounded-full bg-emerald-300/[0.07] blur-2xl"></div>

      <div class="relative flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
        <div>
          <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-300/20 bg-white/10 px-3 py-1.5 text-xs font-medium text-emerald-100">
            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
            CUSTOMER EXPERIENCE
          </div>
          <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
            Ulasan Pelanggan
          </h1>
          <p class="mt-2 max-w-xl text-sm leading-relaxed text-emerald-100/75">
            Pantau penilaian, pahami pengalaman pelanggan, dan lihat produk yang paling disukai di DailyMart.
          </p>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.08] px-4 py-3 backdrop-blur-sm">
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-400/15 text-2xl text-amber-300">
            ★
          </div>
          <div>
            <p class="text-xs text-emerald-100/70">Rating keseluruhan</p>
            <div class="mt-0.5 flex items-baseline gap-1.5">
              <span class="text-2xl font-bold">{{ Number(stats.average_rating || 0).toFixed(1) }}</span>
              <span class="text-xs text-emerald-100/70">/ 5.0</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ERROR -->
    <div
      v-if="errorMessage"
      class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300"
      role="alert"
    >
      {{ errorMessage }}
    </div>

    <!-- STATISTICS -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Total ulasan</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
              {{ stats.total }}
            </p>
            <p class="mt-1 text-xs text-slate-400 dark:text-[#789481]">Ulasan yang telah diterima</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M8 10h8M8 14h5M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z" stroke-linecap="round"/>
            </svg>
          </div>
        </div>
      </article>

      <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Rata-rata rating</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
              {{ Number(stats.average_rating || 0).toFixed(1) }}
              <span class="text-base font-medium text-slate-400">/ 5</span>
            </p>
            <div class="mt-1 text-sm tracking-wider text-amber-400">★★★★★</div>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-xl text-amber-500 dark:bg-amber-950/30">
            ★
          </div>
        </div>
      </article>

      <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Ulasan positif</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
              {{ stats.positive_total }}
            </p>
            <p class="mt-1 text-xs text-slate-400 dark:text-[#789481]">Rating 4 dan 5 bintang</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-xl text-sky-600 dark:bg-sky-950/30 dark:text-sky-300">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
      </article>

      <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500 dark:text-[#91AA98]">Persentase positif</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
              {{ positivePercentage }}%
            </p>
            <p class="mt-1 text-xs text-slate-400 dark:text-[#789481]">Dari seluruh ulasan</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-xl text-violet-600 dark:bg-violet-950/30 dark:text-violet-300">
            %
          </div>
        </div>
      </article>
    </section>

    <!-- ANALYTICS -->
    <section class="grid grid-cols-1 gap-5 xl:grid-cols-5">
      <!-- DISTRIBUTION -->
      <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12] xl:col-span-3 sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="font-bold text-slate-900 dark:text-[#F0F7F1]">Distribusi Rating</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">Sebaran penilaian dari pelanggan</p>
          </div>
          <span class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
            {{ stats.total }} ulasan
          </span>
        </div>

        <div class="mt-7 space-y-4">
          <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="flex items-center gap-3">
            <div class="flex w-12 shrink-0 items-center gap-1 text-sm font-semibold text-slate-700 dark:text-[#D1E3D5]">
              {{ star }} <span class="text-amber-400">★</span>
            </div>
            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-[#1A3425]">
              <div
                class="h-full rounded-full bg-gradient-to-r from-amber-300 to-amber-500 transition-all duration-500"
                :style="{ width: ratingWidth(star) }"
              ></div>
            </div>
            <span class="w-9 text-right text-xs font-semibold tabular-nums text-slate-500 dark:text-[#91AA98]">
              {{ ratingCount(star) }}
            </span>
          </div>
        </div>

        <div class="mt-7 rounded-xl bg-slate-50 px-4 py-3 dark:bg-[#10251A]">
          <p class="text-xs leading-relaxed text-slate-500 dark:text-[#91AA98]">
            Rating positif dihitung dari ulasan dengan nilai 4 atau 5 bintang.
          </p>
        </div>
      </div>

      <!-- TOP PRODUCTS -->
      <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12] xl:col-span-2 sm:p-6">
        <div>
          <h2 class="font-bold text-slate-900 dark:text-[#F0F7F1]">Produk Terfavorit</h2>
          <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">Berdasarkan rata-rata rating</p>
        </div>

        <div v-if="topProducts.length" class="mt-5 divide-y divide-slate-100 dark:divide-[#244632]">
          <div
            v-for="(product, index) in topProducts"
            :key="`${product.product_name}-${index}`"
            class="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
          >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-sm font-bold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
              {{ index + 1 }}
            </div>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold text-slate-800 dark:text-[#F0F7F1]">
                {{ product.product_name }}
              </p>
              <p class="mt-1 text-xs text-slate-400 dark:text-[#91AA98]">
                {{ product.total_reviews }} ulasan
              </p>
            </div>
            <div class="shrink-0 text-right">
              <p class="font-bold text-slate-800 dark:text-[#F0F7F1]">
                {{ Number(product.average_rating).toFixed(1) }}
                <span class="text-amber-400">★</span>
              </p>
            </div>
          </div>
        </div>

        <div v-else class="flex min-h-44 flex-col items-center justify-center text-center">
          <span class="text-3xl text-slate-300 dark:text-slate-600">☆</span>
          <p class="mt-2 text-sm font-medium text-slate-600 dark:text-[#B4C9B9]">Belum ada data produk</p>
          <p class="mt-1 text-xs text-slate-400">Data akan muncul setelah ada ulasan.</p>
        </div>
      </div>
    </section>

    <!-- REVIEW LIST -->
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
      <div class="flex flex-col gap-4 border-b border-slate-100 p-5 dark:border-[#244632] sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div>
          <h2 class="font-bold text-slate-900 dark:text-[#F0F7F1]">Semua Ulasan</h2>
          <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
            Kelola dan pantau masukan dari pelanggan DailyMart.
          </p>
        </div>
        <span class="w-fit rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
          {{ pagination.total }} ulasan ditemukan
        </span>
      </div>

      <div class="grid grid-cols-1 gap-3 border-b border-slate-100 p-5 dark:border-[#244632] md:grid-cols-[1fr_190px]">
        <div class="relative">
          <svg viewBox="0 0 24 24" class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
          </svg>
          <input
            v-model="search"
            type="search"
            placeholder="Cari pelanggan, produk, pesanan, komentar..."
            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 dark:border-[#315840] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:focus:bg-[#0B1B12]"
            @input="handleSearch"
            @keyup.enter="loadReviews(1)"
          />
        </div>

        <select
          :value="selectedRating"
          class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 dark:border-[#315840] dark:bg-[#10251A] dark:text-[#F0F7F1]"
          @change="changeRating($event.target.value)"
        >
          <option v-for="option in ratingOptions" :key="option.value" :value="option.value">
            {{ option.label }}
          </option>
        </select>
      </div>

      <div v-if="loading" class="space-y-4 p-5" aria-busy="true">
        <div v-for="n in 4" :key="n" class="h-32 animate-pulse rounded-xl bg-slate-100 dark:bg-[#10251A]"></div>
      </div>

      <div v-else-if="reviews.length === 0" class="px-5 py-16 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-3xl text-slate-400 dark:bg-[#10251A] dark:text-slate-500">
          ☆
        </div>
        <p class="mt-4 font-semibold text-slate-800 dark:text-[#F0F7F1]">
          {{ search.trim() || selectedRating ? "Ulasan tidak ditemukan" : "Belum ada ulasan" }}
        </p>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Coba ubah kata pencarian atau filter rating.
        </p>
      </div>

      <div v-else class="divide-y divide-slate-100 dark:divide-[#244632]">
        <article
          v-for="review in reviews"
          :key="review.id"
          class="p-5 transition-colors hover:bg-slate-50/70 dark:hover:bg-[#10251A]/50 sm:p-6"
        >
          <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-bold text-slate-900 dark:text-[#F0F7F1]">
                  {{ review.product?.name || "Produk tidak tersedia" }}
                </h3>
                <span class="rounded-md bg-emerald-50 px-2 py-1 text-[10px] font-semibold uppercase tracking-wide text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                  Ulasan produk
                </span>
              </div>

              <div class="mt-2 flex items-center gap-2">
                <span class="tracking-wider text-amber-400">
                  <span v-for="star in 5" :key="star">{{ star <= review.rating ? "★" : "☆" }}</span>
                </span>
                <span class="text-xs font-semibold text-slate-600 dark:text-[#B4C9B9]">
                  {{ review.rating }}/5
                </span>
              </div>

              <p class="mt-3 whitespace-pre-line break-words text-sm leading-7 text-slate-600 dark:text-[#D1E3D5]">
                {{ review.comment || "Pelanggan tidak menambahkan komentar." }}
              </p>
            </div>

            <p class="shrink-0 text-xs text-slate-400 dark:text-[#91AA98]">
              {{ formatDate(review.created_at) }}
            </p>
          </div>

          <div class="mt-5 grid grid-cols-1 gap-3 rounded-xl border border-slate-100 bg-slate-50/80 p-4 dark:border-[#244632] dark:bg-[#10251A] sm:grid-cols-2">
            <div>
              <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400 dark:text-[#91AA98]">
                Pelanggan
              </p>
              <p class="mt-1.5 text-sm font-semibold text-slate-800 dark:text-[#F0F7F1]">
                {{ review.order?.customer_name || "-" }}
              </p>
              <p class="mt-0.5 text-xs text-slate-500 dark:text-[#B4C9B9]">
                {{ review.order?.customer_phone || "-" }}
              </p>
            </div>
            <div>
              <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400 dark:text-[#91AA98]">
                Nomor pesanan
              </p>
              <p class="mt-1.5 text-sm font-semibold text-slate-800 dark:text-[#F0F7F1]">
                {{ review.order?.order_number || "-" }}
              </p>
            </div>
          </div>
        </article>
      </div>

      <!-- PAGINATION -->
      <div
        v-if="pagination.last_page > 1"
        class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 dark:border-[#244632] sm:flex-row sm:items-center sm:justify-between sm:px-6"
      >
        <p class="text-xs text-slate-500 dark:text-[#91AA98]">
          Halaman {{ pagination.current_page }} dari {{ pagination.last_page }}
        </p>
        <div class="flex items-center gap-2">
          <button
            type="button"
            :disabled="pagination.current_page <= 1 || loading"
            class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-[#315840] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
            @click="goToPage(pagination.current_page - 1)"
          >
            ← Sebelumnya
          </button>
          <button
            type="button"
            :disabled="pagination.current_page >= pagination.last_page || loading"
            class="rounded-lg bg-[#123D2B] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#19583C] disabled:cursor-not-allowed disabled:opacity-40"
            @click="goToPage(pagination.current_page + 1)"
          >
            Selanjutnya →
          </button>
        </div>
      </div>
    </section>
  </main>
</template>
