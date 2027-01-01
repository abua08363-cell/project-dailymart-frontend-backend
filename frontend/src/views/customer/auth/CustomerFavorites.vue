<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { RouterLink } from "vue-router";
import customerClient from "../../../api/customerClient";
import {
  customerDark,
  toggleCustomerTheme,
} from "../../../composables/useDailyMartTheme";

const products = ref([]);
const loading = ref(true);
const errorMessage = ref("");
const removingId = ref(null);
const notice = ref("");
let noticeTimer;

const formatPrice = (value) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value) || 0);

function showNotice(message) {
  clearTimeout(noticeTimer);
  notice.value = message;
  noticeTimer = setTimeout(() => (notice.value = ""), 3500);
}

async function loadFavorites() {
  loading.value = true;
  errorMessage.value = "";
  try {
    const response = await customerClient.get("/customer/wishlist");
    products.value = response.data?.data || [];
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message ||
      "Daftar favorit gagal dimuat. Silakan coba lagi.";
  } finally {
    loading.value = false;
  }
}

async function removeFavorite(product) {
  removingId.value = product.id;
  notice.value = "";
  try {
    await customerClient.delete(`/customer/wishlist/${product.id}`);
    products.value = products.value.filter(
      (item) => Number(item.id) !== Number(product.id),
    );
    showNotice(`${product.name} dihapus dari favorit.`);
  } catch (error) {
    showNotice(
      error.response?.data?.message || "Produk gagal dihapus dari favorit.",
    );
  } finally {
    removingId.value = null;
  }
}

// Kartu miring 3D mengikuti kursor (mouse saja)
function tilt(event) {
  if (event.pointerType !== "mouse") return;
  const el = event.currentTarget;
  const box = el.getBoundingClientRect();
  const x = (event.clientX - box.left) / box.width;
  const y = (event.clientY - box.top) / box.height;
  el.style.setProperty("--rx", `${(0.5 - y) * 9}deg`);
  el.style.setProperty("--ry", `${(x - 0.5) * 9}deg`);
  el.style.setProperty("--mx", `${x * 100}%`);
  el.style.setProperty("--my", `${y * 100}%`);
}

function resetTilt(event) {
  event.currentTarget.style.setProperty("--rx", "0deg");
  event.currentTarget.style.setProperty("--ry", "0deg");
}

// Kunci ukuran kartu supaya tidak melar saat animasi keluar
function lockSize(el) {
  Object.assign(el.style, {
    width: `${el.offsetWidth}px`,
    height: `${el.offsetHeight}px`,
    left: `${el.offsetLeft}px`,
    top: `${el.offsetTop}px`,
  });
}

onMounted(loadFavorites);
onBeforeUnmount(() => clearTimeout(noticeTimer));
</script>

<template>
  <main
    :class="[
      'min-h-screen px-4 py-8 transition-colors duration-300 sm:px-6 lg:px-8',
      customerDark
        ? 'dark bg-[#06130D] text-[#F0F7F1]'
        : 'bg-[#f6f5ec] text-[#173324]',
    ]"
  >
    <div class="mx-auto max-w-7xl">
      <RouterLink
        to="/"
        class="back mb-4 inline-flex items-center gap-2 text-sm font-semibold text-[#2f6b45] dark:text-emerald-300"
      >
        <span class="arrow">←</span> Kembali ke beranda
      </RouterLink>

      <header
        class="hero relative mb-8 overflow-hidden rounded-3xl px-6 py-8 text-white sm:px-10 sm:py-10"
      >
        <span
          v-for="n in 7"
          :key="n"
          class="float-heart"
          :style="{ '--n': n }"
          aria-hidden="true"
          >♥</span
        >
        <div class="relative">
          <div class="mb-5 flex justify-end">
            <button
              type="button"
              :aria-label="
                customerDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'
              "
              :title="customerDark ? 'Light Mode' : 'Dark Mode'"
              class="flex h-10 w-10 items-center justify-center rounded-full border border-[#e3bf63]/50 bg-white/10 text-white backdrop-blur transition hover:rotate-12 hover:scale-110 hover:bg-white/20"
              @click="toggleCustomerTheme"
            >
              <svg
                v-if="customerDark"
                viewBox="0 0 24 24"
                class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
              >
                <circle cx="12" cy="12" r="4" />
                <path
                  d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"
                />
              </svg>
              <svg
                v-else
                viewBox="0 0 24 24"
                class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
              >
                <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
              </svg>
            </button>
          </div>

          <h1 class="title text-3xl font-black tracking-tight sm:text-5xl">
            Favorit Saya
          </h1>
          <p class="mt-2 text-sm text-emerald-100 sm:text-base">
            Kumpulan produk pilihan yang kamu simpan.
          </p>
          <p
            class="mt-5 inline-flex rounded-full border border-[#e3bf63]/40 bg-white/10 px-4 py-2 text-sm font-bold backdrop-blur"
          >
            <span :key="products.length" class="bump mr-1 text-[#f3d98e]">{{
              products.length
            }}</span>
            Produk
          </p>
        </div>
      </header>

      <div
        v-if="loading"
        class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
        aria-busy="true"
      >
        <div
          v-for="n in 5"
          :key="n"
          class="shimmer h-72 rounded-2xl bg-[#e3ebe0] dark:bg-[#10251A]"
        ></div>
      </div>

      <div
        v-else-if="errorMessage"
        role="alert"
        class="panel rounded-2xl bg-white px-6 py-12 text-center dark:bg-[#10251A]"
      >
        <p class="font-semibold text-red-600 dark:text-red-300">
          {{ errorMessage }}
        </p>
        <button type="button" class="cta mt-4" @click="loadFavorites">
          Coba Lagi
        </button>
      </div>

      <div
        v-else-if="products.length === 0"
        class="panel rounded-3xl bg-white px-6 py-16 text-center dark:bg-[#10251A]"
      >
        <div class="beat mb-4 text-7xl text-rose-500" aria-hidden="true">♥</div>
        <h2 class="text-xl font-bold">Belum Ada Produk Favorit</h2>
        <p
          class="mx-auto mt-2 max-w-md text-sm text-[#5f7465] dark:text-[#A9C0AE]"
        >
          Tekan ikon hati pada produk yang kamu sukai untuk menyimpannya di
          sini.
        </p>
        <RouterLink to="/" class="cta mt-6">Jelajahi Produk</RouterLink>
      </div>

      <TransitionGroup
        v-else
        tag="div"
        name="card"
        appear
        class="relative grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-5 lg:grid-cols-4 xl:grid-cols-5"
        @before-leave="lockSize"
      >
        <div
          v-for="(product, index) in products"
          :key="product.id"
          class="flex min-w-0"
          :style="{ '--i': Math.min(index, 10) }"
        >
          <article
            class="tilt relative flex w-full min-w-0 flex-col overflow-hidden rounded-2xl border border-[#e3bf63]/20 bg-white dark:bg-[#10251A]"
            @pointermove="tilt"
            @pointerleave="resetTilt"
          >
            <div
              class="frame relative aspect-[4/3] overflow-hidden bg-[#e8f0e4] dark:bg-[#193D2A]"
            >
              <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                loading="lazy"
                class="photo h-full w-full object-cover"
              />
              <div
                v-else
                class="photo flex h-full items-center justify-center text-5xl"
                aria-hidden="true"
              >
                🛒
              </div>
              <span
                class="absolute left-2 top-2 z-10 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-[#245237] shadow dark:bg-[#06130D]/90 dark:text-emerald-200"
              >
                {{ product.category?.name || "Produk" }}
              </span>
            </div>

            <div class="flex flex-1 flex-col p-3 sm:p-4">
              <h2 class="line-clamp-2 min-h-10 text-sm font-bold sm:text-base">
                {{ product.name }}
              </h2>
              <p
                class="mt-2 text-lg font-black text-[#1d7043] dark:text-emerald-300"
              >
                {{ formatPrice(product.price) }}
              </p>
              <p class="mb-3 mt-1 text-xs text-[#5f7465] dark:text-[#A9C0AE]">
                Stok: {{ product.stock ?? 0 }}
              </p>

              <button
                type="button"
                :disabled="removingId === product.id"
                class="remove relative mt-auto rounded-full border border-rose-200 px-3 py-2.5 text-xs font-bold text-rose-600 dark:border-rose-900 dark:text-rose-300 sm:text-sm"
                @click="removeFavorite(product)"
              >
                <template v-if="removingId === product.id">
                  <span
                    v-for="n in 8"
                    :key="n"
                    class="spark"
                    :style="{ '--n': n }"
                    aria-hidden="true"
                    >♥</span
                  >
                  Menghapus...
                </template>
                <template v-else>♥ Hapus Favorit</template>
              </button>
            </div>
          </article>
        </div>
      </TransitionGroup>
    </div>

    <Transition name="toast">
      <div
        v-if="notice"
        role="status"
        class="toast fixed inset-x-4 bottom-5 z-50 mx-auto max-w-md overflow-hidden rounded-2xl bg-[#123d28] px-5 py-3.5 text-center text-sm font-semibold text-white shadow-2xl ring-1 ring-[#e3bf63]/50"
      >
        {{ notice }}
      </div>
    </Transition>
  </main>
</template>

<style scoped>
.back {
  animation: fade-up 0.6s backwards;
}
.arrow {
  transition: transform 0.3s;
}
.back:hover .arrow {
  transform: translateX(-5px);
}

.hero {
  background: linear-gradient(120deg, #082a1b, #1f7a48, #0f4a31, #082a1b);
  background-size: 300% 300%;
  box-shadow:
    0 24px 48px -24px rgb(8 60 38 / 0.7),
    inset 0 0 0 1px rgb(227 191 99 / 0.35);
  animation:
    flow 14s ease infinite,
    fade-up 0.8s backwards;
}
.hero::after,
.frame::after {
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  background: linear-gradient(
    110deg,
    transparent 40%,
    rgb(255 230 160 / 0.22) 50%,
    transparent 60%
  );
  transform: translateX(-100%);
}
.hero::after {
  animation: sweep-slow 8s ease-in-out infinite;
}
.title {
  animation: fade-up 0.8s 0.15s backwards;
}
.title::after {
  content: "";
  display: block;
  width: 72px;
  height: 3px;
  margin-top: 8px;
  border-radius: 99px;
  background: linear-gradient(90deg, #f3d98e, transparent);
  animation: grow 1s 0.5s backwards;
  transform-origin: left;
}
.float-heart {
  position: absolute;
  bottom: -2rem;
  left: calc(var(--n) * 13%);
  font-size: calc(0.8rem + var(--n) * 0.2rem);
  color: #ff8fa3;
  opacity: 0;
  animation: rise 7s calc(var(--n) * -1.3s) linear infinite;
}
.bump {
  display: inline-block;
  animation: bump 0.5s ease;
}
.beat {
  animation: beat 1.4s ease-in-out infinite;
}
.panel {
  animation: fade-up 0.6s backwards;
}
.cta {
  display: inline-flex;
  border-radius: 999px;
  background: linear-gradient(110deg, #1d7043, #0f4a31);
  color: white;
  padding: 0.75rem 1.5rem;
  font-size: 0.875rem;
  font-weight: 700;
  transition:
    transform 0.25s,
    box-shadow 0.25s;
}
.cta:hover {
  transform: translateY(-3px);
  box-shadow: 0 10px 22px rgb(29 112 67 / 0.35);
}

.tilt {
  transform: perspective(800px) rotateX(var(--rx, 0deg))
    rotateY(var(--ry, 0deg));
  box-shadow: 0 4px 14px rgb(18 61 40 / 0.1);
  transition:
    transform 0.15s ease-out,
    box-shadow 0.4s,
    border-color 0.4s;
}
.tilt:hover {
  border-color: #e3bf63;
  box-shadow:
    0 22px 40px -12px rgb(18 61 40 / 0.35),
    0 0 0 3px rgb(227 191 99 / 0.18);
}
.tilt::after {
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  opacity: 0;
  background: radial-gradient(
    circle at var(--mx, 50%) var(--my, 50%),
    rgb(255 255 255 / 0.25),
    transparent 55%
  );
  transition: opacity 0.3s;
}
.tilt:hover::after {
  opacity: 1;
}
.photo {
  transition: transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}
.tilt:hover .photo {
  transform: scale(1.09);
}
.frame::after {
  transition: transform 0.9s ease;
}
.tilt:hover .frame::after {
  transform: translateX(100%);
}

.remove {
  transition:
    background 0.25s,
    color 0.25s,
    transform 0.15s,
    box-shadow 0.25s;
}
.remove:hover:not(:disabled) {
  background: #e11d48;
  color: white;
  box-shadow: 0 8px 18px rgb(225 29 72 / 0.3);
}
.remove:active {
  transform: scale(0.93);
}
.remove:disabled {
  cursor: wait;
}
.spark {
  position: absolute;
  left: 50%;
  top: 50%;
  pointer-events: none;
  animation: burst 0.7s ease-out forwards;
}

.shimmer {
  position: relative;
  overflow: hidden;
}
.shimmer::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    100deg,
    transparent 30%,
    rgb(255 255 255 / 0.35),
    transparent 70%
  );
  animation: sweep 1.3s infinite;
}

/* Garis waktu pada notifikasi */
.toast::after {
  content: "";
  position: absolute;
  left: 0;
  bottom: 0;
  width: 100%;
  height: 3px;
  background: #e3bf63;
  transform-origin: left;
  animation: drain 3.5s linear forwards;
}

.card-enter-active {
  transition:
    opacity 0.6s,
    transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
  transition-delay: calc(var(--i) * 80ms);
}
.card-enter-from {
  opacity: 0;
  transform: translateY(36px) scale(0.94);
}
.card-leave-active {
  position: absolute;
  transition:
    opacity 0.4s,
    transform 0.4s ease-in;
}
.card-leave-to {
  opacity: 0;
  transform: scale(0.4) rotate(-10deg);
}
.card-move {
  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
.toast-enter-active,
.toast-leave-active {
  transition:
    opacity 0.3s,
    transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(30px);
}

@keyframes flow {
  50% {
    background-position: 100% 50%;
  }
}
@keyframes fade-up {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
}
@keyframes grow {
  from {
    transform: scaleX(0);
  }
}
@keyframes drain {
  to {
    transform: scaleX(0);
  }
}
@keyframes rise {
  15% {
    opacity: 0.6;
  }
  100% {
    transform: translateY(-260px) rotate(30deg);
    opacity: 0;
  }
}
@keyframes bump {
  50% {
    transform: scale(1.6);
  }
}
@keyframes beat {
  15%,
  45% {
    transform: scale(1.18);
  }
  30% {
    transform: scale(1);
  }
}
@keyframes burst {
  from {
    transform: translate(-50%, -50%) scale(1);
    opacity: 1;
  }
  to {
    transform: translate(-50%, -50%) rotate(calc(var(--n) * 45deg))
      translateY(-48px) scale(0.4);
    opacity: 0;
  }
}
@keyframes sweep {
  from {
    transform: translateX(-100%);
  }
  to {
    transform: translateX(100%);
  }
}
@keyframes sweep-slow {
  55%,
  100% {
    transform: translateX(100%);
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
  .tilt {
    transform: none;
  }
  .spark {
    display: none;
  }
}
</style>
