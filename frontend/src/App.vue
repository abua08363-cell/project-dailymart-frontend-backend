<script setup>
import { computed, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "./store/auth";
import { adminDark } from "./composables/useDailyMartTheme";

import AdminNavbar from "./layouts/admin/AdminNavbar.vue";
import AdminSidebar from "./layouts/admin/AdminSidebar.vue";
import AdminFooter from "./layouts/admin/AdminFooter.vue";

const auth = useAuth();
const router = useRouter();
const route = useRoute();

const isAdminPage = computed(
  () => route.path.startsWith("/admin") && route.path !== "/admin/login",
);

const sidebarOpen = ref(false);

function closeSidebar() {
  sidebarOpen.value = false;
}

function openSidebar() {
  sidebarOpen.value = true;
}

watch(() => route.fullPath, closeSidebar);

async function logout() {
  closeSidebar();

  try {
    await auth.logout();
  } finally {
    router.push("/admin/login");
  }
}
</script>

<template>
  <template v-if="isAdminPage">
    <div :class="['fixed inset-0 flex overflow-hidden', adminDark ? 'dark bg-[#06130D]' : 'bg-[#f5f7f6]']">
      <!-- SIDEBAR MOBILE OVERLAY -->
      <Transition name="sidebar-fade">
        <button
          v-if="sidebarOpen"
          type="button"
          aria-label="Tutup menu"
          class="fixed inset-0 z-40 bg-black/50 backdrop-blur-[2px] md:hidden"
          @click="closeSidebar"
        ></button>
      </Transition>

      <!-- SIDEBAR -->
      <AdminSidebar
        :open="sidebarOpen"
        :on-close="closeSidebar"
        :on-open="openSidebar"
        :on-logout="logout"
      />

      <!-- AREA KANAN -->
      <div
        :class="['flex h-full min-h-0 min-w-0 flex-1 flex-col overflow-hidden', adminDark ? 'bg-[#06130D]' : 'bg-[#f5f7f6]']"
      >
        <AdminNavbar
          class="shrink-0"
        />

        <main
          :class="['min-h-0 min-w-0 flex-1 overflow-x-hidden overflow-y-auto overscroll-contain p-3 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:p-5 sm:pb-[calc(6rem+env(safe-area-inset-bottom))] md:pb-6 lg:p-6', adminDark ? 'bg-[#06130D]' : 'bg-[#f5f7f6]']"
        >
          <RouterView v-slot="{ Component }">
            <Transition name="admin-intro" mode="out-in" appear>
              <component :is="Component" :key="route.path" />
            </Transition>
          </RouterView>
        </main>

        <AdminFooter class="hidden shrink-0 md:flex" />
      </div>
    </div>
  </template>

  <RouterView v-else />
</template>

<style>
.sidebar-fade-enter-active,
.sidebar-fade-leave-active {
  transition: opacity 0.25s ease;
}

.sidebar-fade-enter-from,
.sidebar-fade-leave-to {
  opacity: 0;
}

.admin-intro-enter-active,
.admin-intro-leave-active {
  transition:
    opacity 0.38s ease,
    transform 0.38s cubic-bezier(0.2, 0.7, 0.2, 1),
    filter 0.38s ease;
}

.admin-intro-enter-from {
  opacity: 0;
  transform: translateY(14px);
  filter: blur(3px);
}

.admin-intro-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (prefers-reduced-motion: reduce) {
  .admin-intro-enter-active,
  .admin-intro-leave-active {
    transition: none;
  }

  .admin-intro-enter-from,
  .admin-intro-leave-to {
    transform: none;
    filter: none;
  }
}

</style>
