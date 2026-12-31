<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { fetchAdminReviews, deleteAdminReview } from "../../../api/reviews";

const reviews = ref([]);
const search = ref("");
const selectedRating = ref("");
const loading = ref(false);
const errorMessage = ref("");
const successMessage = ref("");
const deletingId = ref(null);
const stats = ref({
  total: 0,
  average_rating: 0,
  positive_total: 0,
  positive_percentage: 0,
});
const distribution = ref([]);
const topProducts = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
let searchTimeout = null;

const ratingOptions = [
  { label: "Semua rating", value: "" },
  ...[5, 4, 3, 2, 1].map((n) => ({ label: `${n} bintang`, value: String(n) })),
];

const average = computed(() => Number(stats.value.average_rating || 0));

const cards = computed(() => [
  {
    label: "Total ulasan",
    value: stats.value.total,
    note: "Ulasan yang telah diterima",
    icon: "💬",
  },
  {
    label: "Rata-rata rating",
    value: `${average.value.toFixed(1)} / 5`,
    note: starText(Math.round(average.value)),
    icon: "⭐",
  },
  {
    label: "Ulasan positif",
    value: stats.value.positive_total,
    note: "Rating 4 dan 5 bintang",
    icon: "👍",
  },
  {
    label: "Persentase positif",
    value: `${stats.value.positive_percentage || 0}%`,
    note: "Dari seluruh ulasan",
    icon: "📈",
  },
]);

function starText(rating) {
  const n = Math.min(5, Math.max(0, Number(rating) || 0));
  return "★".repeat(n) + "☆".repeat(5 - n);
}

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

async function removeReview(review) {
  const customerName = review.order?.customer_name || "pelanggan ini";
  const confirmed = window.confirm(
    `Hapus ulasan dari ${customerName}? Ulasan yang dihapus tidak dapat dikembalikan.`,
  );

  if (!confirmed || deletingId.value !== null) return;

  deletingId.value = review.id;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    await deleteAdminReview(review.id);
    successMessage.value = "Ulasan pelanggan berhasil dihapus.";

    const nextPage =
      reviews.value.length === 1 && pagination.value.current_page > 1
        ? pagination.value.current_page - 1
        : pagination.value.current_page;

    await loadReviews(nextPage);
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal menghapus ulasan pelanggan.";
  } finally {
    deletingId.value = null;
  }
}

function formatDate(value) {
  if (!value) return "-";
  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
}

function ratingCount(star) {
  return (
    distribution.value.find((item) => Number(item.rating) === star)?.total || 0
  );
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
    <header
      class="hero relative overflow-hidden rounded-2xl p-6 text-white shadow-lg sm:p-8"
    >
      <div class="orb" aria-hidden="true"></div>
      <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold sm:text-3xl">Ulasan Pelanggan</h1>
          <p class="mt-2 max-w-xl text-sm text-emerald-100/80">
            Pantau penilaian, pahami pengalaman pelanggan, dan lihat produk yang
            paling disukai di DailyMart.
          </p>
        </div>
        <button
          type="button"
          :disabled="loading"
          @click="loadReviews(pagination.current_page)"
          class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-spin': loading }"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6" />
            <path d="M16.5 3.5v3h-3" />
          </svg>
          {{ loading ? "Memuat..." : "Muat ulang" }}
        </button>
      </div>
    </header>

    <p
      v-if="successMessage"
      role="status"
      class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"
    >
      {{ successMessage }}
    </p>
    <p
      v-if="errorMessage"
      role="alert"
      class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200"
    >
      {{ errorMessage }}
    </p>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <article
        v-for="(card, i) in cards"
        :key="card.label"
        class="box stat p-5"
        :style="{ animationDelay: i * 80 + 'ms' }"
      >
        <div class="flex items-center justify-between">
          <p class="muted text-sm">{{ card.label }}</p>
          <span class="icon text-2xl">{{ card.icon }}</span>
        </div>
        <p class="mt-3 text-3xl font-bold">{{ card.value }}</p>
        <p class="muted mt-1 text-xs">{{ card.note }}</p>
      </article>
    </section>

    <section class="grid gap-5 xl:grid-cols-5">
      <div class="box p-6 xl:col-span-3">
        <h2 class="font-bold">Distribusi Rating</h2>
        <div class="mt-5 space-y-4">
          <div
            v-for="star in [5, 4, 3, 2, 1]"
            :key="star"
            class="flex items-center gap-3 text-sm"
          >
            <span class="w-10"
              >{{ star }} <span class="text-amber-400">★</span></span
            >
            <div
              class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-[#1A3425]"
            >
              <div class="bar" :style="{ width: ratingWidth(star) }"></div>
            </div>
            <span class="muted w-9 text-right text-xs">{{
              ratingCount(star)
            }}</span>
          </div>
        </div>
      </div>

      <div class="box p-6 xl:col-span-2">
        <h2 class="font-bold">Produk Terfavorit</h2>
        <p v-if="!topProducts.length" class="muted py-12 text-center text-sm">
          Belum ada data produk
        </p>
        <div
          v-for="(product, index) in topProducts"
          :key="`${product.product_name}-${index}`"
          class="top mt-4 flex items-center gap-3"
        >
          <span
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
            >{{ index + 1 }}</span
          >
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold">
              {{ product.product_name }}
            </p>
            <p class="muted text-xs">{{ product.total_reviews }} ulasan</p>
          </div>
          <b
            >{{ Number(product.average_rating).toFixed(1) }}
            <span class="text-amber-400">★</span></b
          >
        </div>
      </div>
    </section>

    <section class="box p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-bold">Semua Ulasan</h2>
        <span class="muted text-xs"
          >{{ pagination.total }} ulasan ditemukan</span
        >
      </div>

      <div class="mt-4 grid gap-3 md:grid-cols-[1fr_190px]">
        <input
          v-model="search"
          type="search"
          aria-label="Cari ulasan"
          placeholder="Cari pelanggan, produk, pesanan, komentar..."
          class="field"
          @input="handleSearch"
          @keyup.enter="loadReviews(1)"
        />
        <select
          :value="selectedRating"
          aria-label="Filter rating"
          class="field"
          @change="changeRating($event.target.value)"
        >
          <option
            v-for="option in ratingOptions"
            :key="option.value"
            :value="option.value"
          >
            {{ option.label }}
          </option>
        </select>
      </div>

      <div v-if="loading" class="mt-5 space-y-4" aria-busy="true">
        <div
          v-for="n in 4"
          :key="n"
          class="h-32 animate-pulse rounded-xl bg-slate-100 dark:bg-[#10251A]"
        ></div>
      </div>

      <p v-else-if="!reviews.length" class="muted py-14 text-center text-sm">
        {{
          search.trim() || selectedRating
            ? "Ulasan tidak ditemukan. Coba ubah pencarian atau filter."
            : "Belum ada ulasan."
        }}
      </p>

      <div v-else class="mt-5 grid gap-4 2xl:grid-cols-2">
        <article
          v-for="(review, i) in reviews"
          :key="review.id"
          class="box review flex flex-col p-5"
          :style="{ animationDelay: Math.min(i, 5) * 70 + 'ms' }"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <h3 class="font-bold">
                {{ review.product?.name || "Produk tidak tersedia" }}
              </h3>
              <p class="mt-1 text-amber-400">
                {{ starText(review.rating) }}
                <span class="muted text-xs">{{ review.rating }}/5</span>
              </p>
            </div>
            <p class="muted shrink-0 text-xs">
              {{ formatDate(review.created_at) }}
            </p>
          </div>

          <p
            class="mt-3 flex-1 whitespace-pre-line break-words text-sm leading-7"
          >
            {{ review.comment || "Pelanggan tidak menambahkan komentar." }}
          </p>

          <div
            class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-slate-200 pt-4 dark:border-[#244632]"
          >
            <div class="text-xs">
              <p class="text-sm font-semibold">
                {{ review.order?.customer_name || "-" }}
              </p>
              <p class="muted">{{ review.order?.customer_phone || "-" }}</p>
              <p class="muted">
                Pesanan: {{ review.order?.order_number || "-" }}
              </p>
            </div>
            <button
              type="button"
              :disabled="deletingId !== null"
              class="btn border border-red-300 text-red-700 dark:border-red-900 dark:text-red-300"
              @click="removeReview(review)"
            >
              {{ deletingId === review.id ? "Menghapus..." : "Hapus ulasan" }}
            </button>
          </div>
        </article>
      </div>

      <div
        v-if="pagination.last_page > 1"
        class="mt-5 flex flex-wrap items-center justify-between gap-3"
      >
        <button
          type="button"
          :disabled="pagination.current_page <= 1 || loading"
          class="btn border border-slate-300 dark:border-[#315840]"
          @click="goToPage(pagination.current_page - 1)"
        >
          ← Sebelumnya
        </button>
        <span class="muted text-xs"
          >Halaman {{ pagination.current_page }} dari
          {{ pagination.last_page }}</span
        >
        <button
          type="button"
          :disabled="pagination.current_page >= pagination.last_page || loading"
          class="btn bg-[#123D2B] text-white"
          @click="goToPage(pagination.current_page + 1)"
        >
          Selanjutnya →
        </button>
      </div>
    </section>
  </main>
</template>

<style scoped>
.hero {
  background: linear-gradient(135deg, #123d2b, #1c6b47, #0b2b1d);
  background-size: 220% 220%;
  animation:
    enter 0.6s backwards,
    flow 10s ease infinite;
}
.orb {
  position: absolute;
  right: -3rem;
  top: -5rem;
  width: 16rem;
  height: 16rem;
  border-radius: 50%;
  border: 35px solid rgba(255, 255, 255, 0.07);
  animation: drift 7s ease-in-out infinite alternate;
}
.box {
  border: 1px solid #e2e8f0;
  border-radius: 1rem;
  background: #fff;
  color: #0f172a;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.muted {
  color: #64748b;
}
.dark .box {
  border-color: #244632;
  background: #0b1b12;
  color: #f0f7f1;
}
.dark .muted {
  color: #91aa98;
}
.field {
  width: 100%;
  border: 1px solid #e2e8f0;
  border-radius: 0.75rem;
  background: #f8fafc;
  color: #1e293b;
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
  outline: none;
}
.field:focus {
  border-color: #10b981;
  box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
}
.dark .field {
  border-color: #315840;
  background: #10251a;
  color: #f0f7f1;
}
.btn {
  border-radius: 0.6rem;
  padding: 0.6rem 1rem;
  font-size: 0.75rem;
  font-weight: 600;
  transition: transform 0.2s;
}
.btn:hover:not(:disabled) {
  transform: translateY(-2px);
}
.btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.stat {
  animation: enter 0.55s cubic-bezier(0.3, 1.4, 0.5, 1) backwards;
}
.review {
  animation: enter 0.45s ease backwards;
}
.stat,
.review {
  transition:
    transform 0.25s,
    box-shadow 0.25s;
}
.stat:hover,
.review:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 30px -18px rgba(16, 85, 55, 0.55);
}
.stat:hover .icon {
  animation: wiggle 0.5s ease;
}
.bar {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #fcd34d, #f59e0b);
  transform-origin: left;
  transition: width 0.5s;
  animation: grow 1s 0.3s backwards;
}
.top {
  transition: transform 0.2s;
}
.top:hover {
  transform: translateX(6px);
}
@keyframes enter {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
}
@keyframes flow {
  50% {
    background-position: 100% 100%;
  }
}
@keyframes drift {
  to {
    transform: translate(-28px, 20px) scale(1.12);
  }
}
@keyframes grow {
  from {
    transform: scaleX(0);
  }
}
@keyframes wiggle {
  30% {
    transform: rotate(-14deg) scale(1.15);
  }
  70% {
    transform: rotate(12deg);
  }
}
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
}
</style>
