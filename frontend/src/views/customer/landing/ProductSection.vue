<template>
  <section id="produk" class="mt-12 scroll-mt-32">
    <!-- HEADER -->
    <div v-reveal class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2
          class="font-display text-2xl font-bold tracking-tight text-[#123d28] dark:text-[#F0F7F1] md:text-3xl"
        >
          {{ isFiltering ? "Hasil pencarian" : "Deal of the Day" }}
        </h2>
        <p class="mt-1.5 text-sm text-[#6b7364] dark:text-[#9BB4A2]">
          <template v-if="isFiltering">
            {{ filteredProducts.length }} produk ditemukan
            <template v-if="selectedCategory">
              di {{ selectedCategory }}</template
            >
          </template>
          <template v-else>Penawaran terbaik hari ini, stok terbatas</template>
        </p>
      </div>

      <div class="flex items-center gap-3">
        <!-- countdown -->
        <div
          v-if="!isFiltering"
          role="timer"
          :aria-label="`Penawaran berakhir dalam ${countdown[0]} jam ${countdown[1]} menit ${countdown[2]} detik`"
          class="flex items-center gap-3 rounded-full border border-[#eadfb8] bg-[#fffaf0] py-1.5 pl-4 pr-1.5 dark:border-transparent dark:bg-white/[0.07]"
        >
          <span
            class="text-xs font-semibold text-[#8a6a10] dark:text-[#E7C66D]"
          >
            Berakhir dalam
          </span>
          <div
            class="flex items-center gap-1 font-mono text-sm font-bold tabular-nums"
            aria-hidden="true"
          >
            <template v-for="(part, i) in countdown" :key="i">
              <span
                class="min-w-8 rounded-full bg-[#123d28] px-2 py-1 text-center text-white dark:bg-[#E7C66D] dark:text-[#123d28]"
              >
                {{ part }}
              </span>
              <span
                v-if="i < 2"
                class="font-bold text-[#8a6a10] dark:text-[#E7C66D]"
                >:</span
              >
            </template>
          </div>
        </div>

        <button
          v-if="isFiltering"
          type="button"
          class="rounded-full bg-white px-4 py-2 text-xs font-bold text-[#123d28] shadow-sm ring-1 ring-[#e6dfc4] transition duration-200 hover:bg-[#eef4e6] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] active:scale-95 dark:bg-white/10 dark:text-[#F0F7F1] dark:ring-0 dark:hover:bg-white/15"
          @click="$emit('reset-filter')"
        >
          Reset filter ✕
        </button>
      </div>
    </div>

    <!-- LOADING -->
    <div
      v-if="loading"
      aria-busy="true"
      class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
    >
      <div
        v-for="n in 5"
        :key="n"
        class="rounded-2xl border border-[#efe8d0] bg-white p-2 dark:border-transparent dark:bg-white/[0.05]"
      >
        <div
          class="aspect-[4/3] rounded-xl bg-[#f3eedb] motion-safe:animate-pulse dark:bg-white/10"
        ></div>
        <div class="space-y-2.5 p-2 pt-4">
          <div
            class="h-2.5 w-1/3 rounded-full bg-[#f3eedb] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-3.5 w-4/5 rounded-full bg-[#f3eedb] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-3.5 w-2/5 rounded-full bg-[#f3eedb] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-10 rounded-full bg-[#f3eedb] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
        </div>
      </div>
    </div>

    <!-- ERROR -->
    <div
      v-else-if="loadError"
      role="alert"
      class="fade-in flex flex-col items-center rounded-2xl border border-[#efe8d0] bg-white px-6 py-14 text-center dark:border-transparent dark:bg-white/[0.05]"
    >
      <span
        class="flex h-16 w-16 items-center justify-center rounded-full bg-[#f6f1de] text-3xl dark:bg-white/10"
        aria-hidden="true"
        >📡</span
      >
      <h3 class="mt-4 text-base font-bold text-[#123d28] dark:text-[#F0F7F1]">
        Produk gagal dimuat
      </h3>
      <p class="mt-1 max-w-sm text-sm text-[#5b6a5e] dark:text-[#A9C0AE]">
        {{ loadError }}
      </p>
      <button
        type="button"
        class="mt-6 rounded-full bg-[#123d28] px-6 py-3 text-sm font-bold text-white transition duration-200 hover:bg-[#1f6b44] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] focus-visible:ring-offset-2 active:scale-95 dark:bg-[#E7C66D] dark:text-[#123d28] dark:hover:bg-[#f0d589] dark:focus-visible:ring-offset-[#06130D]"
        @click="$emit('reload-products')"
      >
        Coba lagi
      </button>
    </div>

    <!-- GRID -->
    <TransitionGroup
      v-else-if="filteredProducts.length"
      tag="div"
      name="product"
      class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
    >
      <article
        v-for="(product, index) in filteredProducts"
        :key="product.id"
        v-reveal="(index % 5) * 70"
        class="group relative flex flex-col overflow-hidden rounded-2xl border border-[#efe8d0] bg-white transition duration-300 ease-out hover:border-[#cfe0bd] hover:shadow-xl hover:shadow-[#123d28]/10 motion-safe:hover:-translate-y-1 dark:border-[#244632] dark:bg-[#10251A] dark:hover:bg-[#153322] dark:hover:shadow-none"
      >
        <!-- badges -->
        <span
          class="absolute left-4 top-4 z-10 rounded-full bg-[#e3bf63] px-2.5 py-1 text-[11px] font-extrabold text-[#2a1f00] shadow-sm"
        >
          -{{ discountOf(index) }}%
        </span>

        <button
          type="button"
          :aria-label="
            isFavorite(product) ? 'Hapus dari favorit' : 'Simpan ke favorit'
          "
          :aria-pressed="isFavorite(product)"
          :class="[
            'absolute right-4 top-4 z-10 flex h-9 w-9 items-center justify-center rounded-full text-base shadow-sm backdrop-blur transition duration-200 hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] active:scale-90',
            isFavorite(product)
              ? 'bg-[#fde8e8] text-red-500'
              : 'bg-white/90 text-[#8a917f] dark:bg-[#06130D]/80 dark:text-[#B7CDBC]',
          ]"
          @click="toggleWishlist(product)"
        >
          <span aria-hidden="true">{{ isFavorite(product) ? "♥" : "♡" }}</span>
        </button>

        <!-- image -->
        <div
          class="relative m-2 mb-0 aspect-[4/3] overflow-hidden rounded-xl bg-gradient-to-br from-[#f6f1de] to-[#e9f1dc] dark:from-white/[0.08] dark:to-white/[0.04]"
        >
          <img
            v-if="showImage(product)"
            :src="productImage(product)"
            :alt="product.name"
            loading="lazy"
            class="h-full w-full object-cover transition duration-700 ease-in-out group-hover:scale-105"
            @error="$emit('mark-broken', product)"
          />
          <div
            v-else
            class="flex h-full w-full items-center justify-center text-6xl transition duration-500 group-hover:-rotate-6 group-hover:scale-110"
            role="img"
            :aria-label="product.name"
          >
            {{ productEmoji(product) }}
          </div>

          <Transition name="badge">
            <span
              v-if="quantityInCart(product)"
              class="absolute bottom-2 left-2 rounded-full bg-[#123d28]/90 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur"
            >
              {{ quantityInCart(product) }} di keranjang
            </span>
          </Transition>
        </div>

        <!-- info -->
        <div class="flex flex-1 flex-col p-4 pt-3">
          <p class="text-[11px] font-medium text-[#8a917f] dark:text-[#91AA98]">
            {{ product.code }}
          </p>
          <h3
            class="mt-1 line-clamp-2 min-h-10 text-sm font-bold leading-5 text-[#1b2a21] dark:text-[#F0F7F1]"
          >
            {{ product.name }}
          </h3>

          <div
            v-if="Number(product.reviews_count || 0) > 0"
            class="mt-1.5 flex items-center gap-1.5 text-[11px]"
          >
            <span class="text-amber-400" aria-hidden="true">★</span>
            <span class="font-bold text-[#52634f] dark:text-[#E7C66D]">
              {{ Number(product.average_rating || 0).toFixed(1) }}
            </span>
            <span class="text-[#8a917f] dark:text-[#91AA98]">
              ({{ product.reviews_count }} ulasan)
            </span>
          </div>

          <div class="mt-3 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span
              class="text-lg font-extrabold tracking-tight text-[#123d28] dark:text-[#F0F7F1]"
            >
              {{ formatPrice(product.price) }}
            </span>
            <span
              class="text-xs text-[#8a917f] line-through dark:text-[#91AA98]"
            >
              {{ formatPrice(originalPrice(product.price, index)) }}
            </span>
          </div>

          <p
            v-if="isOutOfStock(product)"
            class="mt-4 rounded-xl bg-red-50 px-3 py-2.5 text-center text-xs font-semibold text-red-600 dark:bg-red-950/30 dark:text-red-300"
          >
            Maaf, stok belum tersedia.
          </p>

          <button
            v-else
            type="button"
            :class="[
              'mt-4 flex w-full items-center justify-center gap-1.5 rounded-full py-2.5 text-xs font-bold transition duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] focus-visible:ring-offset-2 active:scale-95 dark:focus-visible:ring-offset-[#06130D]',
              justAdded[product.id]
                ? 'bg-[#1f6b44] text-white'
                : 'bg-[#eef4e6] text-[#123d28] hover:bg-[#123d28] hover:text-white hover:shadow-lg hover:shadow-[#123d28]/20 dark:bg-white/10 dark:text-[#F0F7F1] dark:hover:bg-[#2c6a45]',
            ]"
            @click="handleAdd(product)"
          >
            <span aria-live="polite">{{
              justAdded[product.id] ? "✓ Ditambahkan" : "+ Tambah ke keranjang"
            }}</span>
          </button>
        </div>
      </article>
    </TransitionGroup>

    <!-- EMPTY -->
    <div
      v-else
      class="fade-in flex flex-col items-center rounded-2xl border border-[#efe8d0] bg-white px-6 py-14 text-center dark:border-transparent dark:bg-white/[0.05]"
    >
      <span
        class="flex h-16 w-16 items-center justify-center rounded-full bg-[#f6f1de] text-3xl dark:bg-white/10"
        aria-hidden="true"
        >🔎</span
      >
      <h3 class="mt-4 text-base font-bold text-[#123d28] dark:text-[#F0F7F1]">
        {{ isFiltering ? "Produk tidak ditemukan" : "Produk belum tersedia" }}
      </h3>
      <p class="mt-1 max-w-sm text-sm text-[#5b6a5e] dark:text-[#A9C0AE]">
        {{
          isFiltering
            ? "Coba kata kunci atau kategori lain."
            : "Silakan kembali lagi nanti."
        }}
      </p>
      <button
        v-if="isFiltering"
        type="button"
        class="mt-6 rounded-full bg-[#123d28] px-6 py-3 text-sm font-bold text-white transition duration-200 hover:bg-[#1f6b44] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] focus-visible:ring-offset-2 active:scale-95 dark:bg-[#E7C66D] dark:text-[#123d28] dark:hover:bg-[#f0d589] dark:focus-visible:ring-offset-[#06130D]"
        @click="$emit('reset-filter')"
      >
        Tampilkan semua produk
      </button>
    </div>
  </section>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { vReveal } from "../shared/reveal.js";

const props = defineProps({
  isFiltering: { type: Boolean, default: false },
  filteredProducts: { type: Array, default: () => [] },
  selectedCategory: { type: String, default: "" },
  loading: { type: Boolean, default: false },
  loadError: { type: String, default: "" },
  discountOf: { type: Function, required: true },
  quantityInCart: { type: Function, required: true },
  showImage: { type: Function, required: true },
  productImage: { type: Function, required: true },
  productEmoji: { type: Function, required: true },
  formatPrice: { type: Function, required: true },
  originalPrice: { type: Function, required: true },
  favoriteIds: { type: Array, default: () => [] },
});

const emit = defineEmits([
  "reset-filter",
  "reload-products",
  "add-to-cart",
  "mark-broken",
  "toggle-favorite",
]);

/* Wishlist tersimpan di database melalui LandingPage. */
function isFavorite(product) {
  return props.favoriteIds.includes(Number(product.id));
}

function toggleWishlist(product) {
  emit("toggle-favorite", product);
}

/* feedback tombol tambah */
const justAdded = ref({});
const addTimers = [];

function isOutOfStock(product) {
  return Number(product?.stock ?? 0) <= 0;
}

function handleAdd(product) {
  if (isOutOfStock(product)) return;
  emit("add-to-cart", product);
  justAdded.value = { ...justAdded.value, [product.id]: true };
  const timer = setTimeout(() => {
    const next = { ...justAdded.value };
    delete next[product.id];
    justAdded.value = next;
  }, 1400);
  addTimers.push(timer);
}

/* countdown sampai akhir hari */
const countdown = ref(["00", "00", "00"]);
let tickTimer = null;

function tick() {
  const now = new Date();
  const end = new Date(now);
  end.setHours(23, 59, 59, 999);
  const total = Math.max(0, Math.floor((end - now) / 1000));
  const pad = (n) => String(n).padStart(2, "0");
  countdown.value = [
    pad(Math.floor(total / 3600)),
    pad(Math.floor((total % 3600) / 60)),
    pad(total % 60),
  ];
}

onMounted(() => {
  tick();
  tickTimer = setInterval(tick, 1000);
});

onBeforeUnmount(() => {
  clearInterval(tickTimer);
  addTimers.forEach(clearTimeout);
});

// props dipakai langsung di template
void props;
</script>

<style scoped>
/* Produk baru muncul memudar, produk lain bergeser halus saat filter berubah */
.product-enter-active {
  transition: opacity 0.5s ease;
}

.product-enter-from {
  opacity: 0;
}

.product-move {
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Badge "di keranjang" */
.badge-enter-active,
.badge-leave-active {
  transition:
    opacity 0.35s ease,
    transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}

.badge-enter-from,
.badge-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

/* Blok error / kosong */
.fade-in {
  animation: dm-fade-in 0.4s ease both;
}

@keyframes dm-fade-in {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .fade-in {
    animation: none;
  }
  .product-enter-active,
  .product-move,
  .badge-enter-active,
  .badge-leave-active {
    transition: none;
  }
}
</style>
