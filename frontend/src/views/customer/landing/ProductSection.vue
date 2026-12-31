<template>
  <section id="produk" class="mt-12 scroll-mt-32">
    <!-- HEADER -->
    <div
      v-reveal
      class="sticky top-[56px] z-20 -mx-4 mb-4 flex flex-wrap items-end justify-between gap-4 bg-[#f7f8f5]/95 px-4 py-3 backdrop-blur-md dark:bg-[#06130D]/95 md:static md:mx-0 md:mb-6 md:bg-transparent md:px-0 md:py-0 md:backdrop-blur-none"
    >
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

    <div
      role="status"
      class="flex items-center justify-center overflow-hidden text-xs font-semibold text-[#123d28] transition-[height] dark:text-[#E7C66D] sm:hidden"
      :style="{ height: `${Math.min(pullDistance, 56)}px` }"
      :aria-hidden="pullDistance === 0"
    >
      {{
        pullDistance > PULL_THRESHOLD
          ? "Lepaskan untuk memuat ulang"
          : "Tarik untuk memuat ulang"
      }}
    </div>

    <!-- LOADING -->
    <div
      v-if="loading"
      aria-busy="true"
      class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3 [scrollbar-width:none] sm:grid sm:grid-cols-3 sm:gap-4 sm:overflow-visible sm:pb-0 sm:snap-none lg:grid-cols-4 xl:grid-cols-5"
    >
      <div
        v-for="n in 5"
        :key="n"
        class="w-[78vw] max-w-[19rem] shrink-0 snap-start rounded-2xl border border-[#efe8d0] bg-white p-2 dark:border-transparent dark:bg-white/[0.05] sm:w-auto sm:max-w-none sm:shrink"
      >
        <div
          class="aspect-[4/3] rounded-xl bg-[#eef0e4] motion-safe:animate-pulse dark:bg-white/10"
        ></div>
        <div class="space-y-2.5 p-2 pt-4">
          <div
            class="h-2.5 w-1/3 rounded-full bg-[#eef0e4] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-3.5 w-4/5 rounded-full bg-[#eef0e4] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-3.5 w-2/5 rounded-full bg-[#eef0e4] motion-safe:animate-pulse dark:bg-white/10"
          ></div>
          <div
            class="h-10 rounded-full bg-[#eef0e4] motion-safe:animate-pulse dark:bg-white/10"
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
      class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3 [scrollbar-width:none] sm:grid sm:grid-cols-3 sm:gap-4 sm:overflow-visible sm:pb-0 sm:snap-none lg:grid-cols-4 xl:grid-cols-5"
      data-product-scroll
      @touchstart.passive="startPullRefresh"
      @touchmove="updatePullRefresh"
      @touchend="finishPullRefresh"
      @touchcancel="cancelPullRefresh"
    >
      <article
        v-for="(product, index) in filteredProducts"
        :key="product.id"
        v-reveal="(index % 5) * 70"
        class="group relative flex w-[78vw] max-w-[19rem] shrink-0 snap-start flex-col overflow-hidden rounded-3xl border border-[#e7e9db] bg-white shadow-sm transition duration-300 ease-out hover:border-[#b9d3a4] hover:shadow-xl hover:shadow-[#123d28]/10 motion-safe:hover:-translate-y-1 dark:border-white/10 dark:bg-[#10251A] dark:shadow-none dark:hover:border-[#E7C66D]/50 dark:hover:bg-[#142d1f] sm:w-auto sm:max-w-none sm:shrink"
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
              ? 'bg-[#fde8e8] text-red-500 dark:bg-[#3a1a1d] dark:text-red-300'
              : 'bg-white/90 text-[#667060] dark:bg-[#06130D]/80 dark:text-[#B7CDBC]',
          ]"
          @click="toggleWishlist(product)"
        >
          <span aria-hidden="true">{{ isFavorite(product) ? "♥" : "♡" }}</span>
        </button>

        <!-- image -->
        <button
          type="button"
          data-fly-origin
          class="relative m-2 mb-0 aspect-[4/3] overflow-hidden rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] bg-gradient-to-br from-[#f6f1de] to-[#e9f1dc] text-left dark:from-white/[0.08] dark:to-white/[0.04]"
          :aria-label="`Lihat detail ${product.name}`"
          @click="openProductSheet(product, index)"
        >
          <img
            v-if="showImage(product)"
            :src="productImage(product)"
            :alt="product.name"
            loading="lazy"
            class="h-full w-full object-cover transition duration-700 ease-in-out group-hover:scale-105 dark:brightness-90 dark:group-hover:brightness-100"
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
              class="absolute bottom-2 left-2 rounded-full bg-[#123d28]/90 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur dark:bg-[#06130D]/90 dark:text-[#E7C66D]"
            >
              {{ quantityInCart(product) }} di keranjang
            </span>
          </Transition>
        </button>

        <!-- info -->
        <div class="flex flex-1 flex-col p-4 pt-3">
          <p class="text-[11px] font-medium text-[#667060] dark:text-[#91AA98]">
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
            <span class="text-[#667060] dark:text-[#91AA98]">
              ({{ product.reviews_count }} ulasan)
            </span>
          </div>

          <div
            class="mb-4 mt-3 flex flex-wrap items-baseline gap-x-2 gap-y-0.5"
          >
            <span
              class="text-lg font-extrabold tracking-tight text-[#123d28] dark:text-[#F3D57E]"
            >
              {{ formatPrice(product.price) }}
            </span>
            <span
              class="text-xs text-[#667060] line-through dark:text-[#91AA98]"
            >
              {{ formatPrice(originalPrice(product.price, index)) }}
            </span>
          </div>

          <p
            v-if="isOutOfStock(product)"
            class="mt-auto rounded-full bg-red-50 px-3 py-2.5 text-center text-xs font-semibold text-red-600 dark:bg-red-950/30 dark:text-red-300"
          >
            Maaf, stok belum tersedia.
          </p>

          <button
            v-else
            type="button"
            :class="[
              'mt-auto flex min-h-11 w-full items-center justify-center gap-1.5 rounded-full py-2.5 text-xs font-bold transition duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] focus-visible:ring-offset-2 active:scale-95 dark:focus-visible:ring-offset-[#06130D]',
              justAdded[product.id]
                ? 'bg-[#1f6b44] text-white dark:bg-[#80D6A0] dark:text-[#06130D]'
                : 'bg-[#123d28] text-white shadow-md shadow-[#123d28]/20 hover:bg-[#1f6b44] dark:bg-[#E7C66D] dark:text-[#10251A] dark:shadow-none dark:hover:bg-[#f3d57e]',
            ]"
            @click="handleAdd(product, $event)"
          >
            <span aria-live="polite">{{ addLabel(product) }}</span>
          </button>
        </div>
      </article>
    </TransitionGroup>

    <!-- EMPTY -->
    <div
      v-if="!loading && !loadError && !filteredProducts.length"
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

    <Transition name="product-sheet">
      <div
        v-if="selectedProduct"
        class="fixed inset-0 z-[80] flex items-end bg-black/55 backdrop-blur-sm sm:items-center sm:justify-center sm:p-4"
        @click.self="closeProductSheet"
      >
        <section
          role="dialog"
          aria-modal="true"
          :aria-label="`Detail ${selectedProduct.name}`"
          :class="[
            'w-full overflow-y-auto overscroll-contain rounded-t-3xl border border-[#efe8d0] bg-white [color-scheme:light] dark:[color-scheme:dark] pb-[calc(1.5rem+env(safe-area-inset-bottom))] shadow-2xl dark:border-[#244632] dark:bg-[#10251A] sm:max-w-lg sm:rounded-3xl sm:pb-6',
            sheetExpanded ? 'max-h-[94vh]' : 'max-h-[78vh]',
          ]"
          @touchstart.passive="startSheetGesture"
          @touchend="finishSheetGesture"
          @touchcancel="cancelSheetGesture"
        >
          <div
            class="sticky top-0 z-10 bg-white/95 px-5 pb-3 pt-3 backdrop-blur dark:bg-[#10251A]/95"
          >
            <div
              class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-[#d8dece] dark:bg-[#42634d]"
            ></div>
            <div class="flex items-center justify-between gap-4">
              <p
                class="text-xs font-bold uppercase tracking-wider text-[#667060] dark:text-[#91AA98]"
              >
                Detail produk
              </p>
              <button
                type="button"
                aria-label="Tutup detail produk"
                class="flex h-9 w-9 items-center justify-center rounded-full bg-[#eef4e6] text-lg font-bold text-[#123d28] dark:bg-white/10 dark:text-white"
                @click="closeProductSheet"
              >
                ×
              </button>
            </div>
          </div>

          <div class="px-5">
            <div
              data-fly-origin
              class="aspect-[4/3] overflow-hidden rounded-2xl bg-gradient-to-br from-[#f6f1de] to-[#e9f1dc] dark:from-white/[0.08] dark:to-white/[0.04]"
            >
              <img
                v-if="showImage(selectedProduct)"
                :src="productImage(selectedProduct)"
                :alt="selectedProduct.name"
                class="h-full w-full object-cover"
                @error="$emit('mark-broken', selectedProduct)"
              />
              <div
                v-else
                class="flex h-full items-center justify-center text-7xl"
                role="img"
                :aria-label="selectedProduct.name"
              >
                {{ productEmoji(selectedProduct) }}
              </div>
            </div>
            <p
              class="mt-4 text-xs font-medium text-[#667060] dark:text-[#91AA98]"
            >
              {{ selectedProduct.code }}
            </p>
            <h3
              class="mt-1 text-xl font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
            >
              {{ selectedProduct.name }}
            </h3>
            <p
              v-if="selectedProduct.description"
              class="mt-2 text-sm leading-6 text-[#5b6a5e] dark:text-[#A9C0AE]"
            >
              {{ selectedProduct.description }}
            </p>
            <div class="mt-4 flex items-baseline gap-2">
              <span
                class="text-xl font-extrabold text-[#123d28] dark:text-[#F3D57E]"
              >
                {{ formatPrice(selectedProduct.price) }}
              </span>
              <span
                class="text-sm text-[#667060] line-through dark:text-[#91AA98]"
              >
                {{
                  formatPrice(
                    originalPrice(selectedProduct.price, selectedProductIndex),
                  )
                }}
              </span>
            </div>
            <p
              class="mt-2 text-xs font-semibold text-[#5b6a5e] dark:text-[#A9C0AE]"
            >
              {{
                isOutOfStock(selectedProduct)
                  ? "Stok belum tersedia"
                  : `Stok tersedia: ${selectedProduct.stock}`
              }}
            </p>
            <button
              type="button"
              :disabled="isOutOfStock(selectedProduct)"
              class="mt-5 w-full rounded-full bg-[#123d28] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#1f6b44] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] disabled:cursor-not-allowed disabled:bg-gray-300 dark:bg-[#E7C66D] dark:text-[#123d28] dark:hover:bg-[#f0d589] dark:disabled:bg-white/10 dark:disabled:text-[#91AA98]"
              @click="handleAdd(selectedProduct, $event)"
            >
              <span aria-live="polite">{{
                isOutOfStock(selectedProduct)
                  ? "Stok habis"
                  : addLabel(selectedProduct)
              }}</span>
            </button>
            <p
              class="mt-3 text-center text-[11px] text-[#667060] dark:text-[#91AA98]"
            >
              {{
                sheetExpanded
                  ? "Geser ke bawah untuk menutup"
                  : "Geser ke atas untuk memperluas"
              }}
            </p>
          </div>
        </section>
      </div>
    </Transition>
  </section>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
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

const PULL_THRESHOLD = 85;

/* Wishlist tersimpan di database melalui LandingPage. */
function isFavorite(product) {
  return props.favoriteIds.includes(Number(product.id));
}

function toggleWishlist(product) {
  emit("toggle-favorite", product);
}

/* feedback tombol tambah: "added" atau "max" */
const justAdded = ref({});
const addTimers = new Map();
const selectedProduct = ref(null);
const selectedProductIndex = ref(0);
const sheetExpanded = ref(false);
const pullDistance = ref(0);
let sheetTouchStart = null;
let pullTouchStart = null;
let previousBodyOverflow = "";

watch(selectedProduct, (product, previous) => {
  if (product && !previous) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
  } else if (!product) {
    document.body.style.overflow = previousBodyOverflow;
  }
});

function openProductSheet(product, index) {
  selectedProduct.value = product;
  selectedProductIndex.value = index;
  sheetExpanded.value = false;
}

function closeProductSheet() {
  selectedProduct.value = null;
  sheetExpanded.value = false;
}

function onSheetKeydown(event) {
  if (event.key === "Escape" && selectedProduct.value) closeProductSheet();
}

function startSheetGesture(event) {
  const touch = event.touches[0];
  sheetTouchStart = {
    x: touch.clientX,
    y: touch.clientY,
    scrollTop: event.currentTarget.scrollTop,
  };
}

function finishSheetGesture(event) {
  if (!sheetTouchStart) return;
  const touch = event.changedTouches[0];
  const deltaX = touch.clientX - sheetTouchStart.x;
  const deltaY = touch.clientY - sheetTouchStart.y;
  // Hanya boleh tutup kalau geseran DIMULAI saat sheet sudah di paling atas
  const canDismissDown = sheetTouchStart.scrollTop <= 0;

  if (Math.abs(deltaX) > 80 && Math.abs(deltaX) > Math.abs(deltaY)) {
    closeProductSheet();
  } else if (deltaY < -60) {
    sheetExpanded.value = true;
  } else if (deltaY > 90 && canDismissDown) {
    closeProductSheet();
  }

  sheetTouchStart = null;
}

function cancelSheetGesture() {
  sheetTouchStart = null;
}

function startPullRefresh(event) {
  const touch = event.touches[0];
  const rail = event.currentTarget;
  // window.scrollY: supaya scroll halaman biasa tidak memicu muat ulang
  if (window.innerWidth < 640 && window.scrollY <= 0 && rail.scrollLeft <= 0) {
    pullTouchStart = { x: touch.clientX, y: touch.clientY };
  }
}

function updatePullRefresh(event) {
  if (!pullTouchStart) return;
  const touch = event.touches[0];
  const deltaX = touch.clientX - pullTouchStart.x;
  const deltaY = touch.clientY - pullTouchStart.y;
  if (deltaY > 10 && deltaY > Math.abs(deltaX) * 1.2) {
    if (event.cancelable) event.preventDefault();
    pullDistance.value = Math.min(deltaY, 100);
  } else {
    pullDistance.value = 0;
  }
}

function finishPullRefresh() {
  if (!pullTouchStart) return;
  const shouldReload = pullDistance.value > PULL_THRESHOLD;
  cancelPullRefresh();
  if (shouldReload) emit("reload-products");
}

function cancelPullRefresh() {
  pullTouchStart = null;
  pullDistance.value = 0;
}

function isOutOfStock(product) {
  return Number(product?.stock ?? 0) <= 0;
}

function addLabel(product) {
  const state = justAdded.value[product.id];
  if (state === "added") return "✓ Ditambahkan";
  if (state === "max") return "Stok maksimal di keranjang";
  return "+ Tambah ke keranjang";
}

function findCartTarget() {
  const visible = [...document.querySelectorAll("[data-cart-target]")].filter(
    (element) => element.getClientRects().length,
  );
  return visible.find((el) => el.dataset.cartTarget === "mobile") || visible[0];
}

function bounce(element) {
  element.animate?.(
    [
      { transform: "scale(1)", boxShadow: "0 0 0 0 rgb(227 191 99 / 70%)" },
      {
        transform: "scale(1.18)",
        boxShadow: "0 0 0 8px rgb(227 191 99 / 35%)",
      },
      { transform: "scale(1)", boxShadow: "0 0 0 14px rgb(227 191 99 / 0%)" },
    ],
    { duration: 420, easing: "ease-out" },
  );
}

function animateFlyToCart(product, trigger) {
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  const origin = trigger
    ?.closest('article, [role="dialog"]')
    ?.querySelector("[data-fly-origin]");
  const target = findCartTarget();
  if (!origin || !target) return;

  const originRect = origin.getBoundingClientRect();
  const targetRect = target.getBoundingClientRect();
  if (!originRect.width || !originRect.height) return;

  const size = 84;
  const startX = originRect.left + originRect.width / 2;
  const startY = originRect.top + originRect.height / 2;
  const deltaX = targetRect.left + targetRect.width / 2 - startX;
  const deltaY = targetRect.top + targetRect.height / 2 - startY;

  const flyer = document.createElement("div");
  flyer.setAttribute("aria-hidden", "true");
  Object.assign(flyer.style, {
    position: "fixed",
    left: `${startX - size / 2}px`,
    top: `${startY - size / 2}px`,
    width: `${size}px`,
    height: `${size}px`,
    boxSizing: "border-box",
    display: "grid",
    placeItems: "center",
    overflow: "hidden",
    borderRadius: "50%",
    border: "3px solid #fff",
    background: "#fff",
    boxShadow: "0 12px 28px rgb(18 61 40 / 32%)",
    pointerEvents: "none",
    zIndex: "9999",
  });

  if (props.showImage(product)) {
    const image = document.createElement("img");
    image.src = props.productImage(product);
    image.alt = "";
    Object.assign(image.style, {
      width: "100%",
      height: "100%",
      objectFit: "cover",
      borderRadius: "50%",
    });
    flyer.append(image);
  } else {
    flyer.textContent = props.productEmoji(product);
    flyer.style.fontSize = "2.5rem";
  }

  document.body.append(flyer);

  const finish = () => {
    flyer.remove();
    if (target.isConnected) bounce(target);
  };

  if (typeof flyer.animate !== "function") {
    finish();
    return;
  }

  // Lintasan parabola: X bergerak rata, Y naik dulu lalu meluncur ke keranjang
  const lift = 100;
  const steps = 20;
  const frames = Array.from({ length: steps + 1 }, (_, i) => {
    const t = i / steps;
    const x = deltaX * t;
    const y = deltaY * t - lift * 4 * t * (1 - t);
    const scale = 1 - 0.75 * t * t;
    return {
      transform: `translate3d(${x}px, ${y}px, 0) scale(${scale})`,
      opacity: t < 0.85 ? 1 : 1 - (t - 0.85) * 4,
    };
  });

  const animation = flyer.animate(frames, {
    duration: 800,
    easing: "cubic-bezier(0.45, 0, 0.55, 1)",
    fill: "forwards",
  });
  animation.onfinish = finish;
  animation.oncancel = () => flyer.remove();
}

function showFeedback(id, state) {
  clearTimeout(addTimers.get(id));
  justAdded.value = { ...justAdded.value, [id]: state };
  addTimers.set(
    id,
    setTimeout(() => {
      const next = { ...justAdded.value };
      delete next[id];
      justAdded.value = next;
      addTimers.delete(id);
    }, 1400),
  );
}

function handleAdd(product, event) {
  if (isOutOfStock(product)) return;
  const canAdd = props.quantityInCart(product) < Number(product.stock);
  const trigger = event?.currentTarget;

  emit("add-to-cart", product);
  showFeedback(product.id, canAdd ? "added" : "max");
  if (!canAdd) return;

  try {
    animateFlyToCart(product, trigger);
  } catch (error) {
    console.warn("Animasi produk ke keranjang gagal:", error);
  }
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
  window.addEventListener("keydown", onSheetKeydown);
});

onBeforeUnmount(() => {
  clearInterval(tickTimer);
  addTimers.forEach(clearTimeout);
  window.removeEventListener("keydown", onSheetKeydown);
  if (selectedProduct.value)
    document.body.style.overflow = previousBodyOverflow;
});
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

.product-sheet-enter-active,
.product-sheet-leave-active {
  transition:
    opacity 0.25s ease,
    transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
}

.product-sheet-enter-from,
.product-sheet-leave-to {
  opacity: 0;
  transform: translateY(100%);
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
  .badge-leave-active,
  .product-sheet-enter-active,
  .product-sheet-leave-active {
    transition: none;
  }
}
</style>
