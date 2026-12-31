<script setup>
import { computed } from "vue";
import { useRoute } from "vue-router";
import { useAuth } from "../../store/auth";
import { useAdminNotifications } from "../../composables/useAdminNotifications";

defineProps({
  open: { type: Boolean, default: false },
  onClose: { type: Function, required: true },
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
        label: "Pengaturan Pembayaran",
        path: "/admin/settings/payment",
        icon: "payment",
      },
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
      'fixed inset-y-0 left-0 z-50 flex h-dvh w-[min(280px,85vw)] shrink-0 flex-col overflow-hidden border-r border-white/10 bg-[#123D2B] text-white shadow-2xl transition-transform duration-300 ease-in-out dark:bg-[#06130D] md:sticky md:top-0 md:z-auto md:w-[245px] md:translate-x-0 md:shadow-none',
      open ? 'translate-x-0' : '-translate-x-full',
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

@media (prefers-reduced-motion: reduce) {
  .menu-item,
  .menu-icon {
    animation: none;
    transition: none;
  }
  .menu-item:hover,
  .menu-item:hover .menu-icon {
    transform: none;
  }
}
</style>
