<script setup>
import { computed } from "vue";
import { useRoute } from "vue-router";
import { useAuth } from "../../store/auth";
import { useAdminNotifications } from "../../composables/useAdminNotifications";

defineProps({
  open: { type: Boolean, default: false },
  onClose: { type: Function, required: true },
  onOpen: { type: Function, required: true },
  onLogout: { type: Function, required: true },
});

const route = useRoute();
const auth = useAuth();
const {
  orderUnreadCount,
  reviewUnreadCount,
  newsletterUnreadCount,
  lowStockCount,
} = useAdminNotifications();
const year = new Date().getFullYear();

// Isi path SVG (viewBox 24x24)
const icons = {
  dashboard: "M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z",
  product: "M12 3l8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9",
  category: "M3 12V4h8l10 10-7 7zM7.5 8h.01",
  order: "M3 4h2l2.5 11h10L20 7H6M9 20h.01M17 20h.01",
  review:
    "M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z",
  customer: "M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 3.5-6 8-6s8 2 8 6",
  newsletter: "M3 5h18v14H3zM3 7l9 7 9-7",
  employee: "M4 8h16v12H4zM9 8V4h6v4M4 13h16",
  admin: "M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4",
  report: "M4 20h16M7 20v-7M12 20V5M17 20v-10",
  payment: "M3 6h18v12H3zM3 10h18M7 15h4",
  logout: "M10 4H5v16h5M14 8l4 4-4 4M18 12H9",
};

const groups = [
  {
    title: "Utama",
    items: [
      { label: "Dashboard", path: "/admin/dashboard", icon: "dashboard" },
    ],
  },
  {
    title: "Toko",
    items: [
      { label: "Produk", path: "/admin/products", icon: "product" },
      { label: "Kategori", path: "/admin/categories", icon: "category" },
      { label: "Pesanan", path: "/admin/orders", icon: "order" },
      { label: "Ulasan Customer", path: "/admin/reviews", icon: "review" },
      { label: "Pelanggan", path: "/admin/customers", icon: "customer" },
      { label: "Newsletter", path: "/admin/newsletter", icon: "newsletter" },
    ],
  },
  {
    title: "Pengelolaan",
    items: [
      {
        label: "Manajemen Admin",
        path: "/admin/users",
        icon: "admin",
        ownerOnly: true,
      },
      { label: "Data Karyawan", path: "/admin/employees", icon: "employee" },
      { label: "Laporan", path: "/admin/reports/sales", icon: "report" },

      {
        label: "Pengaturan Web",
        path: "/admin/settings/payment",
        icon: "payment",
      },
      { label: "Profil Admin", path: "/admin/profile", icon: "admin" },
    ],
  },
];

const visibleGroups = computed(() => {
  let order = 0;
  return groups.map((group) => ({
    title: group.title,
    items: group.items
      .filter((item) => !item.ownerOnly || auth.user?.role === "owner")
      .map((item) => ({ ...item, order: order++ })),
  }));
});

const mobileItems = computed(() => {
  const items = visibleGroups.value.flatMap((group) => group.items);
  return ["/admin/dashboard", "/admin/products", "/admin/orders"]
    .map((path) => items.find((item) => item.path === path))
    .filter(Boolean);
});

const badges = computed(() => ({
  "/admin/products": {
    count: lowStockCount.value,
    color: "bg-amber-500",
  },
  "/admin/orders": { count: orderUnreadCount.value, color: "bg-red-500" },
  "/admin/reviews": { count: reviewUnreadCount.value, color: "bg-violet-500" },
  "/admin/newsletter": {
    count: newsletterUnreadCount.value,
    color: "bg-blue-500",
  },
}));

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
      'hidden h-dvh w-[245px] shrink-0 flex-col overflow-hidden border-r border-white/10 bg-[#123D2B] text-white dark:bg-[#06130D] md:sticky md:top-0 md:flex md:shadow-none',
    ]"
  >
    <div
      class="sidebar-brand flex h-[74px] shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5"
    >
      <div class="flex min-w-0 items-center gap-3">
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          class="h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-[#d6b15e]/70"
        />
        <div class="min-w-0">
          <p
            class="whitespace-nowrap text-xl font-black leading-none tracking-tight"
          >
            Daily<span class="text-[#d6b15e]">Mart</span>
          </p>
          <p class="mt-1.5 text-[11px] font-medium text-emerald-300">
            Grocery Admin
          </p>
        </div>
      </div>

      <button
        type="button"
        aria-label="Tutup menu"
        class="rounded-lg p-2 text-emerald-100 transition-colors hover:bg-white/10 md:hidden"
        @click="onClose"
      >
        ✕
      </button>
    </div>

    <nav
      aria-label="Menu admin"
      class="sidebar-nav min-h-0 flex-1 overflow-y-auto overflow-x-hidden overscroll-contain px-3 py-3"
    >
      <div
        v-for="group in visibleGroups"
        :key="group.title"
        class="sidebar-group mb-4 last:mb-0"
      >
        <p
          class="sidebar-group-title mb-1.5 px-3 text-[11px] font-semibold text-emerald-300/60"
        >
          {{ group.title }}
        </p>

        <div class="sidebar-items space-y-1">
          <RouterLink
            v-for="menu in group.items"
            :key="menu.path"
            :to="menu.path"
            :aria-current="isActive(menu.path) ? 'page' : undefined"
            class="menu-item sidebar-link relative flex items-center gap-3 rounded-xl px-2.5 py-1.5 text-[13px] font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#d6b15e]"
            :class="
              isActive(menu.path)
                ? 'bg-emerald-500/20 text-white'
                : 'text-emerald-100/80 hover:bg-white/[0.07] hover:text-white'
            "
            :style="{ '--i': menu.order }"
            @click="onClose"
          >
            <span
              v-if="isActive(menu.path)"
              class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#d6b15e]"
            ></span>

            <span
              class="menu-icon sidebar-icon flex h-8 w-8 shrink-0 items-center justify-center rounded-lg"
              :class="
                isActive(menu.path)
                  ? 'bg-emerald-500 text-white'
                  : 'bg-white/[0.07] text-emerald-200'
              "
            >
              <svg
                class="h-[17px] w-[17px]"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path :d="icons[menu.icon]" />
              </svg>
            </span>

            <span class="min-w-0 flex-1 truncate">{{ menu.label }}</span>

            <span
              v-if="badges[menu.path]?.count > 0"
              class="flex h-[19px] min-w-[19px] shrink-0 items-center justify-center rounded-full px-1.5 text-[10px] font-bold text-white"
              :class="badges[menu.path].color"
            >
              {{
                badges[menu.path].count > 99 ? "99+" : badges[menu.path].count
              }}
            </span>
          </RouterLink>
        </div>
      </div>
    </nav>

    <div class="sidebar-footer shrink-0 border-t border-white/10 px-3 py-3">
      <button
        type="button"
        class="sidebar-logout flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left text-[13px] font-semibold text-red-200 transition-colors hover:bg-red-400/10 hover:text-red-100"
        @click="onLogout"
      >
        <span
          class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-400/10"
        >
          <svg
            class="h-[17px] w-[17px]"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path :d="icons.logout" />
          </svg>
        </span>
        Keluar
      </button>

      <p class="sidebar-copyright mt-2 px-2.5 text-[11px] text-emerald-100/50">
        © {{ year }} DailyMart Admin
      </p>
    </div>
  </aside>

  <nav
    aria-label="Navigasi admin"
    class="fixed inset-x-3 bottom-[calc(env(safe-area-inset-bottom)+0.55rem)] z-50 rounded-[22px] border border-[#dce7dd] bg-white/95 shadow-[0_10px_28px_rgba(18,61,40,0.18)] backdrop-blur-xl dark:border-white/10 dark:bg-[#0d2118]/95 dark:shadow-[0_14px_36px_rgba(3,17,12,0.42)] md:hidden"
  >
    <div class="mx-auto grid h-[60px] max-w-md grid-cols-5 items-center gap-0 px-1.5">
      <RouterLink
        v-for="menu in mobileItems.slice(0, 2)"
        :key="menu.path"
        :to="menu.path"
        :aria-current="isActive(menu.path) ? 'page' : undefined"
        class="admin-neon-item relative isolate flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-[8px] font-semibold leading-none transition-colors"
        :class="
          isActive(menu.path)
            ? 'text-[#123d28] dark:text-[#f3d98a]'
            : 'text-[#6b7a6e] dark:text-[#a8bbb1]'
        "
      >
        <svg
          class="h-5 w-5"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path :d="icons[menu.icon]" />
        </svg>
        <span class="max-w-full truncate">{{ menu.label }}</span>
      </RouterLink>

      <RouterLink
        to="/admin/dashboard"
        aria-label="DailyMart - Dashboard"
        title="Dashboard"
        class="relative z-10 -mt-5 mx-auto flex h-[58px] w-[58px] items-center justify-center rounded-full border-[4px] border-white bg-white shadow-[0_8px_20px_rgba(18,61,40,0.2)] ring-1 ring-[#c7d9ca] dark:border-[#0d2118] dark:bg-[#f7f8f5] dark:shadow-[0_8px_20px_rgba(227,191,99,0.28)] dark:ring-[#e3bf63]/80"
      >
        <img
          src="/images/logoDailyMart.jpeg"
          alt="Daily Mart"
          class="h-full w-full rounded-full object-cover p-0.5"
        />
      </RouterLink>

      <RouterLink
        v-for="menu in mobileItems.slice(2)"
        :key="menu.path"
        :to="menu.path"
        :aria-current="isActive(menu.path) ? 'page' : undefined"
        class="admin-neon-item relative isolate flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-[8px] font-semibold leading-none transition-colors"
        :class="
          isActive(menu.path)
            ? 'text-[#123d28] dark:text-[#f3d98a]'
            : 'text-[#6b7a6e] dark:text-[#a8bbb1]'
        "
      >
        <svg
          class="h-5 w-5"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path :d="icons[menu.icon]" />
        </svg>
        <span class="max-w-full truncate">{{ menu.label }}</span>
      </RouterLink>

      <button
        type="button"
        aria-label="Buka semua menu admin"
        :aria-expanded="open"
        class="admin-neon-item relative isolate flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-[8px] font-semibold leading-none text-[#6b7a6e] transition-colors dark:text-[#a8bbb1]"
        :class="open ? 'text-[#123d28] dark:text-[#f3d98a]' : ''"
        @click="onOpen"
      >
        <svg
          class="h-5 w-5"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          aria-hidden="true"
        >
          <path d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        <span class="truncate">Lainnya</span>
      </button>
    </div>
  </nav>

  <Transition name="admin-menu-sheet">
    <section
      v-if="open"
      role="dialog"
      aria-modal="true"
      aria-label="Semua menu admin"
      class="fixed inset-x-3 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-[60] mx-auto flex max-h-[min(70dvh,560px)] max-w-lg flex-col overflow-hidden rounded-2xl border border-[#dce7dd] bg-white shadow-2xl dark:border-[#315840] dark:bg-[#10251A] md:hidden"
    >
      <header
        class="flex shrink-0 items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-[#244632]"
      >
        <div>
          <p class="text-sm font-bold text-gray-900 dark:text-[#F0F8F2]">
            Menu Admin
          </p>
          <p class="text-[11px] text-gray-500 dark:text-[#91AA98]">
            DailyMart
          </p>
        </div>
        <button
          type="button"
          aria-label="Tutup menu"
          class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100 dark:text-[#C6DCCB] dark:hover:bg-white/10"
          @click="onClose"
        >
          ✕
        </button>
      </header>

      <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-3">
        <section
          v-for="group in visibleGroups"
          :key="group.title"
          class="mb-4 last:mb-0"
        >
          <h2
            class="mb-2 text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300"
          >
            {{ group.title }}
          </h2>
          <div class="grid grid-cols-2 gap-2">
            <RouterLink
              v-for="menu in group.items"
              :key="menu.path"
              :to="menu.path"
              class="flex min-w-0 items-center gap-2 rounded-xl border border-gray-100 px-2.5 py-2 text-xs font-medium text-gray-700 transition hover:border-emerald-300 hover:bg-emerald-50 dark:border-[#244632] dark:text-[#D1E3D5] dark:hover:bg-[#173322]"
              :class="
                isActive(menu.path)
                  ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-400/10 dark:text-emerald-200'
                  : ''
              "
              @click="onClose"
            >
              <svg
                class="h-4 w-4 shrink-0 text-emerald-700 dark:text-emerald-300"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <path :d="icons[menu.icon]" />
              </svg>
              <span class="min-w-0 flex-1 truncate">{{ menu.label }}</span>
              <span
                v-if="badges[menu.path]?.count > 0"
                class="flex h-4 min-w-4 shrink-0 items-center justify-center rounded-full px-1 text-[9px] font-bold text-white"
                :class="badges[menu.path].color"
              >
                {{ badges[menu.path].count > 99 ? "99+" : badges[menu.path].count }}
              </span>
            </RouterLink>
          </div>
        </section>
      </div>

      <footer class="shrink-0 border-t border-gray-100 p-3 dark:border-[#244632]">
        <button
          type="button"
          class="flex w-full items-center gap-2 rounded-xl px-2.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-400/10"
          @click="onLogout"
        >
          <svg
            class="h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path :d="icons.logout" />
          </svg>
          Keluar
        </button>
      </footer>
    </section>
  </Transition>
</template>

<style scoped>
/* "backwards" supaya efek hover tidak tertimpa animasi masuk */
.menu-item {
  animation: menu-enter 0.4s backwards;
  animation-delay: calc(var(--i, 0) * 35ms);
  transition:
    transform 0.25s,
    background-color 0.25s,
    color 0.25s;
}
.menu-item:hover {
  transform: translateX(4px);
}
.menu-icon {
  transition:
    transform 0.25s,
    background-color 0.25s;
}
.menu-item:hover .menu-icon {
  transform: scale(1.08) rotate(-4deg);
}

.admin-neon-item {
  overflow: hidden;
}
.admin-neon-item::before,
.admin-neon-item::after {
  content: "";
  position: absolute;
  z-index: -1;
  pointer-events: none;
  opacity: 0;
}
.admin-neon-item::before {
  inset: 1px;
  border-radius: 13px;
  background: radial-gradient(
    ellipse at center,
    rgba(32, 163, 93, 0.6),
    rgba(227, 191, 99, 0.42) 48%,
    transparent 82%
  );
  filter: blur(5px);
  transform: scale(0.72);
}
.admin-neon-item::after {
  top: 3px;
  bottom: 3px;
  left: -45%;
  width: 38%;
  background: linear-gradient(
    110deg,
    transparent,
    rgba(32, 163, 93, 0.12),
    rgba(227, 191, 99, 0.95),
    rgba(255, 255, 255, 0.72),
    transparent
  );
  filter: blur(1px);
  transform: skewX(-20deg);
}
.admin-neon-item[aria-current="page"]::before,
.admin-neon-item[aria-expanded="true"]::before,
.admin-neon-item:focus-visible::before {
  opacity: 1;
  animation: admin-neon-pulse 1.35s ease-in-out infinite;
}
.admin-neon-item[aria-current="page"]::after,
.admin-neon-item[aria-expanded="true"]::after {
  opacity: 1;
  animation: admin-neon-sweep 1.7s ease-in-out infinite;
}
.admin-neon-item[aria-current="page"] svg,
.admin-neon-item[aria-expanded="true"] svg {
  filter: drop-shadow(0 0 7px rgba(32, 163, 93, 0.9))
    drop-shadow(0 0 4px rgba(227, 191, 99, 0.85));
}
.admin-neon-item:hover::before {
  opacity: 0.85;
  transform: scale(1);
}

.admin-menu-sheet-enter-active,
.admin-menu-sheet-leave-active {
  transition:
    opacity 0.2s ease,
    transform 0.2s ease;
}
.admin-menu-sheet-enter-from,
.admin-menu-sheet-leave-to {
  opacity: 0;
  transform: translateY(12px);
}

@media (max-height: 800px) {
  .sidebar-brand {
    height: 64px;
    padding-inline: 1rem;
  }
  .sidebar-nav {
    padding-block: 0.5rem;
  }
  .sidebar-group {
    margin-bottom: 0.5rem;
  }
  .sidebar-group-title {
    margin-bottom: 0.25rem;
    line-height: 1rem;
  }
  .sidebar-items {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
  }
  .sidebar-link {
    gap: 0.625rem;
    padding-block: 0.25rem;
  }
  .sidebar-icon {
    width: 1.75rem;
    height: 1.75rem;
  }
  .sidebar-footer {
    padding-block: 0.5rem;
  }
  .sidebar-logout {
    padding-block: 0.25rem;
  }
  .sidebar-copyright {
    margin-top: 0.25rem;
  }
}

@keyframes menu-enter {
  from {
    opacity: 0;
    transform: translateX(-12px);
  }
}

@keyframes admin-neon-pulse {
  0%,
  100% {
    opacity: 0.65;
    transform: scale(0.8);
  }
  50% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes admin-neon-sweep {
  0% {
    left: -45%;
  }
  70%,
  100% {
    left: 110%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .menu-item,
  .menu-icon,
  .admin-menu-sheet-enter-active,
  .admin-menu-sheet-leave-active,
  .admin-neon-item::before,
  .admin-neon-item::after {
    animation: none;
    transition: none;
  }
  .menu-item:hover,
  .menu-item:hover .menu-icon {
    transform: none;
  }
}
</style>
