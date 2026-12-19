<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { deleteCategory, fetchCategories } from "../../../api/categories";

const categories = ref([]);
const isLoading = ref(false);
const errorMessage = ref("");
const deletingId = ref(null);
const search = ref("");
const confirmTarget = ref(null);

const filteredCategories = computed(() => {
  const keyword = search.value.trim().toLowerCase();
  if (!keyword) return categories.value;

  return categories.value.filter(
    (category) =>
      category.name?.toLowerCase().includes(keyword) ||
      category.description?.toLowerCase().includes(keyword),
  );
});

async function loadCategories() {
  isLoading.value = true;
  errorMessage.value = "";

  try {
    categories.value = await fetchCategories();
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    isLoading.value = false;
  }
}

function askRemove(category) {
  confirmTarget.value = category;
}

function cancelRemove() {
  if (deletingId.value) return;
  confirmTarget.value = null;
}

async function removeCategory() {
  const category = confirmTarget.value;
  if (!category) return;

  deletingId.value = category.id;
  errorMessage.value = "";

  try {
    await deleteCategory(category.id);
    confirmTarget.value = null;
    await loadCategories();
  } catch (error) {
    confirmTarget.value = null;
    errorMessage.value = error.message;
  } finally {
    deletingId.value = null;
  }
}

function onKeydown(event) {
  if (event.key === "Escape" && confirmTarget.value) cancelRemove();
}

onMounted(() => {
  loadCategories();
  window.addEventListener("keydown", onKeydown);
});

onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown));
</script>

<template>
  <div class="w-full">
    <!-- PAGE HEADER -->
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <nav class="mb-1 text-xs text-gray-400" aria-label="Breadcrumb">
          Katalog <span class="mx-1">/</span>
          <span class="text-gray-600 dark:text-[#B5CCBA]">Kategori</span>
        </nav>
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-[#F0F7F1]">
          Daftar Kategori
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Kelola kategori dan foto produk toko Anda.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-gray-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="isLoading"
          @click="loadCategories"
        >
          <svg
            viewBox="0 0 24 24"
            class="h-4 w-4"
            :class="{ 'animate-spin': isLoading }"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <path d="M21 12a9 9 0 1 1-2.64-6.36" />
            <path d="M21 3v6h-6" />
          </svg>
          Muat ulang
        </button>

        <RouterLink
          :to="{ name: 'categories.create' }"
          class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-green-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40"
        >
          <svg
            viewBox="0 0 24 24"
            class="h-4 w-4"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            aria-hidden="true"
          >
            <path d="M12 5v14M5 12h14" />
          </svg>
          Tambah Kategori
        </RouterLink>
      </div>
    </header>

    <!-- ERROR -->
    <div
      v-if="errorMessage"
      class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
      role="alert"
    >
      <svg
        viewBox="0 0 24 24"
        class="mt-0.5 h-4 w-4 shrink-0"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
      >
        <circle cx="12" cy="12" r="10" />
        <path d="M12 8v4M12 16h.01" />
      </svg>
      <span class="flex-1">{{ errorMessage }}</span>
      <button
        type="button"
        class="font-medium underline-offset-2 hover:underline"
        @click="loadCategories"
      >
        Coba lagi
      </button>
    </div>

    <!-- TABLE CARD -->
    <div
      class="overflow-hidden rounded-xl border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
    >
      <!-- Toolbar -->
      <div
        class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-[#1B3826] px-4 py-3"
      >
        <div class="relative w-full sm:max-w-xs">
          <svg
            viewBox="0 0 24 24"
            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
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
            v-model="search"
            type="search"
            placeholder="Cari nama atau deskripsi"
            aria-label="Cari kategori"
            class="w-full rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] py-2 pl-9 pr-3 text-sm placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-100"
          />
        </div>

        <p class="text-sm text-gray-500 dark:text-[#91AA98]">
          <template v-if="search">
            {{ filteredCategories.length }} dari
            {{ categories.length }} kategori
          </template>
          <template v-else>{{ categories.length }} kategori</template>
        </p>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead
            class="bg-gray-50/80 text-left text-xs font-semibold text-gray-500 dark:text-[#91AA98]"
          >
            <tr>
              <th scope="col" class="px-4 py-3">Kategori</th>
              <th scope="col" class="px-4 py-3">Deskripsi</th>
              <th scope="col" class="px-4 py-3 text-center">Produk</th>
              <th scope="col" class="px-4 py-3 text-center">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
            <!-- Skeleton -->
            <template v-if="isLoading">
              <tr v-for="n in 5" :key="`skeleton-${n}`" class="animate-pulse">
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <div class="h-12 w-12 rounded-lg bg-gray-200"></div>
                    <div class="h-3.5 w-32 rounded bg-gray-200"></div>
                  </div>
                </td>
                <td class="px-4 py-3">
                  <div class="h-3.5 w-56 rounded bg-gray-200"></div>
                </td>
                <td class="px-4 py-3">
                  <div class="mx-auto h-5 w-10 rounded-full bg-gray-200"></div>
                </td>
                <td class="px-4 py-3">
                  <div class="ml-auto h-7 w-24 rounded bg-gray-200"></div>
                </td>
              </tr>
            </template>

            <!-- Empty -->
            <tr v-else-if="filteredCategories.length === 0">
              <td colspan="4" class="px-4 py-16">
                <div
                  class="mx-auto flex max-w-sm flex-col items-center text-center"
                >
                  <div
                    class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-green-700"
                  >
                    <svg
                      viewBox="0 0 24 24"
                      class="h-6 w-6"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true"
                    >
                      <path
                        d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"
                      />
                    </svg>
                  </div>
                  <template v-if="search">
                    <p class="font-medium text-gray-900 dark:text-[#F0F7F1]">
                      Kategori tidak ditemukan
                    </p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
                      Tidak ada hasil untuk "{{ search }}". Coba kata kunci
                      lain.
                    </p>
                    <button
                      type="button"
                      class="mt-4 text-sm font-medium text-green-700 hover:text-green-800 transition-colors duration-200"
                      @click="search = ''"
                    >
                      Hapus pencarian
                    </button>
                  </template>
                  <template v-else>
                    <p class="font-medium text-gray-900 dark:text-[#F0F7F1]">Belum ada kategori</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
                      Buat kategori pertama untuk mengelompokkan produk Anda.
                    </p>
                    <RouterLink
                      :to="{ name: 'categories.create' }"
                      class="mt-4 rounded-lg bg-green-700 px-4 py-2 text-sm font-medium text-white hover:bg-green-800 transition-colors duration-200"
                    >
                      Tambah Kategori
                    </RouterLink>
                  </template>
                </div>
              </td>
            </tr>

            <!-- Rows -->
            <tr
              v-for="category in filteredCategories"
              v-else
              :key="category.id"
              class="transition-colors hover:bg-green-50/40"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <img
                    v-if="category.image_url"
                    :src="category.image_url"
                    :alt="category.name"
                    class="h-12 w-12 shrink-0 rounded-lg border border-gray-200 dark:border-[#244632] object-cover"
                  />
                  <div
                    v-else
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-gray-100 dark:bg-[#10251A] text-gray-400"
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
                      <rect x="3" y="3" width="18" height="18" rx="2" />
                      <circle cx="9" cy="9" r="2" />
                      <path d="m21 15-5-5L5 21" />
                    </svg>
                  </div>
                  <span class="font-medium text-gray-900 dark:text-[#F0F7F1]">{{
                    category.name
                  }}</span>
                </div>
              </td>

              <td class="max-w-xs px-4 py-3 text-gray-600 dark:text-[#B5CCBA]">
                <p class="line-clamp-2">{{ category.description || "–" }}</p>
              </td>

              <td class="px-4 py-3 text-center">
                <span
                  class="inline-flex min-w-[2rem] justify-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="
                    (category.products_count ?? 0) > 0
                      ? 'bg-green-100 text-green-800'
                      : 'bg-gray-100 dark:bg-[#10251A] text-gray-500 dark:text-[#91AA98]'
                  "
                >
                  {{ category.products_count ?? 0 }}
                </span>
              </td>

              <td class="px-4 py-3">
                <div class="flex justify-center gap-2">
                  <RouterLink
                    :to="{
                      name: 'categories.edit',
                      params: { id: category.id },
                    }"
                    class="rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-[#D1E3D5] transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40"
                  >
                    Ubah
                  </RouterLink>
                  <button
                    type="button"
                    class="rounded-lg border border-red-200 bg-white dark:bg-[#0B1B12] px-3 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40 disabled:opacity-50"
                    :disabled="deletingId === category.id"
                    @click="askRemove(category)"
                  >
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- DELETE CONFIRMATION -->
    <Teleport to="body">
      <Transition name="modal">
        <div
          v-if="confirmTarget"
          class="fixed inset-0 z-50 flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          aria-labelledby="delete-title"
        >
          <div
            class="modal-backdrop absolute inset-0 bg-gray-900/50"
            @click="cancelRemove"
          ></div>

          <div
            class="modal-panel relative w-full max-w-md rounded-xl bg-white dark:bg-[#0B1B12] p-6 shadow-xl"
          >
            <div class="flex gap-4">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600"
              >
                <svg
                  viewBox="0 0 24 24"
                  class="h-5 w-5"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  aria-hidden="true"
                >
                  <path
                    d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"
                  />
                </svg>
              </div>
              <div>
                <h2
                  id="delete-title"
                  class="text-base font-semibold text-gray-900 dark:text-[#F0F7F1]"
                >
                  Hapus kategori "{{ confirmTarget.name }}"?
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
                  Kategori dan fotonya akan dihapus permanen dan tidak bisa
                  dikembalikan.
                </p>
                <p
                  v-if="(confirmTarget.products_count ?? 0) > 0"
                  class="mt-2 text-sm text-amber-700"
                >
                  Kategori ini memiliki
                  {{ confirmTarget.products_count }} produk.
                </p>
              </div>
            </div>

            <div class="mt-6 flex justify-center gap-2">
              <button
                type="button"
                class="rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-4 py-2 text-sm font-medium text-gray-700 dark:text-[#D1E3D5] hover:bg-emerald-50 dark:hover:bg-[#153322] disabled:opacity-50 transition-colors duration-200"
                :disabled="Boolean(deletingId)"
                @click="cancelRemove"
              >
                Batal
              </button>
              <button
                type="button"
                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-60 transition-colors duration-200"
                :disabled="Boolean(deletingId)"
                @click="removeCategory"
              >
                {{ deletingId ? "Menghapus..." : "Hapus kategori" }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-active .modal-panel,
.modal-leave-active .modal-panel {
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
.modal-enter-from .modal-panel,
.modal-leave-to .modal-panel {
  opacity: 0;
  transform: translateY(8px) scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
  .modal-enter-active,
  .modal-leave-active,
  .modal-enter-active .modal-panel,
  .modal-leave-active .modal-panel {
    transition: none;
  }
}
</style>
