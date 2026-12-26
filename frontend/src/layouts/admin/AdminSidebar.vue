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
  { label: "Ulasan Customer", path: "/admin/reviews", icon: "★" },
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
      <div class="flex min-w-0 items-center gap-3.5">
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          class="h-12 w-12 shrink-0 rounded-full object-cover transition duration-300 hover:scale-105"
        />
        <div class="min-w-0">
          <p class="whitespace-nowrap text-[20px] font-black leading-none tracking-[-0.8px] text-white">
            Daily<span class="text-[#d6b15e]">Mart</span>
          </p>
          <p class="mt-2 text-[9px] font-bold uppercase tracking-[2.5px] text-emerald-300">
            Grocery Admin
          </p>
          <div class="mt-2 h-[2px] w-9 rounded-full bg-[#d6b15e]"></div>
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
        <template v-for="(menu, index) in menus" :key="menu.label">
          <RouterLink
            v-if="!menu.ownerOnly || auth.user?.role === 'owner'"
            :to="menu.path"
            @click="onClose"
            class="sidebar-menu-item group relative flex min-w-0 items-center gap-2.5 rounded-xl px-3 py-1.5 text-[13px] font-medium transition-all duration-300"
            :style="{ '--menu-index': index }"
            :class="
              isActive(menu.path)
                ? 'bg-emerald-600/30 text-white shadow-lg shadow-black/15 ring-1 ring-emerald-300/20 dark:bg-emerald-400/15 dark:ring-emerald-300/15'
                : 'text-emerald-100/80 hover:bg-white/[0.08] hover:text-white'"
          >
            <span
              v-if="isActive(menu.path)"
              class="sidebar-active-indicator absolute bottom-2 left-0 top-2 w-[3px] rounded-r-full bg-emerald-300"
            ></span>

            <span
              class="sidebar-menu-icon flex h-[30px] w-[30px] shrink-0 items-center justify-center rounded-xl text-sm transition-all duration-300"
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
        class="sidebar-logout group flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-[11px] font-semibold text-red-200 transition-all duration-300 hover:bg-red-400/10 hover:text-red-100"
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


<style scoped>
.sidebar-menu-item {
  animation: sidebar-menu-enter 0.45s both;
  animation-delay: calc(var(--menu-index, 0) * 45ms);
}

.sidebar-menu-item:hover {
  transform: translateX(5px);
}

.sidebar-menu-icon {
  transition:
    transform 0.3s ease,
    background-color 0.3s ease,
    box-shadow 0.3s ease;
}

.sidebar-menu-item:hover .sidebar-menu-icon {
  transform: scale(1.1) rotate(-4deg);
}

.sidebar-active-indicator {
  animation: sidebar-indicator-enter 0.3s ease both;
}

.sidebar-logout:hover span:first-child {
  transform: translateX(3px) rotate(-8deg);
}

@keyframes sidebar-menu-enter {
  from {
    opacity: 0;
    transform: translateX(-12px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes sidebar-indicator-enter {
  from {
    opacity: 0;
    transform: scaleY(0.3);
  }
  to {
    opacity: 1;
    transform: scaleY(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .sidebar-menu-item,
  .sidebar-active-indicator {
    animation: none;
  }

  .sidebar-menu-item,
  .sidebar-menu-icon,
  .sidebar-logout span:first-child {
    transition: none;
    transform: none;
  }
}
</style>
