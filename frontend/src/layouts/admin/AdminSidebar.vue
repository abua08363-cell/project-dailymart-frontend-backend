<script setup>
import { useRoute } from "vue-router";
import { useAuth } from "../../store/auth";
import { useAdminNotifications } from "../../composables/useAdminNotifications";

defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  onClose: {
    type: Function,
    required: true,
  },
  onLogout: {
    type: Function,
    required: true,
  },
});

const route = useRoute();
const auth = useAuth();
const { unreadCount } = useAdminNotifications();

const menus = [
  { label: "Dashboard", path: "/admin/dashboard", icon: "▦" },
  {
    label: "Manajemen Admin",
    path: "/admin/users",
    icon: "♙",
    ownerOnly: true,
  },
  { label: "Produk", path: "/admin/products", icon: "▤" },
  { label: "Kategori", path: "/admin/categories", icon: "◇" },
  { label: "Pesanan", path: "/admin/orders", icon: "🛒" },
  { label: "Data Karyawan", path: "/admin/employees", icon: "♧" },
  { label: "Pelanggan", path: "/admin/customers", icon: "♙" },
  { label: "Laporan", path: "/admin/reports/sales", icon: "▥" },
  {
    label: "Pengaturan Pembayaran",
    path: "/admin/settings/payment",
    icon: "⚙",
  },
];

function isActive(path) {
  return (
    route.path === path ||
    (path !== "/admin/dashboard" && route.path.startsWith(`${path}/`))
  );
}
</script>

<template>
  <aside
    :class="[
      'fixed inset-y-0 left-0 z-50 flex h-dvh max-h-dvh w-[min(280px,85vw)] shrink-0 flex-col overflow-hidden border-r border-[#1b4935] bg-[#123D2B] text-white dark:border-[#173729] dark:bg-[#06130D] shadow-2xl transition-transform duration-300 ease-in-out md:sticky md:top-0 md:z-auto md:h-dvh md:max-h-dvh md:w-[245px] md:translate-x-0 md:shadow-none',
      open ? 'translate-x-0' : '-translate-x-full',
    ]"
  >
    <!-- BRAND -->
    <div
      class="flex h-[74px] shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5 dark:border-white/[0.07]"
    >
      <div class="flex items-center gap-3">
        <div
          class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#d6bd72] bg-gradient-to-br from-emerald-500 to-[#073b2a] text-white shadow-lg shadow-black/20"
        >
          <svg
            viewBox="0 0 24 24"
            class="h-[18px] w-[18px]"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <circle cx="9" cy="20" r="1" />
            <circle cx="18" cy="20" r="1" />
            <path
              d="M2 3h2l2.4 11.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6L22 7H5"
            />
            <path d="M8 11h11M9 8l1 6M17 8l-1 6" />
          </svg>
        </div>

        <div class="min-w-0">
          <p class="text-[18px] font-bold tracking-tight text-white">
            DailyMart
          </p>
          <p
            class="mt-1 text-[9px] font-bold uppercase tracking-[0.2em] text-emerald-300"
          >
            Grocery Admin
          </p>
        </div>
      </div>

      <button
        type="button"
        aria-label="Tutup menu"
        class="rounded-lg p-2 text-emerald-100 hover:bg-white/10 md:hidden transition-colors duration-200"
        @click="onClose"
      >
        ✕
      </button>
    </div>

    <!-- MENU -->
    <div
      class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto overscroll-contain px-4 py-4"
    >
      <p
        class="mb-3 px-2 text-[10px] font-bold uppercase tracking-[0.25em] text-emerald-300/70"
      >
        Navigasi
      </p>

      <nav class="space-y-1">
        <template v-for="menu in menus" :key="menu.label">
          <RouterLink
            v-if="!menu.ownerOnly || auth.user?.role === 'owner'"
            :to="menu.path"
            @click="onClose"
            class="group relative flex min-w-0 items-center gap-2.5 rounded-xl px-3 py-1.5 text-[13px] font-medium transition-all duration-200"
            :class="
              isActive(menu.path)
                ? 'bg-emerald-600/30 text-white shadow-lg shadow-black/15 ring-1 ring-emerald-300/20 dark:bg-emerald-400/15 dark:ring-emerald-300/15'
                : 'text-emerald-100/80 hover:bg-white/[0.08] hover:text-white'"
          >
            <span
              v-if="isActive(menu.path)"
              class="absolute bottom-2 left-0 top-2 w-[3px] rounded-r-full bg-emerald-300"
            ></span>

            <span
              class="flex h-[30px] w-[30px] shrink-0 items-center justify-center rounded-xl text-sm transition"
              :class="
                isActive(menu.path)
                  ? 'bg-emerald-500 text-white shadow-sm shadow-emerald-950/30'
                  : 'bg-white/[0.08] text-emerald-200 group-hover:bg-white/[0.15]'"
            >
              {{ menu.icon }}
            </span>

            <span class="min-w-0 flex-1 truncate">{{ menu.label }}</span>

            <span
              v-if="menu.path === '/admin/orders' && unreadCount > 0"
              class="flex h-[19px] min-w-[19px] shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-none text-white shadow-sm"
            >
              {{ unreadCount > 99 ? "99+" : unreadCount }}
            </span>

            <span
              v-if="isActive(menu.path)"

              class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-200"
            ></span>
          </RouterLink>
        </template>
      </nav>
    </div>

    <!-- LOGOUT -->
    <div class="shrink-0 border-t border-white/10 bg-[#0f3525] px-4 py-3 dark:border-white/[0.07] dark:bg-[#06130D]">
      <button
        type="button"
        class="group flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-[11px] font-semibold text-red-200 transition hover:bg-red-400/10 hover:text-red-100"
        @click="onLogout"
      >
        <span
          class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-red-400/10 text-sm transition group-hover:bg-red-400/20"
        >
          ↪
        </span>
        <span>Keluar</span>
      </button>

      <p class="mt-2 px-3 text-[10px] text-emerald-100/55">
        DailyMart Admin · {{ new Date().getFullYear() }}
      </p>
    </div>
  </aside>
</template>
