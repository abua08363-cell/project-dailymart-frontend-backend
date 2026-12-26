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
      <RouterLink to="/" class="flex min-w-fit items-center gap-2" aria-label="Daily Mart - Beranda">
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          :class="[
            'w-auto rounded-full object-cover transition-all duration-500 ease-out group-hover:scale-105',
            scrolled ? 'h-9 sm:h-10' : 'h-10 sm:h-12',
          ]"
        />
        <span class="hidden min-[360px]:flex flex-col leading-none">
          <span class="text-[21px] font-black tracking-[-0.8px] text-[#123d28] dark:text-white sm:text-[25px]">
            Daily<span class="text-[#c49a45]">Mart</span>
          </span>
          <span class="mt-1 text-[8px] font-bold uppercase tracking-[2px] text-[#789080] dark:text-emerald-300 sm:mt-1.5 sm:text-[9px] sm:tracking-[3px]">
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
          :aria-label="customerDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
          :title="customerDark ? 'Light Mode' : 'Dark Mode'"
          @click="toggleCustomerTheme"
        >
          <svg v-if="customerDark" viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
          </svg>
          <svg v-else viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
          </svg>
        </button>

        <button
          type="button"
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#e4dcc3] bg-white text-xs font-bold text-[#123d28] transition hover:border-[#c8b77f] hover:bg-[#f1ecd9] dark:border-[#315840] dark:bg-[#10251A] dark:text-white dark:hover:bg-[#193D2A] sm:h-10 sm:w-auto sm:px-3.5"
          @click="$emit('open-transactions')"
        >
          <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 7h18v13H3z" />
            <path d="M7 7V4h10v3M8 12h8M8 16h5" />
          </svg>
          <span class="hidden whitespace-nowrap sm:inline">Transaksi Saya</span>
          <span class="hidden">Transaksi</span>
        </button>

        <RouterLink
          :to="customerAuth.isLoggedIn ? '/akun' : '/akun/login'"
          aria-label="Akun saya"
          class="flex items-center gap-2.5 rounded-full p-1 text-xs transition hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] md:pr-3"
        >
          <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#f1ecd9] text-[#123d28] dark:bg-[#193D2A] dark:text-[#F0F7F1] sm:h-10 sm:w-10">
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
          <span class="hidden leading-4 text-[#5b6a5e] dark:text-[#A9C0AE] md:block">
            {{ customerAuth.isLoggedIn ? 'Halo,' : 'Masuk / Daftar' }}<br />
            <b class="text-[13px] text-[#123d28] dark:text-[#F0F7F1]">
              {{ customerAuth.user?.name || 'Akun Saya' }}
            </b>
          </span>
        </RouterLink>

        <button
          type="button"
          class="flex items-center gap-2.5 rounded-full p-1 text-left text-xs transition hover:bg-[#f1ecd9] dark:hover:bg-[#193D2A] sm:pr-3"
          aria-label="Buka keranjang"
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
          <span class="hidden leading-4 text-[#5b6a5e] dark:text-[#A9C0AE] sm:block">
            Keranjang<br /><b class="text-[13px] text-[#123d28] dark:text-[#F0F7F1]">{{
              formatPrice(cartTotal)
            }}</b>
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
              ? 'bg-[#123d28] text-[#fffdf7]'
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
    class="fixed inset-x-0 bottom-0 z-50 border-t border-[#e8e4d8] bg-[#fffdf8]/95 shadow-[0_-8px_24px_rgba(18,61,40,0.08)] backdrop-blur-xl dark:border-[#244632] dark:bg-[#09180F]/95 md:hidden"
    aria-label="Navigasi utama"
  >
    <div
      class="mx-auto grid max-w-md grid-cols-5 items-center gap-1 px-2 pt-2 pb-[calc(env(safe-area-inset-bottom)+0.5rem)]"
    >
      <a
        v-for="link in navLinks.slice(1, 3)"
        :key="link.href"
        :href="link.href"
        :aria-current="activeHref === link.href ? 'page' : undefined"
        :class="[
          'flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[9px] font-medium leading-none transition-colors',
          activeHref === link.href
            ? 'text-[#123d28] dark:text-[#80D6A0]'
            : 'text-[#7b877e] dark:text-[#91AA98]',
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
        class="-mt-5 mx-auto flex h-14 w-14 items-center justify-center rounded-full border-[3px] border-[#fffdf8] bg-white shadow-[0_4px_14px_rgba(18,61,40,0.16)] ring-1 ring-[#e8e4d8] dark:border-[#09180F] dark:bg-[#10251A] dark:ring-[#315840]"
        @click.prevent="scrollToSection('#top')"
      >
        <img
          src="/images/favicon-dailymart.png"
          alt=""
          class="h-full w-full rounded-full object-cover"
        />
      </a>

      <a
        v-for="link in navLinks.slice(3)"
        :key="link.href"
        :href="link.href"
        :aria-current="activeHref === link.href ? 'page' : undefined"
        :class="[
          'flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[9px] font-medium leading-none transition-colors',
          activeHref === link.href
            ? 'text-[#123d28] dark:text-[#80D6A0]'
            : 'text-[#7b877e] dark:text-[#91AA98]',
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
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { customerDark, toggleCustomerTheme } from "../../composables/useDailyMartTheme";
import { useCustomerAuth } from "../../store/customerAuth";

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
  "open-transactions",
  "scroll-products",
]);

const tickerItems = [
  "Daily Mart Indonesia",
  "Gratis ongkir untuk pembelian tertentu",
  "Produk segar pilihan setiap hari",
  "Senin - Minggu: 08.00 - 22.00",
  "Hubungi layanan pelanggan kami",
];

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
  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", onScroll);
});

onBeforeUnmount(() => {
  window.removeEventListener("scroll", onScroll);
  window.removeEventListener("resize", onScroll);
});
</script>

<style scoped>
.marquee {
  overflow: hidden;
}
.marquee-track {
  display: flex;
  width: max-content;
  animation: dm-marquee 42s linear infinite;
}
.marquee:hover .marquee-track {
  animation-play-state: paused;
}

.no-scrollbar {
  scrollbar-width: none;
  -ms-overflow-style: none;
}
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

.badge-pop {
  animation: pop 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

@keyframes dm-marquee {
  from {
    transform: translateX(0);
  }
  to {
    transform: translateX(-50%);
  }
}
@keyframes pop {
  0% {
    transform: scale(0.6);
  }
  70% {
    transform: scale(1.25);
  }
  100% {
    transform: scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .marquee-track,
  .badge-pop {
    animation: none;
  }
}

/* CUSTOMER NAVBAR ANIMATIONS */
.customer-navbar > div:first-child {
  animation: dm-navbar-enter 0.65s cubic-bezier(.22, 1, .36, 1) both;
}

.customer-navbar > div:nth-child(2) {
  animation: dm-navbar-search 0.75s ease both;
}

.customer-navbar nav {
  animation: dm-navbar-enter 0.8s ease both;
}

.customer-navbar nav a {
  transition:
    transform 0.3s cubic-bezier(.22, 1, .36, 1),
    background-color 0.3s ease,
    color 0.3s ease,
    box-shadow 0.3s ease;
}

.customer-navbar nav a:hover {
  transform: translateY(-2px);
}

.customer-navbar button {
  transition:
    transform 0.3s cubic-bezier(.22, 1, .36, 1),
    background-color 0.3s ease,
    box-shadow 0.3s ease;
}

.customer-navbar button:hover {
  transform: translateY(-2px);
}

.customer-navbar button:active {
  transform: scale(.96);
}

@keyframes dm-navbar-enter {
  from {
    opacity: 0;
    transform: translateY(-12px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes dm-navbar-search {
  from {
    opacity: 0;
    transform: translateY(-8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .customer-navbar > div,
  .customer-navbar nav {
    animation: none !important;
  }

  .customer-navbar nav a,
  .customer-navbar button {
    transition: none !important;
  }
}
</style>
