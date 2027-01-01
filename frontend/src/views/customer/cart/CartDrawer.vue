<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";

const props = defineProps({
  open: Boolean,
  cart: { type: Array, required: true },
  cartCount: { type: Number, required: true },
  cartTotal: { type: Number, required: true },
  hasStockIssue: { type: Boolean, default: false },
  storeOpen: { type: Boolean, default: true },
  productEmoji: { type: Function, required: true },
  formatPrice: { type: Function, required: true },
});

const emit = defineEmits([
  "close",
  "increase",
  "decrease",
  "remove",
  "checkout",
]);

/* ---------- gambar produk ---------- */
const brokenImages = ref({});

function getProductImage(item) {
  const key = item?.id ?? item?.name;
  if (!item || brokenImages.value[key]) return "";

  const raw =
    item.image_url ||
    item.photo_url ||
    item.image ||
    item.thumbnail ||
    item.photo ||
    "";

  return typeof raw === "string" ? raw.trim() : "";
}

function handleImageError(item) {
  const key = item?.id ?? item?.name;
  if (key !== undefined) {
    brokenImages.value = { ...brokenImages.value, [key]: true };
  }
}

/* ---------- total menghitung naik ---------- */
const displayedTotal = ref(0);
let rafId = null;

function animateTotal(target) {
  cancelAnimationFrame(rafId);

  const reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  if (reduceMotion || !target) {
    displayedTotal.value = target;
    return;
  }

  const from = displayedTotal.value;
  const duration = 650;
  const start = performance.now();

  const tick = (now) => {
    const progress = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    displayedTotal.value = Math.round(from + (target - from) * eased);
    if (progress < 1) rafId = requestAnimationFrame(tick);
  };

  rafId = requestAnimationFrame(tick);
}

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;
    displayedTotal.value = 0;
    animateTotal(Number(props.cartTotal || 0));
  },
  { immediate: true },
);

watch(
  () => props.cartTotal,
  (total) => {
    if (props.open) animateTotal(Number(total || 0));
  },
);

/* ---------- tutup dengan Esc ---------- */
function onKeydown(event) {
  if (event.key === "Escape" && props.open) emit("close");
}

onMounted(() => window.addEventListener("keydown", onKeydown));
onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  cancelAnimationFrame(rafId);
});

/* ---------- class Tailwind (light + dark) ---------- */
const stepBtnClass =
  "flex h-8 w-8 items-center justify-center rounded-lg border border-[#d9e3d3] bg-white text-base font-bold leading-none text-[#1d5a2a] transition duration-200 hover:border-[#1d5a2a] hover:bg-[#eef6ea] active:scale-90 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-emerald-300 dark:hover:border-emerald-400 dark:hover:bg-[#153322]";
</script>

<template>
  <Transition name="cart" :duration="450">
    <div v-if="open" class="fixed inset-0 z-50">
      <button
        type="button"
        aria-label="Tutup keranjang"
        class="overlay absolute inset-0 h-full w-full cursor-default bg-black/55 backdrop-blur-sm"
        @click="$emit('close')"
      ></button>

      <aside
        class="drawer absolute right-0 top-0 flex h-full w-full max-w-md flex-col overflow-hidden bg-[#f6f9f3] text-gray-900 shadow-[-30px_0_80px_-20px_rgba(6,40,22,0.55)] dark:bg-[#0B1B12] dark:text-[#F0F7F1] sm:rounded-l-[2rem]"
        role="dialog"
        aria-modal="true"
        aria-label="Keranjang belanja"
      >
        <!-- HEADER -->
        <div
          class="header-aurora relative flex items-center justify-between overflow-hidden px-5 py-5 text-white"
        >
          <span class="orb orb-a"></span>
          <span class="orb orb-b"></span>
          <span class="header-grid"></span>

          <div class="relative flex items-center gap-3">
            <div
              class="cart-badge relative flex h-11 w-11 items-center justify-center rounded-2xl border border-white/20 bg-white/10 backdrop-blur"
            >
              <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <path
                  d="M3 3h2l2.4 11.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H5"
                />
                <circle cx="10" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
              </svg>
              <span
                v-if="cartCount > 0"
                :key="cartCount"
                class="bump absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-extrabold text-[#3b2a00] shadow"
              >
                {{ cartCount }}
              </span>
            </div>
            <div>
              <h2 class="text-lg font-extrabold tracking-tight">
                Keranjang Belanja
              </h2>
              <p class="text-xs text-emerald-100/80">
                {{ cartCount }} barang dipilih
              </p>
            </div>
          </div>

          <button
            type="button"
            class="close-btn relative flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur hover:bg-white/25"
            aria-label="Tutup"
            @click="$emit('close')"
          >
            <svg
              class="h-4 w-4"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.4"
              stroke-linecap="round"
            >
              <path d="M6 6l12 12M18 6 6 18" />
            </svg>
          </button>
        </div>

        <!-- KOSONG -->
        <div
          v-if="cart.length === 0"
          class="fade-in flex flex-1 flex-col items-center justify-center p-8 text-center"
        >
          <div class="relative flex h-28 w-28 items-center justify-center">
            <span class="ring ring-1"></span>
            <span class="ring ring-2"></span>
            <div
              class="float relative flex h-24 w-24 items-center justify-center rounded-full bg-gradient-to-br from-[#e3f3e5] to-[#f1f6e6] text-5xl shadow-lg shadow-[#1d5a2a]/10 dark:from-[#173A27] dark:to-[#10251A] dark:shadow-none"
            >
              🛒
            </div>
          </div>
          <h3
            class="mt-5 text-base font-extrabold text-[#14502c] dark:text-[#F0F7F1]"
          >
            Keranjang masih kosong
          </h3>
          <p class="mt-1.5 text-sm text-gray-500 dark:text-[#91AA98]">
            Yuk, pilih produk kebutuhanmu!
          </p>
          <button
            type="button"
            class="shine-btn mt-6 rounded-2xl bg-gradient-to-r from-[#124a22] to-[#25803a] px-6 py-3 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/25 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl active:translate-y-0 active:scale-95 dark:from-emerald-700 dark:to-emerald-600"
            @click="$emit('close')"
          >
            Mulai Belanja
          </button>
        </div>

        <!-- DAFTAR ITEM -->
        <TransitionGroup
          v-else
          tag="div"
          name="item"
          appear
          class="scroll-soft relative flex-1 space-y-3 overflow-y-auto p-5"
        >
          <article
            v-for="(item, index) in cart"
            :key="item.id"
            :style="{ '--i': index }"
            class="item-card flex items-center gap-3 rounded-2xl border border-[#e4eadd] bg-white p-3 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-[#b9d3b4] hover:shadow-lg hover:shadow-[#1d5a2a]/10 dark:border-[#244632] dark:bg-[#10251A] dark:shadow-none dark:hover:border-[#3f7a58] dark:hover:shadow-none"
          >
            <div
              class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#eef6ea] text-3xl dark:bg-[#173A27]"
            >
              <img
                v-if="getProductImage(item)"
                :src="getProductImage(item)"
                :alt="item.name || 'Produk'"
                loading="lazy"
                class="h-full w-full object-cover transition duration-500 hover:scale-110"
                @error="handleImageError(item)"
              />
              <span v-else>{{ productEmoji(item) }}</span>
            </div>

            <div class="min-w-0 flex-1">
              <h3
                class="truncate text-sm font-bold text-[#1f2a1f] dark:text-[#F0F7F1]"
              >
                {{ item.name }}
              </h3>
              <p
                class="mt-0.5 text-xs font-semibold text-[#1d5a2a] dark:text-emerald-300"
              >
                {{ formatPrice(item.price) }}
              </p>

              <p
                v-if="Number(item.stock ?? 0) <= 0"
                class="mt-1 text-[11px] font-semibold text-red-600 dark:text-red-300"
              >
                Maaf, stok belum tersedia.
              </p>
              <p
                v-else-if="item.quantity > Number(item.stock)"
                class="mt-1 text-[11px] font-semibold text-red-600 dark:text-red-300"
              >
                Stok tersisa {{ item.stock }}. Kurangi jumlah pembelian.
              </p>

              <div class="mt-2 flex items-center gap-1.5">
                <button
                  type="button"
                  :class="stepBtnClass"
                  aria-label="Kurangi"
                  @click="$emit('decrease', item)"
                >
                  −
                </button>
                <span
                  :key="item.quantity"
                  class="bump w-8 text-center text-sm font-extrabold tabular-nums text-[#1f2a1f] dark:text-[#F0F7F1]"
                >
                  {{ item.quantity }}
                </span>
                <button
                  type="button"
                  :class="stepBtnClass"
                  :disabled="Number(item.stock ?? 0) <= 0 || item.quantity >= Number(item.stock)"
                  aria-label="Tambah"
                  @click="$emit('increase', item)"
                >
                  +
                </button>
              </div>
            </div>

            <div
              class="flex flex-col items-end justify-between gap-3 self-stretch"
            >
              <span
                :key="item.quantity"
                class="bump text-sm font-extrabold tabular-nums text-[#14502c] dark:text-emerald-300"
              >
                {{ formatPrice(item.price * item.quantity) }}
              </span>
              <button
                type="button"
                class="group flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-red-500 transition duration-200 hover:bg-red-50 hover:text-red-700 dark:text-red-300 dark:hover:bg-red-950/40 dark:hover:text-red-200"
                @click="$emit('remove', item)"
              >
                <svg
                  class="h-3.5 w-3.5 transition-transform duration-200 group-hover:-rotate-12 group-hover:scale-110"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path
                    d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v5M14 11v5"
                  />
                </svg>
                Hapus
              </button>
            </div>
          </article>
        </TransitionGroup>

        <!-- FOOTER -->
        <div
          v-if="cart.length"
          class="footer-rise border-t border-[#e2e8dc] bg-white/90 p-5 backdrop-blur dark:border-[#244632] dark:bg-[#0B1B12]/95"
        >
          <div
            class="rounded-2xl border border-[#d3e8d6] bg-gradient-to-br from-[#eef6ea] to-[#f8fbf4] p-4 dark:border-[#315840] dark:from-[#10251A] dark:to-[#153322]"
          >
            <div class="flex items-center justify-between text-sm">
              <span class="text-gray-500 dark:text-[#B4C9B9]"
                >Total belanja</span
              >
              <strong
                class="text-xl font-extrabold tabular-nums tracking-tight text-[#1d5a2a] dark:text-emerald-300"
              >
                {{ formatPrice(displayedTotal) }}
              </strong>
            </div>
            <p class="mt-2 text-[11px] text-gray-500 dark:text-[#91AA98]">
              Ongkos kirim dan biaya lainnya dihitung saat checkout.
            </p>
          </div>

          <p
            v-if="hasStockIssue"
            class="mt-3 text-center text-xs font-semibold text-red-600 dark:text-red-300"
          >
            Maaf, stok produk tidak tersedia atau jumlahnya melebihi stok.
          </p>

          <p
            v-if="!storeOpen"
            class="mt-3 text-center text-xs font-semibold text-amber-700 dark:text-amber-300"
          >
            Toko sedang tutup. Pesanan baru belum dapat dibuat.
          </p>

          <button
            type="button"
            :disabled="hasStockIssue || !storeOpen"
            class="shine-btn group mt-4 flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#124a22] to-[#25803a] py-3.5 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/25 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl active:translate-y-0 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none disabled:hover:translate-y-0 dark:from-emerald-700 dark:to-emerald-600"
            @click="$emit('checkout')"
          >
            {{ storeOpen ? "Checkout" : "Toko Tutup" }}
            <svg
              class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.4"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
          </button>
        </div>
      </aside>
    </div>
  </Transition>
</template>

<!--
  CSS hanya untuk animasi, pseudo-element, dan transisi Vue.
  Semua warna light/dark memakai utility `dark:` di template.
-->
<style scoped>
/* ============ Buka / tutup drawer ============ */
.cart-enter-active .overlay,
.cart-leave-active .overlay {
  transition: opacity 0.3s ease;
}
.cart-enter-active .drawer {
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}
.cart-leave-active .drawer {
  transition: transform 0.32s cubic-bezier(0.4, 0, 1, 1);
}
.cart-enter-from .overlay,
.cart-leave-to .overlay {
  opacity: 0;
}
.cart-enter-from .drawer,
.cart-leave-to .drawer {
  transform: translateX(100%);
}

/* ============ Header ============ */
.header-aurora {
  background: linear-gradient(
    120deg,
    #0b2f1a,
    #1d5a2a 45%,
    #14492a 70%,
    #0b2f1a
  );
  background-size: 220% 220%;
  animation: aurora 14s ease-in-out infinite;
}
.header-grid {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(
    rgba(255, 255, 255, 0.14) 1px,
    transparent 1px
  );
  background-size: 16px 16px;
  mask-image: linear-gradient(90deg, transparent 30%, #000 100%);
  -webkit-mask-image: linear-gradient(90deg, transparent 30%, #000 100%);
  opacity: 0.5;
}
.orb {
  position: absolute;
  border-radius: 9999px;
}
.orb-a {
  width: 9rem;
  height: 9rem;
  right: -2rem;
  top: -4rem;
  background: rgba(255, 255, 255, 0.07);
  animation: drift 9s ease-in-out infinite;
}
.orb-b {
  width: 8rem;
  height: 8rem;
  right: 5rem;
  bottom: -5.5rem;
  background: rgba(110, 231, 183, 0.14);
  animation: drift 11s ease-in-out infinite reverse;
}
.cart-badge {
  animation: bob 3.6s ease-in-out infinite;
}
.close-btn {
  transition:
    transform 0.35s cubic-bezier(0.3, 1.4, 0.5, 1),
    background-color 0.2s;
}
.close-btn:hover {
  transform: rotate(90deg);
}

.scroll-soft {
  scrollbar-width: thin;
  scrollbar-color: rgba(29, 90, 42, 0.45) transparent;
}

/* ============ Item keranjang masuk / keluar ============ */
.item-enter-active {
  transition:
    opacity 0.4s ease,
    transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
  transition-delay: calc(min(var(--i, 0), 6) * 45ms);
}
.item-leave-active {
  transition:
    opacity 0.28s ease,
    transform 0.32s cubic-bezier(0.4, 0, 1, 1);
  position: absolute;
  left: 1.25rem;
  right: 1.25rem;
}
.item-move {
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.item-enter-from {
  opacity: 0;
  transform: translateX(32px) scale(0.97);
}
.item-leave-to {
  opacity: 0;
  transform: translateX(-40px) scale(0.96);
}

/* ============ Angka "membal" saat berubah ============ */
.bump {
  display: inline-block;
  animation: bump 0.35s cubic-bezier(0.2, 1.6, 0.4, 1);
}

/* ============ Keranjang kosong ============ */
.fade-in {
  animation: fade-in 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.float {
  animation: float 3.4s ease-in-out infinite;
}
.ring {
  position: absolute;
  inset: 0;
  border-radius: 9999px;
  border: 2px solid rgba(29, 90, 42, 0.35);
  opacity: 0;
  animation: ring 2.8s ease-out infinite;
}
.ring-1 {
  animation-delay: 0.3s;
}
.ring-2 {
  animation-delay: 1.5s;
}

/* ============ Footer & tombol ============ */
.footer-rise {
  animation: footer-rise 0.5s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
}
.shine-btn {
  position: relative;
  overflow: hidden;
}
.shine-btn::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.32) 50%,
    transparent 70%
  );
  transform: translateX(-120%);
}
.shine-btn:hover::after {
  transform: translateX(120%);
  transition: transform 0.8s ease;
}

/* ============ Keyframes ============ */
@keyframes aurora {
  0%,
  100% {
    background-position: 0% 50%;
  }
  50% {
    background-position: 100% 50%;
  }
}
@keyframes drift {
  0%,
  100% {
    transform: translate(0, 0) scale(1);
  }
  50% {
    transform: translate(-14px, 12px) scale(1.08);
  }
}
@keyframes bob {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-3px);
  }
}
@keyframes bump {
  0% {
    transform: scale(0.6);
    opacity: 0.4;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}
@keyframes fade-in {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@keyframes float {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-8px);
  }
}
@keyframes ring {
  0% {
    transform: scale(0.85);
    opacity: 0.55;
  }
  100% {
    transform: scale(1.5);
    opacity: 0;
  }
}
@keyframes footer-rise {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* ============ Hormati preferensi gerak ============ */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
    transition-delay: 0s !important;
  }
}
</style>
