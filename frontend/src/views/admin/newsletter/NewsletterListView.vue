<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { fetchAdminNewsletter } from "../../../api/newsletter";

const subscriptions = ref([]);
const search = ref("");
const selectedStatus = ref("");
const loading = ref(false);
const errorMessage = ref("");
const stats = ref({ total: 0, unsubscribed: 0, all: 0 });
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
let searchTimeout = null;

const cards = computed(() => [
  { label: "Pelanggan Aktif", value: stats.value.total, icon: "✉️" },
  { label: "Berhenti Berlangganan", value: stats.value.unsubscribed, icon: "📭" },
  { label: "Total Pendaftar", value: stats.value.all, icon: "👥" },
]);

async function loadSubscriptions(page = 1) {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchAdminNewsletter(
      page,
      search.value.trim(),
      selectedStatus.value
    );

    subscriptions.value = response.data?.data || [];
    stats.value = response.stats || stats.value;

    pagination.value = {
      current_page: response.data?.current_page || 1,
      last_page: response.data?.last_page || 1,
      total: response.data?.total || 0,
    };
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data newsletter.";
  } finally {
    loading.value = false;
  }
}

function handleSearch() {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => loadSubscriptions(1), 400);
}

function changeStatus(value) {
  selectedStatus.value = value;
  loadSubscriptions(1);
}

function goToPage(page) {
  if (page < 1 || page > pagination.value.last_page || loading.value) return;
  loadSubscriptions(page);
}

function formatDate(value) {
  if (!value) return "-";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(date);
}

onMounted(() => loadSubscriptions());
onUnmounted(() => clearTimeout(searchTimeout));
</script>

<template>
  <main class="w-full space-y-6 pb-8">
    <header class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0b2d1d] via-[#145333] to-[#287448] p-6 text-white shadow-lg sm:p-8">
      <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#e7c66d]">Pengelolaan pelanggan</p>
      <div class="relative flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Newsletter DailyMart</h1>
          <p class="mt-2 max-w-xl text-sm text-emerald-100/80">
            Pantau dan kelola pelanggan yang berlangganan informasi promo DailyMart.
          </p>
        </div>
        <button
          type="button"
          :disabled="loading"
          @click="loadSubscriptions(pagination.current_page)"
          class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-spin': loading }"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
          >
            <path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6" />
            <path d="M16.5 3.5v3h-3" />
          </svg>
          {{ loading ? "Memuat..." : "Muat ulang" }}
        </button>
      </div>
    </header>

    <p v-if="errorMessage" role="alert"
      class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200">
      {{ errorMessage }}
    </p>

    <section class="grid gap-4 sm:grid-cols-3">
      <article v-for="card in cards" :key="card.label"
        class="rounded-2xl border border-[#e8eadf] bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#10251a]">
        <div class="flex justify-between">
          <p class="text-sm text-slate-500 dark:text-[#a9c2ae]">{{ card.label }}</p>
          <span class="text-2xl">{{ card.icon }}</span>
        </div>
        <p class="mt-3 text-3xl font-bold text-[#123d28] dark:text-white">{{ card.value }}</p>
      </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-[#e8eadf] bg-white shadow-sm dark:border-[#244632] dark:bg-[#10251a]">
      <div class="flex flex-col gap-4 border-b border-slate-100 p-5 dark:border-[#244632] sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="font-bold text-[#183b28] dark:text-white">Daftar pelanggan newsletter</h2>
          <p class="mt-1 text-xs text-slate-500 dark:text-[#a9c2ae]">
            {{ pagination.total }} data ditemukan
          </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
          <input v-model="search" type="search"
            placeholder="Cari nama atau email..."
            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm dark:border-[#315840] dark:bg-[#0b1c13] dark:text-white sm:w-64"
            @input="handleSearch" />

          <select :value="selectedStatus"
            class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-[#315840] dark:bg-[#0b1c13] dark:text-white"
            @change="changeStatus($event.target.value)">
            <option value="">Semua status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Tidak aktif</option>
          </select>
        </div>
      </div>

      <div v-if="loading" class="px-5 py-14 text-center text-sm text-slate-500">
        Memuat data newsletter...
      </div>

      <div v-else-if="!subscriptions.length" class="px-5 py-14 text-center">
        <div class="text-4xl">📭</div>
        <p class="mt-3 font-semibold text-slate-700 dark:text-white">Belum ada data newsletter</p>
        <p class="mt-1 text-xs text-slate-500">Data pelanggan akan tampil di sini.</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[680px] text-left text-sm">
          <thead class="bg-[#f7f8f3] text-[11px] uppercase tracking-wider text-slate-500 dark:bg-[#0b1c13] dark:text-[#a9c2ae]">
            <tr>
              <th class="px-5 py-4">Pelanggan</th>
              <th class="px-5 py-4">Email</th>
              <th class="px-5 py-4">Tanggal Berlangganan</th>
              <th class="px-5 py-4">Status</th>
              <th class="px-5 py-4">Tanggal Berhenti</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100 dark:divide-[#244632]">
            <tr v-for="item in subscriptions" :key="item.id"
              class="hover:bg-[#f8faf6] dark:hover:bg-[#173323]">
              <td class="px-5 py-4 font-semibold text-slate-800 dark:text-white">
                {{ item.user?.name || 'Pelanggan' }}
              </td>
              <td class="px-5 py-4 text-slate-600 dark:text-[#b7cdbb]">
                {{ item.email || item.user?.email || '-' }}
              </td>
              <td class="px-5 py-4 text-slate-500 dark:text-[#a9c2ae]">
                {{ formatDate(item.subscribed_at) }}
              </td>
              <td class="px-5 py-4">
                <span :class="item.is_subscribed
                  ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                  : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                  class="rounded-full px-3 py-1 text-[11px] font-bold">
                  {{ item.is_subscribed ? 'Aktif' : 'Tidak aktif' }}
                </span>
              </td>
              <td class="px-5 py-4 text-slate-500 dark:text-[#a9c2ae]">
                {{ formatDate(item.unsubscribed_at) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="pagination.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 dark:border-[#244632]">
        <p class="text-xs text-slate-500 dark:text-[#a9c2ae]">
          Halaman {{ pagination.current_page }} dari {{ pagination.last_page }}
        </p>
        <div class="flex gap-2">
          <button type="button"
            :disabled="pagination.current_page <= 1 || loading"
            class="rounded-lg border px-3 py-2 text-xs disabled:opacity-40 dark:border-[#315840] dark:text-white"
            @click="goToPage(pagination.current_page - 1)">
            Sebelumnya
          </button>
          <button type="button"
            :disabled="pagination.current_page >= pagination.last_page || loading"
            class="rounded-lg border px-3 py-2 text-xs disabled:opacity-40 dark:border-[#315840] dark:text-white"
            @click="goToPage(pagination.current_page + 1)">
            Berikutnya
          </button>
        </div>
      </div>
    </section>
  </main>
</template>
