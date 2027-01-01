<template>
  <!-- TOP BAR (ticker) -->
  <div class="relative overflow-hidden bg-[#0e3022] text-[#f1e7c6]">
    <div class="marquee py-2 text-[11px] sm:text-xs">
      <div class="marquee-track">
        <div
          v-for="copy in 2"
          :key="copy"
          class="flex shrink-0 items-center gap-8 pr-8 sm:gap-10 sm:pr-10"
          :aria-hidden="copy === 2 ? 'true' : undefined"
        >
          <span
            v-for="item in tickerItems"
            :key="item"
            class="whitespace-nowrap"
          >
            <span class="mr-2 text-[#e3bf63]">✦</span>{{ item }}
          </span>
        </div>
      </div>
    </div>
    <!-- fade edges -->
    <div
      class="pointer-events-none absolute inset-y-0 left-0 w-10 bg-gradient-to-r from-[#0e3022] to-transparent"
    ></div>
    <div
      class="pointer-events-none absolute inset-y-0 right-0 w-10 bg-gradient-to-l from-[#0e3022] to-transparent"
    ></div>
  </div>

  <!-- HEADER -->
  <header
    :class="[
      'customer-navbar sticky top-0 z-40 transition-all duration-500 ease-out',
      scrolled
        ? 'bg-[#fffdf7]/90 dark:bg-[#09180F]/95 shadow-[0_8px_28px_rgba(14,48,34,.10)] dark:shadow-black/30 backdrop-blur-xl'
        : 'bg-[#fffdf7] dark:bg-[#09180F] shadow-[0_1px_0_#efe8d0] dark:shadow-[0_1px_0_#244632]',
    ]"
  >
    <!-- MAIN ROW -->
    <div
      :class="[
        'mx-auto flex max-w-[1400px] items-center gap-2 px-3 transition-all duration-500 ease-out sm:gap-4 sm:px-4 lg:gap-8 lg:px-8',
        scrolled ? 'py-2' : 'py-3 lg:py-4',
      ]"
    >
      <!-- Logo -->
      <RouterLink
        to="/"
        class="flex min-w-fit items-center gap-2"
        aria-label="Daily Mart - Beranda"
      >
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          :class="[
            'w-auto rounded-full object-cover transition-all duration-500 ease-out group-hover:scale-105',
            scrolled ? 'h-9 sm:h-10' : 'h-10 sm:h-12',
          ]"
        />
        <span class="hidden min-[360px]:flex flex-col leading-none">
          <span
            class="text-[21px] font-black tracking-[-0.8px] text-[#123d28] dark:text-white sm:text-[25px]"
          >
            Daily<span class="text-[#c49a45]">Mart</span>
          </span>
          <span
            class="mt-1 text-[8px] font-bold uppercase tracking-[2px] text-[#789080] dark:text-emerald-300 sm:mt-1.5 sm:text-[9px] sm:tracking-[3px]"
          >
            Fresh Everyday
          </span>
        </span>
      </RouterLink>

      <!-- SEARCH (desktop / tablet) -->
      <div class="mx-auto hidden w-full max-w-[620px] md:flex">
        <div
          class="flex w-full items-center overflow-hidden rounded-full border border-[#e4dcc3] dark:border-[#315840] bg-white dark:bg-[#10251A] pl-5 shadow-sm transition focus-within:border-[#1f6b44] focus-within:shadow-md focus-within:ring-4 focus-within:ring-[#1f6b44]/10"
        >
          <svg
            class="mr-2 h-4 w-4 shrink-0 text-[#a5a893] dark:text-[#91AA98]"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            aria-hidden="true"
          >
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
          </svg>
          <input
            :value="search"
            type="search"
            placeholder="Cari produk, kategori..."
            aria-label="Cari produk"
            class="min-w-0 flex-1 bg-transparent py-3 text-sm outline-none placeholder:text-[#a5a893] dark:placeholder:text-[#789482]"
            @input="$emit('update:search', $event.target.value)"
          />
          <select
            :value="selectedCategory"
            aria-label="Pilih kategori"
            class="max-w-[170px] cursor-pointer border-l border-[#eee7d1] dark:border-[#315840] bg-transparent px-3 py-3 text-sm text-[#4a5a4d] dark:text-[#D5E5D9] outline-none"
            @change="$emit('update:selectedCategory', $event.target.value)"
          >
            <option value="">Semua Kategori</option>
            <option
              v-for="category in categories"
              :key="category.name"
              :value="category.name"
            >
              {{ category.name }}
            </option>
          </select>
          <button
            type="button"
            aria-label="Cari"
            class="m-1 rounded-full bg-[#123d28] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[#1f6b44] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#e3bf63]"
            @click="$emit('scroll-products')"
          >
            Cari
          </button>
        </div>
      </div>

      <!-- ACCOUNT / CART -->
      <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-3 lg:gap-4">
        <button
          type="button"
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#e4dcc3] dark:border-[#315840] bg-white dark:bg-[#10251A] text-[#123d28] dark:text-[#F0F7F1] transition hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] sm:h-10 sm:w-10"
          :aria-label="
            customerDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'
          "
          :title="customerDark ? 'Light Mode' : 'Dark Mode'"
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

        <RouterLink
          to="/favorit"
          aria-label="Favorit saya"
          title="Favorit Saya"
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#e4dcc3] bg-white text-[#b94b55] transition hover:bg-[#fde8e8] dark:border-[#315840] dark:bg-[#10251A] dark:text-[#ff9da5] dark:hover:bg-[#193D2A] sm:h-10 sm:w-10"
        >
          <svg
            viewBox="0 0 24 24"
            class="h-5 w-5"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path
              d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"
            />
          </svg>
        </RouterLink>

        <RouterLink
          :to="customerAuth.isLoggedIn ? '/akun' : '/akun/login'"
          aria-label="Akun saya"
          class="flex items-center gap-2.5 rounded-full p-1 text-xs transition hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] md:pr-3"
        >
          <span
            class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#f1ecd9] text-[#123d28] dark:bg-[#193D2A] dark:text-[#F0F7F1] sm:h-10 sm:w-10"
          >
            <img
              v-if="customerAuth.isLoggedIn && customerAuth.user?.photo_url"
              :src="customerAuth.user.photo_url"
              :alt="`Foto profil ${customerAuth.user?.name || 'customer'}`"
              class="h-full w-full object-cover"
              @error="customerAuth.user.photo_url = null"
            />
            <svg
              v-else
              viewBox="0 0 24 24"
              class="h-5 w-5"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              aria-hidden="true"
            >
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" />
            </svg>
          </span>
          <span
            class="hidden leading-4 text-[#5b6a5e] dark:text-[#A9C0AE] md:block"
          >
            {{ customerAuth.isLoggedIn ? "Halo," : "Masuk / Daftar" }}<br />
            <b class="text-[13px] text-[#123d28] dark:text-[#F0F7F1]">
              {{ customerAuth.user?.name || "Akun Saya" }}
            </b>
          </span>
        </RouterLink>

        <button
          type="button"
          class="flex items-center gap-2.5 rounded-full p-1 text-left text-xs transition hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] sm:pr-3"
          aria-label="Buka keranjang"
          data-cart-target="navbar"
          @click="$emit('open-cart')"
        >
          <span
            class="relative flex h-9 w-9 items-center justify-center rounded-full bg-[#123d28] text-white shadow-md sm:h-10 sm:w-10"
          >
            <svg
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path
                d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20 8H6"
              />
              <circle cx="9.5" cy="20" r="1.2" />
              <circle cx="17" cy="20" r="1.2" />
            </svg>
            <span
              :key="cartCount"
              class="badge-pop absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#e3bf63] px-1 text-[10px] font-extrabold text-[#2a1f00] ring-2 ring-white dark:ring-[#10251A]"
            >
              {{ cartCount }}
            </span>
          </span>
          <span
            class="hidden leading-4 text-[#5b6a5e] dark:text-[#A9C0AE] sm:block"
          >
            Keranjang<br /><b
              class="text-[13px] text-[#123d28] dark:text-[#F0F7F1]"
              >{{ formatPrice(cartTotal) }}</b
            >
          </span>
        </button>
      </div>
    </div>

    <!-- SEARCH (mobile) -->
    <div v-show="!scrolled" class="px-4 pb-3 md:hidden">
      <div
        class="flex items-center overflow-hidden rounded-full border border-[#e4dcc3] dark:border-[#315840] bg-white dark:bg-[#10251A] pl-4 shadow-sm transition focus-within:border-[#1f6b44] focus-within:ring-4 focus-within:ring-[#1f6b44]/10"
      >
        <svg
          class="mr-2 h-4 w-4 shrink-0 text-[#a5a893] dark:text-[#91AA98]"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          aria-hidden="true"
        >
          <circle cx="11" cy="11" r="7" />
          <path d="m20 20-3.5-3.5" />
        </svg>
        <input
          :value="search"
          type="search"
          placeholder="Cari produk..."
          aria-label="Cari produk"
          class="min-w-0 flex-1 bg-transparent py-3 text-base outline-none placeholder:text-[#a5a893] dark:placeholder:text-[#789482] sm:text-sm"
          @input="$emit('update:search', $event.target.value)"
        />
        <button
          type="button"
          aria-label="Cari"
          class="m-1 rounded-full bg-[#123d28] px-4 py-2 text-sm font-semibold text-white"
          @click="$emit('scroll-products')"
        >
          Cari
        </button>
      </div>
    </div>

    <!-- NAVIGATION -->
    <nav
      class="relative hidden border-t border-[#f0ead6] dark:border-[#244632] md:block"
      aria-label="Navigasi utama"
    >
      <div
        ref="navEl"
        class="no-scrollbar relative mx-auto flex w-full max-w-[1400px] flex-nowrap items-center gap-1 overflow-x-auto px-4 py-2 text-[13px] font-semibold lg:gap-2 lg:px-8"
      >
        <a
          v-for="link in navLinks"
          :key="link.label"
          :href="link.href"
          @click.prevent="scrollToSection(link.href)"
          :data-active="activeHref === link.href"
          :aria-current="activeHref === link.href ? 'true' : undefined"
          :class="[
            'shrink-0 whitespace-nowrap rounded-full px-4 py-2 text-center transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#e3bf63]',
            activeHref === link.href
              ? 'text-[#123d28] dark:text-[#f3d98a] bg-transparent'
              : 'text-[#5b6a5e] dark:text-[#A9C0AE] hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] hover:text-[#123d28] dark:hover:text-[#F0F7F1]',
          ]"
        >
          {{ link.label }}
        </a>
      </div>
    </nav>
  </header>

  <!-- MOBILE BOTTOM NAVIGATION -->
  <nav
    :class="[
      'fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+0.55rem)] z-50 overflow-visible rounded-[22px] border backdrop-blur-xl md:hidden',
      customerDark
        ? 'border-white/10 bg-[#0d2118]/95 shadow-[0_14px_36px_rgba(3,17,12,0.42)]'
        : 'border-[#dce7dd] bg-[#fffdf8]/95 shadow-[0_10px_28px_rgba(18,61,40,0.18)]',
    ]"
    aria-label="Navigasi utama"
  >
    <div
      class="mx-auto grid h-[60px] max-w-md grid-cols-5 items-center gap-0 px-1.5"
    >
      <a
        v-for="link in navLinks.slice(1, 3)"
        :key="link.href"
        :href="link.href"
        :aria-current="activeHref === link.href ? 'page' : undefined"
        :class="[
          'mobile-nav-item flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-[8px] font-semibold leading-none transition-colors',
          activeHref === link.href
            ? customerDark
              ? 'text-[#f3d98a]'
              : 'text-[#123d28]'
            : customerDark
              ? 'text-[#a8bbb1]'
              : 'text-[#6b7a6e]',
        ]"
        @click.prevent="scrollToSection(link.href)"
      >
        <svg
          v-if="link.href === '#kategori'"
          viewBox="0 0 24 24"
          class="h-5 w-5"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <rect x="4" y="4" width="6" height="6" rx="1" />
          <rect x="14" y="4" width="6" height="6" rx="1" />
          <rect x="4" y="14" width="6" height="6" rx="1" />
          <rect x="14" y="14" width="6" height="6" rx="1" />
        </svg>
        <svg
          v-else
          viewBox="0 0 24 24"
          class="h-5 w-5"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="m20 12-8 8-9-9V4h7l10 8Z" />
          <circle cx="7.5" cy="7.5" r="1" />
        </svg>
        <span class="truncate">{{ link.label }}</span>
      </a>

      <a
        href="#top"
        aria-label="DailyMart - Beranda"
        title="Beranda"
        :class="[
          'relative z-10 -mt-5 mx-auto flex h-[58px] w-[58px] items-center justify-center rounded-full border-[4px]',
          customerDark
            ? 'border-[#0d2118] bg-[#f7f8f5] shadow-[0_8px_20px_rgba(227,191,99,0.28)] ring-1 ring-[#e3bf63]/80'
            : 'border-white bg-white shadow-[0_8px_20px_rgba(18,61,40,0.2)] ring-1 ring-[#c7d9ca]',
        ]"
        @click.prevent="scrollToSection('#top')"
      >
        <img
          src="/images/logoDailyMart.jpeg"
          alt="Daily Mart"
          class="h-full w-full rounded-full object-cover p-0.5"
        />
      </a>

      <a
        v-for="link in navLinks.slice(3)"
        :key="link.href"
        :href="link.href"
        :aria-current="activeHref === link.href ? 'page' : undefined"
        :class="[
          'mobile-nav-item flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-[8px] font-semibold leading-none transition-colors',
          activeHref === link.href
            ? customerDark
              ? 'text-[#f3d98a]'
              : 'text-[#123d28]'
            : customerDark
              ? 'text-[#a8bbb1]'
              : 'text-[#6b7a6e]',
        ]"
        @click.prevent="scrollToSection(link.href)"
      >
        <svg
          v-if="link.href === '#produk'"
          viewBox="0 0 24 24"
          class="h-5 w-5"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="M4 8h16l-1 12H5L4 8Z" />
          <path d="M9 8V6a3 3 0 0 1 6 0v2" />
        </svg>
        <svg
          v-else
          viewBox="0 0 24 24"
          class="h-5 w-5"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <circle cx="12" cy="12" r="9" />
          <path d="M12 11v5m0-8h.01" />
        </svg>
        <span class="truncate">{{ link.label }}</span>
      </a>
    </div>
  </nav>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import {
  customerDark,
  toggleCustomerTheme,
} from "../../composables/useDailyMartTheme";
import { useCustomerAuth } from "../../store/customerAuth";
import customerClient from "../../api/customerClient";

const customerAuth = useCustomerAuth();

const props = defineProps({
  search: { type: String, default: "" },
  selectedCategory: { type: String, default: "" },
  categories: { type: Array, default: () => [] },
  navLinks: { type: Array, default: () => [] },
  cartCount: { type: Number, default: 0 },
  cartTotal: { type: Number, default: 0 },
  formatPrice: { type: Function, required: true },
});

defineEmits([
  "update:search",
  "update:selectedCategory",
  "open-cart",
  "scroll-products",
]);

const websiteSettings = ref(null);

const tickerItems = computed(() => {
  const settings = websiteSettings.value;

  const days = settings?.opening_days || "Senin - Minggu";
  const opening = String(settings?.opening_time || "08:00").slice(0, 5);
  const closing = String(settings?.closing_time || "22:00").slice(0, 5);
  const hours = settings?.is_open === false
    ? "Tutup sementara"
    : `${days}: ${opening} - ${closing}`;

  return [
    "Daily Mart Indonesia",
    "Gratis ongkir untuk pembelian tertentu",
    "Produk segar pilihan setiap hari",
    hours,
    "Hubungi layanan pelanggan kami",
  ];
});

async function loadWebsiteSettings() {
  try {
    const response = await customerClient.get("/website-settings");
    websiteSettings.value = response.data?.data ?? response.data;
  } catch (error) {
    console.error("Gagal mengambil pengaturan website:", error);
  }
}

const scrolled = ref(false);
const progress = ref(0);
const activeHref = ref("#top");
const navEl = ref(null);
let ticking = false;

function scrollToSection(href) {
  const target = document.querySelector(href);
  if (!target) return;

  const header = document.querySelector("header");
  const headerHeight = header?.offsetHeight || 0;
  const targetTop = target.getBoundingClientRect().top + window.scrollY;

  window.scrollTo({
    top: Math.max(0, targetTop - headerHeight - 12),
    behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches
      ? "auto"
      : "smooth",
  });
}

function update() {
  ticking = false;
  const y = window.scrollY || 0;
  scrolled.value = y > 24;

  const max = document.documentElement.scrollHeight - window.innerHeight;
  progress.value = max > 0 ? Math.min(100, (y / max) * 100) : 0;

  let current = props.navLinks[0]?.href ?? "#top";
  for (const link of props.navLinks) {
    const id = String(link.href || "").replace("#", "");
    const el = id ? document.getElementById(id) : null;
    if (el && el.getBoundingClientRect().top <= 170) current = link.href;
  }
  activeHref.value = current;
}

function onScroll() {
  if (ticking) return;
  ticking = true;
  window.requestAnimationFrame(update);
}

// Keep the active link visible in the desktop navigation.
watch(activeHref, async () => {
  await nextTick();
  const box = navEl.value;
  const el = box?.querySelector('[data-active="true"]');
  if (!box || !el || box.clientWidth === 0) return;
  box.scrollTo({
    left: el.offsetLeft - box.clientWidth / 2 + el.clientWidth / 2,
    behavior: "smooth",
  });
});

onMounted(() => {
  update();
  loadWebsiteSettings();
  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", onScroll);
});

onBeforeUnmount(() => {
  window.removeEventListener("scroll", onScroll);
  window.removeEventListener("resize", onScroll);
});
</script>

<style scoped>
/* ===== Ticker: kilau emas melintas + bintang berkelip ===== */
.marquee {
  position: relative;
  overflow: hidden;
}
.marquee::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    100deg,
    transparent 40%,
    rgba(227, 191, 99, 0.2) 50%,
    transparent 60%
  );
  transform: translateX(-100%);
  animation: dm-sweep 7s ease-in-out infinite;
  pointer-events: none;
}
.marquee-track {
  display: flex;
  width: max-content;
  animation: dm-marquee 42s linear infinite;
}
.marquee:hover .marquee-track {
  animation-play-state: paused;
}
.marquee-track span > span {
  display: inline-block;
  animation: dm-twinkle 3s ease-in-out infinite;
}

/* ===== Header: garis emas + progres scroll ===== */
.customer-navbar::before,
.customer-navbar::after {
  content: "";
  position: absolute;
  left: 0;
  right: 0;
  bottom: -1px;
  pointer-events: none;
  z-index: 1;
}
.customer-navbar::before {
  height: 1px;
  background: linear-gradient(
    90deg,
    transparent,
    rgba(227, 191, 99, 0.75),
    transparent
  );
  animation: dm-draw 1.4s 0.3s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.customer-navbar::after {
  height: 2px;
  background: linear-gradient(90deg, #1f6b44, #e3bf63);
  transform-origin: left;
  transform: scaleX(v-bind("progress / 100"));
}

/* ===== Masuk berurutan ===== */
.customer-navbar > div:first-child > * {
  animation: dm-enter 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.customer-navbar > div:first-child > :nth-child(2) {
  animation-delay: 0.1s;
}
.customer-navbar > div:first-child > :nth-child(3) {
  animation-delay: 0.2s;
}
.customer-navbar nav a {
  animation: dm-enter 0.7s 0.3s cubic-bezier(0.22, 1, 0.36, 1) backwards;
}

/* ===== Logo ===== */
.customer-navbar a[aria-label$="Beranda"] img {
  box-shadow: 0 0 0 2px rgba(227, 191, 99, 0.7);
  transition: all 0.5s cubic-bezier(0.22, 1, 0.36, 1);
}
.customer-navbar a[aria-label$="Beranda"]:hover img {
  transform: scale(1.07);
  box-shadow:
    0 0 0 2px #e3bf63,
    0 0 18px rgba(227, 191, 99, 0.55);
}
.customer-navbar a[aria-label$="Beranda"] > span > span:first-child > span {
  background: linear-gradient(100deg, #b0863a 35%, #f3dc98 50%, #b0863a 65%);
  background-size: 250% 100%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  animation: dm-shine 6s ease-in-out infinite;
}

/* ===== Tombol dan ikon ===== */
.customer-navbar button,
.customer-navbar a[aria-label="Favorit saya"] {
  transition:
    transform 0.35s cubic-bezier(0.22, 1, 0.36, 1),
    background-color 0.3s,
    box-shadow 0.3s;
}
.customer-navbar button:hover,
.customer-navbar a[aria-label="Favorit saya"]:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 18px rgba(18, 61, 40, 0.14);
}
.customer-navbar button:active {
  transform: scale(0.96);
}

button[aria-label^="Aktifkan"] svg {
  animation: dm-turn 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
a[aria-label="Favorit saya"]:hover svg {
  animation: dm-beat 0.9s ease-in-out;
}
button[aria-label="Buka keranjang"]:hover svg {
  animation: dm-wiggle 0.7s ease-in-out;
}
.badge-pop {
  animation: dm-pop 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Kilau pada tombol Cari */
button[aria-label="Cari"] {
  position: relative;
  overflow: hidden;
}
button[aria-label="Cari"]::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.35) 50%,
    transparent 70%
  );
  transform: translateX(-120%);
  transition: transform 0.7s ease;
}
button[aria-label="Cari"]:hover::after {
  transform: translateX(120%);
}

/* ===== Navigasi desktop ===== */
.customer-navbar nav a {
  position: relative;
  transition:
    transform 0.3s cubic-bezier(0.22, 1, 0.36, 1),
    background-color 0.3s,
    color 0.3s,
    box-shadow 0.3s;
}
.customer-navbar nav a::after {
  content: "";
  position: absolute;
  left: 1rem;
  right: 1rem;
  bottom: 3px;
  height: 2px;
  border-radius: 2px;
  background: #e3bf63;
  transform: scaleX(0);
  transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.customer-navbar nav a:hover {
  transform: translateY(-1px);
}
.customer-navbar nav a:hover::after,
.customer-navbar nav a[data-active="true"]::after {
  transform: scaleX(1);
}
.customer-navbar nav a[data-active="true"] {
  box-shadow: 0 6px 16px rgba(18, 61, 40, 0.25);
}

.no-scrollbar {
  scrollbar-width: none;
  -ms-overflow-style: none;
}
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

/* ===== Navigasi bawah (mobile) ===== */
nav.fixed a.mobile-nav-item {
  position: relative;
  isolation: isolate;
}
nav.fixed a.mobile-nav-item::before {
  content: "";
  position: absolute;
  z-index: -1;
  inset: 4px 2px;
  border-radius: 14px;
  background:
    radial-gradient(
      ellipse at 50% 30%,
      rgba(227, 191, 99, 0.36),
      rgba(32, 163, 93, 0.16) 45%,
      transparent 75%
    );
  opacity: 0;
  transform: scale(0.82);
  transition:
    opacity 0.3s ease,
    transform 0.3s ease;
}
nav.fixed a.mobile-nav-item[aria-current="page"]::before {
  opacity: 1;
  animation: dm-neon-lens 2.4s ease-in-out infinite;
}
nav.fixed a.mobile-nav-item[aria-current="page"] svg {
  filter: drop-shadow(0 0 5px rgba(227, 191, 99, 0.72));
}
nav.fixed a.mobile-nav-item:hover::before {
  opacity: 0.8;
  transform: scale(1);
}
nav.fixed a svg {
  transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}
nav.fixed a[aria-current="page"] svg {
  transform: translateY(-3px) scale(1.12);
}
nav.fixed a[aria-current="page"] span::after {
  content: none;
}
nav.fixed a span.truncate {
  display: block;
  width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  text-align: center;
}
nav.fixed a[aria-label$="Beranda"] {
  animation:
    dm-halo 2s 1s ease-out 2,
    dm-nav-bounce 2.8s ease-in-out infinite;
}
nav.fixed a:active {
  transform: scale(0.94);
}

/* ===== Keyframes ===== */
@keyframes dm-marquee {
  to {
    transform: translateX(-50%);
  }
}
@keyframes dm-sweep {
  55%,
  100% {
    transform: translateX(100%);
  }
}
@keyframes dm-twinkle {
  50% {
    opacity: 0.45;
    transform: scale(0.8) rotate(90deg);
  }
}
@keyframes dm-draw {
  from {
    transform: scaleX(0);
  }
}
@keyframes dm-enter {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
}
@keyframes dm-shine {
  0%,
  55% {
    background-position: 100% 0;
  }
  100% {
    background-position: 0 0;
  }
}
@keyframes dm-turn {
  from {
    opacity: 0;
    transform: rotate(-120deg) scale(0.5);
  }
}
@keyframes dm-beat {
  25%,
  60% {
    transform: scale(1.22);
  }
  40% {
    transform: scale(1);
  }
}
@keyframes dm-wiggle {
  25% {
    transform: rotate(-12deg);
  }
  55% {
    transform: rotate(9deg);
  }
  80% {
    transform: rotate(-4deg);
  }
}
@keyframes dm-pop {
  0% {
    transform: scale(0.6);
  }
  70% {
    transform: scale(1.25);
  }
}
@keyframes dm-halo {
  0% {
    box-shadow: 0 0 0 0 rgba(227, 191, 99, 0.7);
  }
  100% {
    box-shadow: 0 0 0 14px rgba(227, 191, 99, 0);
  }
}
@keyframes dm-nav-bounce {
  0%,
  45%,
  100% {
    transform: translateY(0);
  }
  8% {
    transform: translateY(-7px);
  }
  16% {
    transform: translateY(0);
  }
  24% {
    transform: translateY(-3px);
  }
  32% {
    transform: translateY(0);
  }
}
@keyframes dm-neon-lens {
  0%,
  100% {
    opacity: 0.55;
    transform: scale(0.86);
    filter: blur(2px);
  }
  50% {
    opacity: 1;
    transform: scale(1);
    filter: blur(5px);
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
