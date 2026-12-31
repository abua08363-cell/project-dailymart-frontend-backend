<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "../../store/auth";
import { adminDark, toggleAdminTheme } from "../../composables/useDailyMartTheme";
import { useAdminNotifications } from "../../composables/useAdminNotifications";

defineEmits(["toggle-menu"]);

const auth = useAuth();
const route = useRoute();
const router = useRouter();
const notificationOpen = ref(false);

const {
  unreadCount,
  lowStockCount,
  lowStockProducts,
  notifications,
  markAsRead,
  markAllAsRead,
} = useAdminNotifications();

async function openNotification(notification) {
  notificationOpen.value = false;

  if (!notification.read_at) {
    await markAsRead(notification.id);
  }

  if (notification.data?.type === "review_received") {
    router.push("/admin/reviews");
    return;
  }

  if (notification.data?.type === "newsletter_subscribed") {
    router.push("/admin/newsletter");
    return;
  }

  const orderId = notification.data?.order_id;

  if (orderId) {
    router.push(`/admin/orders/${orderId}`);
  }
}

function notificationDate(value) {
  if (!value) return "";

  return new Date(value).toLocaleString("id-ID", {
    day: "numeric",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
  });
}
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
  ["/admin/newsletter", "Manajemen Newsletter"],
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
  <header class="admin-navbar sticky top-0 z-30 flex h-[66px] min-h-[66px] shrink-0 items-center justify-between gap-3 border-b border-gray-200 bg-white/95 px-3 backdrop-blur-xl transition-colors duration-200 dark:border-[#244632] dark:bg-[#091A10]/95 sm:h-[72px] sm:min-h-[72px] sm:px-5 lg:px-8">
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

      <div class="block h-8 w-px shrink-0 bg-gray-300 dark:bg-[#6B8A76]"></div>

      <!-- NOTIFICATIONS -->
      <div class="relative">
        <button
          type="button"
          aria-label="Buka notifikasi"
          :aria-expanded="notificationOpen"
          class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-600 shadow-sm transition-all hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-800 dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#C6DCCB] dark:hover:border-emerald-500 dark:hover:bg-emerald-400/15 dark:hover:text-[#8CE6AF]"
          @click="notificationOpen = !notificationOpen"
        >
          <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
          </svg>

          <span
            v-if="unreadCount + lowStockCount > 0"
            class="absolute -right-1 -top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full border-2 border-white bg-red-600 px-1 text-[9px] font-bold text-white dark:border-[#091A10]"
          >
            {{ unreadCount + lowStockCount > 99 ? "99+" : unreadCount + lowStockCount }}
          </span>
        </button>

        <div
          v-if="notificationOpen"
          class="absolute right-0 top-[calc(100%+12px)] z-50 w-[min(360px,calc(100vw-24px))] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-[#315840] dark:bg-[#10251A]"
        >
          <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-[#244632]">
            <div>
              <p class="text-sm font-bold text-gray-900 dark:text-[#F0F8F2]">Notifikasi</p>
              <p class="mt-0.5 text-[11px] text-gray-500 dark:text-[#86A391]">{{ unreadCount }} belum dibaca</p>
            </div>

            <button
              v-if="unreadCount > 0"
              type="button"
              class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-900 dark:text-[#8CE6AF]"
              @click="markAllAsRead"
            >
              Baca semua
            </button>
          </div>

          <div class="max-h-[420px] overflow-y-auto">
            <div
              v-if="lowStockCount > 0"
              class="border-b border-amber-200 bg-amber-50/80 px-4 py-3 dark:border-amber-800/40 dark:bg-amber-400/[0.07]"
            >
              <div class="mb-2 flex items-center justify-between gap-2">
                <p class="text-xs font-bold text-amber-800 dark:text-amber-300">
                  Peringatan stok menipis
                </p>
                <span class="rounded-full bg-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-900 dark:bg-amber-400/20 dark:text-amber-200">
                  {{ lowStockCount }} produk
                </span>
              </div>

              <RouterLink
                to="/admin/products"
                @click="notificationOpen = false"
                v-for="product in lowStockProducts"
                :key="product.id"
                class="flex items-center justify-between gap-3 border-t border-amber-200/70 py-2 first:border-0 dark:border-amber-800/30"
              >
                <span class="min-w-0 truncate text-xs font-medium text-gray-800 dark:text-[#EAF5ED]">
                  {{ product.name }}
                </span>
                <span class="shrink-0 text-[10px] font-bold text-amber-800 dark:text-amber-300">
                  Stok {{ product.stock }} / Min. {{ product.minimum_stock }}
                </span>
              </RouterLink>

              <p
                v-if="lowStockCount > lowStockProducts.length"
                class="mt-1 text-[10px] text-amber-700 dark:text-amber-300"
              >
                Dan {{ lowStockCount - lowStockProducts.length }} produk lainnya.
              </p>
            </div>

            <button
              v-for="notification in notifications"
              :key="notification.id"
              type="button"
              class="flex w-full items-start gap-3 border-b border-gray-100 px-4 py-3 text-left transition dark:border-[#244632]"
              :class="notification.data?.type === 'review_received'
                ? 'bg-violet-50/80 hover:bg-violet-100 dark:bg-violet-400/10 dark:hover:bg-violet-400/20'
                : notification.data?.type === 'newsletter_subscribed'
                  ? 'bg-blue-50/80 hover:bg-blue-100 dark:bg-blue-400/10 dark:hover:bg-blue-400/20'
                  : 'hover:bg-emerald-50/70 dark:hover:bg-emerald-400/10'"
              @click="openNotification(notification)"
            >
              <span
                class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                :class="notification.data?.type === 'review_received'
                  ? 'bg-violet-200 text-violet-800 dark:bg-violet-400/20 dark:text-violet-300'
                  : notification.data?.type === 'newsletter_subscribed'
                    ? 'bg-blue-200 text-blue-800 dark:bg-blue-400/20 dark:text-blue-300'
                    : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-[#8CE6AF]'"
              >
                <svg
                  v-if="notification.data?.type === 'review_received'"
                  viewBox="0 0 24 24"
                  class="h-4 w-4"
                  fill="currentColor"
                >
                  <path d="m12 2 2.9 6.1 6.7 1-4.8 4.7 1.1 6.7-5.9-3.2-5.9 3.2 1.1-6.7-4.8-4.7 6.7-1L12 2Z" />
                </svg>
                <svg
                  v-else-if="notification.data?.type === 'newsletter_subscribed'"
                  viewBox="0 0 24 24"
                  class="h-4 w-4"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <rect x="3" y="5" width="18" height="14" rx="2" />
                  <path d="m3 7 9 6 9-6" />
                </svg>
                <svg
                  v-else
                  viewBox="0 0 24 24"
                  class="h-4 w-4"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.8"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <path d="M3 7h18l-2 11H5L3 7Z" />
                  <path d="M8 7a4 4 0 0 1 8 0" />
                </svg>
              </span>

              <span class="min-w-0 flex-1">
                <span class="flex items-start justify-between gap-2">
                  <span class="text-xs font-semibold text-gray-800 dark:text-[#EAF5ED]">
                    {{ notification.data?.message || "Aktivitas pesanan" }}
                  </span>
                  <span
                    v-if="!notification.read_at"
                    class="mt-1 h-2 w-2 shrink-0 rounded-full bg-red-500"
                  ></span>
                </span>

                <span class="mt-1 block text-[10px] text-gray-500 dark:text-[#86A391]">
                  {{ notification.data?.email || notification.data?.product_name || notification.data?.order_number || "" }} · {{ notificationDate(notification.created_at) }}
                </span>
              </span>
            </button>

            <div v-if="notifications.length === 0" class="px-4 py-10 text-center">
              <p class="text-sm font-semibold text-gray-600 dark:text-[#C6DCCB]">Belum ada notifikasi</p>
              <p class="mt-1 text-xs text-gray-400 dark:text-[#86A391]">Aktivitas pesanan, ulasan, dan newsletter akan muncul di sini.</p>
            </div>
          </div>
        </div>
      </div>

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
.admin-navbar {
  animation: navbar-enter 0.55s cubic-bezier(0.2, 0.7, 0.2, 1) both;
}

.admin-navbar > div:first-child {
  animation: navbar-content-enter 0.5s 0.08s both;
}

.admin-navbar > div:last-child {
  animation: navbar-content-enter 0.5s 0.16s both;
}

.admin-navbar button {
  transition:
    transform 0.25s ease,
    box-shadow 0.25s ease,
    background-color 0.25s ease,
    border-color 0.25s ease;
}

.admin-navbar button:hover {
  box-shadow: 0 5px 15px rgb(16 185 129 / 10%);
}

.admin-navbar button:active {
  transform: scale(0.94);
}

.admin-navbar > div:last-child > div.relative > div.absolute {
  animation: notification-enter 0.22s ease both;
  transform-origin: top right;
}

@keyframes navbar-enter {
  from {
    opacity: 0;
    transform: translateY(-12px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes navbar-content-enter {
  from {
    opacity: 0;
    transform: translateY(-7px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes notification-enter {
  from {
    opacity: 0;
    transform: translateY(-7px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    transition-duration: 0.01ms !important;
    animation-duration: 0.01ms !important;
  }
}
</style>
