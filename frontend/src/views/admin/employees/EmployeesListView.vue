<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { fetchEmployees, deleteEmployee } from "../../../api/employees";

const router = useRouter();

const employees = ref([]);
const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
});
const isLoading = ref(false);
const errorMessage = ref("");
const successMessage = ref("");
const deletingId = ref(null);
const confirmTarget = ref(null);

let successTimer = null;

function showSuccess(message) {
  successMessage.value = message;
  clearTimeout(successTimer);
  successTimer = setTimeout(() => (successMessage.value = ""), 5000);
}

async function loadEmployees(page = 1) {
  isLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchEmployees(page);
    employees.value = response.data;
    pagination.value = response.meta;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data karyawan.";
  } finally {
    isLoading.value = false;
  }
}

function goToEdit(id) {
  router.push(`/admin/employees/${id}/edit`);
}

function askDelete(employee) {
  confirmTarget.value = employee;
}

function cancelDelete() {
  if (deletingId.value) return;
  confirmTarget.value = null;
}

async function handleDelete() {
  const employee = confirmTarget.value;
  if (!employee) return;

  deletingId.value = employee.id;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    await deleteEmployee(employee.id);
    confirmTarget.value = null;
    showSuccess(`Karyawan ${employee.name} berhasil dihapus.`);

    if (employees.value.length === 1 && pagination.value.current_page > 1) {
      await loadEmployees(pagination.value.current_page - 1);
    } else {
      await loadEmployees(pagination.value.current_page);
    }
  } catch (error) {
    confirmTarget.value = null;
    errorMessage.value =
      error.response?.data?.message || "Gagal menghapus data karyawan.";
  } finally {
    deletingId.value = null;
  }
}

function onKeydown(event) {
  if (event.key === "Escape" && confirmTarget.value) cancelDelete();
}

onMounted(() => {
  loadEmployees();
  window.addEventListener("keydown", onKeydown);
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  clearTimeout(successTimer);
});
</script>

<template>
  <div class="employee-page w-full space-y-6">
    <!-- HEADER -->
    <header class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <div class="mb-2 flex items-center gap-2 text-xs text-gray-400 dark:text-[#789782]">
          <span>Manajemen</span>
          <span>/</span>
          <span class="font-semibold text-emerald-700 dark:text-[#65D99A]">Karyawan</span>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-[#F0F8F2] sm:text-3xl">
          Data Karyawan
        </h1>

        <p class="mt-1.5 text-sm text-gray-500 dark:text-[#91AA98]">
          Kelola informasi dan data karyawan DailyMart.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="isLoading"
          @click="loadEmployees(pagination.current_page)"
          class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-spin': isLoading }"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
          >
            <path d="M20 7v5h-5" />
            <path d="M20 12a8 8 0 1 1-2.34-5.66L20 12" />
          </svg>
          Muat ulang
        </button>

        <RouterLink
          to="/admin/employees/create"
        class="inline-flex items-center gap-2 rounded-xl bg-[#087A43] px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-950/10 transition-all duration-200 hover:-translate-y-0.5 hover:bg-[#0A9653] hover:shadow-emerald-900/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
      >
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <path d="M12 5v14M5 12h14" />
        </svg>
            Tambah Karyawan
          </RouterLink>
        </div>
      </header>

    <!-- ALERT -->
    <Transition name="fade">
      <div
        v-if="errorMessage"
        class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-[#291513] dark:text-red-300"
        role="alert"
      >
        <span class="flex-1">{{ errorMessage }}</span>
        <button
          type="button"
          class="font-semibold hover:text-red-900 dark:hover:text-white"
          @click="loadEmployees(pagination.current_page)"
        >
          Coba lagi
        </button>
      </div>
    </Transition>

    <Transition name="fade">
      <div
        v-if="successMessage"
        class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-[#10291C] dark:text-[#8CE6AF]"
        role="status"
      >
        <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10" />
          <path d="m8 12 3 3 5-6" />
        </svg>
        <span class="flex-1">{{ successMessage }}</span>
        <button
          type="button"
          class="rounded-lg px-2 py-1 transition hover:bg-emerald-200/60 dark:hover:bg-emerald-400/10"
          aria-label="Tutup pesan"
          @click="successMessage = ''"
        >
          ✕
        </button>
      </div>
    </Transition>

    <!-- MAIN CARD -->
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-[#244632] dark:bg-gradient-to-br dark:from-[#10251A] dark:to-[#08150E] dark:shadow-black/20">
      <!-- CARD HEADER -->
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-[#244632] sm:px-6">
        <div>
          <h2 class="text-sm font-bold text-gray-900 dark:text-[#EAF5ED]">
            Daftar Karyawan
          </h2>
          <p class="mt-1 text-xs text-gray-500 dark:text-[#86A391]">
            Informasi seluruh karyawan yang terdaftar.
          </p>
        </div>

        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 dark:border-emerald-800/50 dark:bg-emerald-400/10">
          <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
          <span class="text-xs font-medium text-emerald-800 dark:text-[#8CE6AF]">
            {{ pagination.total }} Karyawan
          </span>
        </div>
      </div>

      <!-- LOADING -->
      <div v-if="isLoading" class="space-y-0 divide-y divide-gray-100 dark:divide-[#244632]" aria-busy="true">
        <div v-for="n in 5" :key="n" class="flex animate-pulse items-center gap-4 px-5 py-5 sm:px-6">
          <div class="h-11 w-11 rounded-xl bg-gray-200 dark:bg-[#244632]"></div>
          <div class="flex-1 space-y-2">
            <div class="h-3.5 w-36 rounded bg-gray-200 dark:bg-[#244632]"></div>
            <div class="h-3 w-48 rounded bg-gray-200 dark:bg-[#244632]"></div>
          </div>
          <div class="hidden h-7 w-20 rounded-lg bg-gray-200 dark:bg-[#244632] sm:block"></div>
        </div>
      </div>

      <!-- EMPTY -->
      <div v-else-if="employees.length === 0" class="px-5 py-20 text-center">
        <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300">
          <svg viewBox="0 0 24 24" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0M17 11h5m-2.5-2.5v5" />
          </svg>
        </div>
        <h3 class="font-bold text-gray-900 dark:text-[#EAF5ED]">
          Belum Ada Karyawan
        </h3>
        <p class="mx-auto mt-2 max-w-sm text-sm text-gray-500 dark:text-[#91AA98]">
          Data karyawan belum tersedia. Tambahkan karyawan untuk mulai mengelola tim.
        </p>
        <RouterLink
          to="/admin/employees/create"
          class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#087A43] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0A9653]"
        >
          <span>+</span> Tambah Karyawan
        </RouterLink>
      </div>

      <!-- TABLE -->
      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[1050px] text-left text-sm">
          <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-[0.12em] text-gray-500 dark:bg-[#091A10] dark:text-[#91AA98]">
            <tr>
              <th scope="col" class="px-6 py-4">Karyawan</th>
              <th scope="col" class="px-5 py-4">Jabatan</th>
              <th scope="col" class="px-5 py-4">Kontak</th>
              <th scope="col" class="px-5 py-4">Alamat</th>
              <th scope="col" class="px-5 py-4">Catatan</th>
              <th scope="col" class="px-6 py-4 text-center">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 dark:divide-[#1D3B29]">
            <tr
              v-for="employee in employees"
              :key="employee.id"
              class="group transition-colors duration-200 hover:bg-emerald-50/60 dark:hover:bg-[#153322]/80"
            >
              <td class="px-6 py-4">
                <div class="flex items-center gap-3.5">
                  <div class="relative shrink-0">
                    <img
                      v-if="employee.photo_url"
                      :src="employee.photo_url"
                      :alt="employee.name"
                      class="h-11 w-11 rounded-xl border border-gray-200 object-cover shadow-sm dark:border-[#315840]"
                    />
                    <div
                      v-else
                      class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-sm font-bold text-emerald-800 dark:bg-emerald-400/15 dark:text-[#8CE6AF]"
                    >
                      {{ employee.name?.charAt(0)?.toUpperCase() }}
                    </div>
                  </div>

                  <div class="min-w-0">
                    <p class="truncate font-semibold text-gray-900 transition-colors group-hover:text-emerald-800 dark:text-[#EAF5ED] dark:group-hover:text-[#8CE6AF]">
                      {{ employee.name }}
                    </p>
                    <p class="mt-1 truncate text-xs text-gray-500 dark:text-[#86A391]">
                      {{ employee.email || "Email belum diisi" }}
                    </p>
                  </div>
                </div>
              </td>

              <td class="px-5 py-4">
                <span class="inline-flex rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#C6DCCB]">
                  {{ employee.position }}
                </span>
              </td>

              <td class="px-5 py-4 text-sm text-gray-600 dark:text-[#B5CCBA]">
                {{ employee.phone || "—" }}
              </td>

              <td class="max-w-[220px] px-5 py-4">
                <p
                  class="line-clamp-2 whitespace-normal text-xs leading-5 text-gray-600 dark:text-[#B5CCBA]"
                  :title="employee.address || ''"
                >
                  {{ employee.address || "Alamat belum diisi" }}
                </p>
              </td>

              <td class="max-w-[220px] px-5 py-4">
                <p
                  class="line-clamp-2 whitespace-normal text-xs leading-5 text-gray-600 dark:text-[#B5CCBA]"
                  :title="employee.notes || ''"
                >
                  {{ employee.notes || "Tidak ada catatan" }}
                </p>
              </td>

              <td class="px-6 py-4">
                <div class="flex justify-center gap-2">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-400 hover:bg-emerald-100 dark:border-emerald-800/60 dark:bg-emerald-400/10 dark:text-[#8CE6AF] dark:hover:border-emerald-500 dark:hover:bg-emerald-400/20"
                    @click="goToEdit(employee.id)"
                  >
                    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m14 5 5 5M4 20l4.5-1 10-10a2.12 2.12 0 0 0-3-3l-10 10L4 20Z" />
                    </svg>
                    Ubah
                  </button>

                  <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition-all duration-200 hover:-translate-y-0.5 hover:border-red-400 hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-red-900/60 dark:bg-red-400/10 dark:text-red-300 dark:hover:border-red-700 dark:hover:bg-red-400/20"
                    :disabled="deletingId === employee.id"
                    @click="askDelete(employee)"
                  >
                    <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" />
                    </svg>
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <div
        v-if="pagination.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-5 py-4 dark:border-[#244632] dark:bg-[#091A10] sm:px-6"
      >
        <p class="text-xs text-gray-500 dark:text-[#91AA98]">
          Halaman
          <span class="font-bold text-gray-800 dark:text-[#EAF5ED]">{{ pagination.current_page }}</span>
          dari
          <span class="font-bold text-gray-800 dark:text-[#EAF5ED]">{{ pagination.last_page }}</span>
        </p>

        <div class="flex gap-2">
          <button
            type="button"
            class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-emerald-400 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#D1E3D5] dark:hover:bg-[#205438]"
            :disabled="pagination.current_page <= 1 || isLoading"
            @click="loadEmployees(pagination.current_page - 1)"
          >
            ← Sebelumnya
          </button>
          <button
            type="button"
            class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-emerald-400 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-[#315840] dark:bg-[#142B1D] dark:text-[#D1E3D5] dark:hover:bg-[#205438]"
            :disabled="pagination.current_page >= pagination.last_page || isLoading"
            @click="loadEmployees(pagination.current_page + 1)"
          >
            Berikutnya →
          </button>
        </div>
      </div>
    </section>

    <!-- DELETE MODAL -->
    <Teleport to="body">
      <Transition name="modal">
        <div
          v-if="confirmTarget"
          class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
          role="dialog"
          aria-modal="true"
          aria-labelledby="delete-title"
        >
          <button
            type="button"
            class="absolute inset-0 h-full w-full cursor-default"
            aria-label="Tutup dialog"
            @click="cancelDelete"
          ></button>

          <div class="modal-panel relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-[#315840] dark:bg-[#10251A]">
            <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-400/10 dark:text-red-300">
              <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
              </svg>
            </div>

            <h2 id="delete-title" class="text-lg font-bold text-gray-900 dark:text-[#F0F8F2]">
              Hapus karyawan?
            </h2>
            <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-[#91AA98]">
              Lo yakin ingin menghapus
              <span class="font-semibold text-gray-800 dark:text-[#EAF5ED]">{{ confirmTarget.name }}</span>?
              Data yang dihapus tidak dapat dikembalikan.
            </p>

            <div class="mt-7 flex justify-center gap-2">
              <button
                type="button"
                class="rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 disabled:opacity-50 dark:border-[#315840] dark:text-[#D1E3D5] dark:hover:bg-[#1A3826]"
                :disabled="Boolean(deletingId)"
                @click="cancelDelete"
              >
                Batal
              </button>
              <button
                type="button"
                class="rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:opacity-60"
                :disabled="Boolean(deletingId)"
                @click="handleDelete"
              >
                {{ deletingId ? "Menghapus..." : "Ya, hapus" }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-active .modal-panel,
.modal-leave-active .modal-panel {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
.modal-enter-from .modal-panel,
.modal-leave-to .modal-panel {
  opacity: 0;
  transform: translateY(10px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .fade-enter-active,
  .fade-leave-active,
  .modal-enter-active,
  .modal-leave-active,
  .modal-enter-active .modal-panel,
  .modal-leave-active .modal-panel {
    transition: none;
  }
}
</style>
