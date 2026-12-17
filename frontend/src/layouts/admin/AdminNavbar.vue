<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useRoute } from "vue-router";
import { useAuth } from "../../store/auth";
import { adminDark, toggleAdminTheme } from "../../composables/useDailyMartTheme";

defineEmits(["toggle-menu"]);

const auth = useAuth();
const route = useRoute();
const now = ref(new Date());
let timer;

onMounted(() => {
  timer = setInterval(() => {
    now.value = new Date();
  }, 1000);
});

onUnmounted(() => clearInterval(timer));

const pages = [
  ["/admin/dashboard", "Admin Dashboard"],
  ["/admin/products", "Manajemen Produk"],
  ["/admin/categories", "Manajemen Kategori"],
  ["/admin/orders", "Manajemen Pesanan"],
  ["/admin/employees", "Data Karyawan"],
  ["/admin/customers", "Data Pelanggan"],
  ["/admin/reports/sales", "Laporan Penjualan"],
  ["/admin/settings/payment", "Pengaturan Pembayaran"],
  ["/admin/profile", "Profil Admin"],
];

const pageTitle = computed(() => {
  const page = pages.find(
    ([path]) => route.path === path || route.path.startsWith(path + "/"),
  );

  return page?.[1] || "Admin Panel";
});

const dateText = computed(() =>
  now.value.toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }),
);

const timeParts = computed(() => ({
  hours: String(now.value.getHours()).padStart(2, "0"),
  minutes: String(now.value.getMinutes()).padStart(2, "0"),
}));

const greeting = computed(() => {
  const hour = now.value.getHours();
  if (hour < 11) return "Selamat pagi";
  if (hour < 15) return "Selamat siang";
  if (hour < 18) return "Selamat sore";
  return "Selamat malam";
});

const firstName = computed(() => auth.user?.name?.split(" ")[0] || "");
</script>

<template>
  <header class="sticky top-0 z-30 flex h-[66px] min-h-[66px] shrink-0 items-center justify-between gap-3 border-b border-gray-200 bg-white/95 px-3 backdrop-blur-xl transition-colors duration-200 dark:border-[#244632] dark:bg-[#091A10]/95 sm:h-[72px] sm:min-h-[72px] sm:px-5 lg:px-8">
    <!-- LEFT -->
    <div class="flex min-w-0 items-center gap-3">
      <button
        type="button"
        aria-label="Buka menu navigasi"
        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-700 transition-all duration-200 hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800 active:scale-95 dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#C6DCCB] dark:hover:border-emerald-500 dark:hover:bg-emerald-400/15 dark:hover:text-[#8CE6AF] md:hidden"
        @click="$emit('toggle-menu')"
      >
        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <path d="M4 6h16M4 12h10M4 18h16" />
        </svg>
      </button>

      <div class="min-w-0">
        <p v-if="firstName" class="hidden truncate text-xs text-gray-500 dark:text-[#86A391] lg:block">
          {{ greeting }},
          <span class="font-semibold text-gray-800 dark:text-[#D1E3D5]">{{ firstName }}</span>
        </p>

        <h1 class="truncate text-base font-bold tracking-tight text-gray-900 dark:text-[#F0F8F2] sm:text-xl lg:text-[22px]">
          {{ pageTitle }}
        </h1>

        <p class="truncate text-[11px] capitalize text-gray-500 dark:text-[#86A391] lg:hidden">
          {{ dateText }}
        </p>
      </div>
    </div>

    <!-- RIGHT -->
    <div class="flex shrink-0 items-center gap-2 sm:gap-3 lg:gap-4">
      <!-- DATE -->
      <div class="hidden items-center gap-2.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-600 transition-all duration-200 hover:border-emerald-300 hover:bg-emerald-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#B5CCBA] dark:hover:border-[#39734D] dark:hover:bg-[#173322] xl:flex">
        <svg viewBox="0 0 24 24" class="h-4 w-4 text-emerald-700 dark:text-[#65D99A]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="17" rx="2" />
          <path d="M3 9h18M8 2v4M16 2v4" />
        </svg>
        <span class="capitalize">{{ dateText }}</span>
      </div>

      <!-- CLOCK -->
      <div class="hidden items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 transition-all duration-200 hover:border-emerald-400 hover:bg-emerald-100 dark:border-emerald-800/60 dark:bg-emerald-400/10 dark:hover:border-emerald-600 dark:hover:bg-emerald-400/15 lg:flex" role="timer" :aria-label="`Pukul ${timeParts.hours}.${timeParts.minutes} WIB`">
        <svg viewBox="0 0 24 24" class="h-4 w-4 text-emerald-700 dark:text-[#65D99A]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <circle cx="12" cy="12" r="9" />
          <path d="M12 7v5l3 2" />
        </svg>
        <span class="text-xs font-bold tabular-nums text-emerald-900 dark:text-[#8CE6AF]">
          {{ timeParts.hours }}:{{ timeParts.minutes }}
          <span class="ml-0.5 text-[10px] font-semibold text-emerald-700 dark:text-[#65D99A]">WIB</span>
        </span>
      </div>

      <div class="hidden h-8 w-px bg-gray-200 dark:bg-[#244632] lg:block"></div>

      <!-- THEME -->
      <button
        type="button"
        class="group flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800 hover:shadow-md dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#C6DCCB] dark:hover:border-emerald-500 dark:hover:bg-emerald-400/15 dark:hover:text-[#8CE6AF]"
        :aria-label="adminDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
        :title="adminDark ? 'Light Mode' : 'Dark Mode'"
        @click="toggleAdminTheme"
      >
        <svg v-if="adminDark" viewBox="0 0 24 24" class="h-5 w-5 transition-transform duration-300 group-hover:rotate-45" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <circle cx="12" cy="12" r="4" />
          <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
        </svg>
        <svg v-else viewBox="0 0 24 24" class="h-5 w-5 transition-transform duration-300 group-hover:-rotate-12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
          <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z" />
        </svg>
      </button>

      <!-- PROFILE -->
      <RouterLink
        to="/admin/profile"
        class="group flex items-center gap-3 rounded-xl border border-transparent p-1.5 transition-all duration-200 hover:border-emerald-200 hover:bg-emerald-50/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 sm:py-1.5 sm:pl-3 sm:pr-2 dark:hover:border-[#315840] dark:hover:bg-[#173322]"
        aria-label="Buka profil admin"
      >
        <div class="hidden text-right sm:block">
          <p class="max-w-36 truncate text-[13px] font-bold leading-4 text-gray-900 transition-colors group-hover:text-emerald-800 dark:text-[#EAF5ED] dark:group-hover:text-[#8CE6AF]">
            {{ auth.user?.name || "Administrator" }}
          </p>
          <span
            class="mt-1 inline-block rounded-md px-2 py-0.5 text-[10px] font-bold capitalize ring-1 ring-inset"
            :class="auth.user?.role === 'owner'
              ? 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-400/10 dark:text-amber-300 dark:ring-amber-700/50'
              : 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-400/10 dark:text-[#8CE6AF] dark:ring-emerald-700/50'"
          >
            {{ auth.user?.role || "Admin" }}
          </span>
        </div>

        <div class="relative shrink-0">
          <img
            v-if="auth.user?.photo_url"
            :src="auth.user.photo_url"
            :alt="auth.user.name"
            class="h-9 w-9 rounded-xl object-cover ring-2 ring-white outline outline-2 outline-emerald-600 transition-all duration-200 group-hover:scale-105 group-hover:outline-emerald-400 dark:ring-[#10251A] dark:outline-[#39875A] dark:group-hover:outline-[#65D99A] sm:h-10 sm:w-10"
          />
          <div
            v-else
            class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-sm font-bold text-emerald-900 ring-2 ring-white outline outline-2 outline-emerald-600 transition-all duration-200 group-hover:scale-105 group-hover:bg-emerald-200 dark:bg-emerald-400/15 dark:text-[#8CE6AF] dark:ring-[#10251A] dark:outline-[#39875A] dark:group-hover:bg-emerald-400/25 dark:group-hover:outline-[#65D99A] sm:h-10 sm:w-10"
          >
            {{ auth.user?.name?.charAt(0)?.toUpperCase() || "A" }}
          </div>

          <span class="absolute -bottom-1 -right-1 h-3 w-3 rounded-full border-2 border-white bg-emerald-500 dark:border-[#10251A]" title="Online"></span>
        </div>
      </RouterLink>
    </div>
  </header>
</template>

<style scoped>
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
  }
}
</style>
