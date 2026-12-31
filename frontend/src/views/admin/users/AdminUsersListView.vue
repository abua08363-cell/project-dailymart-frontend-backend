<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "../../../store/auth";
import { fetchAdminUsers, deleteAdminUser } from "../../../api/adminUsers";

const router = useRouter();
const auth = useAuth();

const users = ref([]);
const search = ref("");
const loading = ref(false);
const deletingId = ref(null);
const errorMessage = ref("");
const successMessage = ref("");

const filteredUsers = computed(() => {
  const keyword = search.value.trim().toLowerCase();

  if (!keyword) return users.value;

  return users.value.filter((user) =>
    [user.name, user.email, user.role].some((value) =>
      value?.toLowerCase().includes(keyword),
    ),
  );
});

async function loadUsers() {
  loading.value = true;
  errorMessage.value = "";

  try {
    users.value = await fetchAdminUsers();
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data akun.";
  } finally {
    loading.value = false;
  }
}

function goToCreate() {
  router.push("/admin/users/create");
}

function goToEdit(id) {
  router.push(`/admin/users/${id}/edit`);
}

async function handleDelete(user) {
  if (user.id === auth.user?.id) {
    errorMessage.value = "Akun yang sedang digunakan tidak dapat dihapus.";
    return;
  }

  const confirmed = window.confirm(
    `Hapus akun ${user.name} (${user.role})? Tindakan ini tidak dapat dibatalkan.`,
  );

  if (!confirmed) return;

  deletingId.value = user.id;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const response = await deleteAdminUser(user.id);
    successMessage.value = response.message || "Akun berhasil dihapus.";
    await loadUsers();
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal menghapus akun.";
  } finally {
    deletingId.value = null;
  }
}

onMounted(loadUsers);
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <p
          class="mb-1 text-xs font-bold uppercase tracking-[0.2em] text-emerald-700 dark:text-emerald-400"
        >
          Pengaturan akses
        </p>
        <h1
          class="text-2xl font-bold tracking-tight text-gray-900 dark:text-[#F0F7F1]"
        >
          Manajemen Admin
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Kelola akun administrator dan owner DailyMart.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="loading"
          @click="loadUsers"
          class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 shadow-sm transition hover:border-emerald-300 hover:bg-emerald-50 disabled:opacity-50 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:border-emerald-500/50 dark:hover:bg-emerald-500/10"
        >
          <svg
            class="h-4 w-4"
            :class="{ 'animate-spin': loading }"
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

        <button
          type="button"
          class="rounded-xl bg-emerald-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900"
          @click="goToCreate"
        >
          + Tambah Akun
        </button>
      </div>
    </div>

    <div
      v-if="errorMessage"
      class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-200"
    >
      {{ errorMessage }}
    </div>

    <div
      v-if="successMessage"
      class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-200"
    >
      {{ successMessage }}
    </div>

    <section
      class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
    >
      <div
        class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-5 dark:border-[#1B3826]"
      >
        <div>
          <p class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">
            Daftar akun
          </p>
          <p class="mt-1 text-xs text-gray-500 dark:text-[#91AA98]">
            {{ users.length }} akun admin dan owner terdaftar
          </p>
        </div>

        <input
          v-model="search"
          type="search"
          placeholder="Cari nama, email, atau role..."
          class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 outline-none transition focus:border-emerald-600 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:placeholder:text-[#7F9A88] sm:max-w-xs"
        />
      </div>

      <div
        v-if="loading"
        class="p-12 text-center text-sm text-gray-500 dark:text-[#91AA98]"
      >
        Memuat data akun...
      </div>

      <div v-else-if="filteredUsers.length === 0" class="p-12 text-center">
        <div class="mb-3 text-3xl">♙</div>
        <p class="font-semibold text-gray-800 dark:text-[#F0F7F1]">
          Akun tidak ditemukan
        </p>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Coba kata kunci lain atau tambahkan akun baru.
        </p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[650px] text-left text-sm">
          <thead
            class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-[#10251A] dark:text-[#91AA98]"
          >
            <tr>
              <th class="px-5 py-4">Pengguna</th>
              <th class="px-5 py-4">Role</th>
              <th class="px-5 py-4">Tanggal dibuat</th>
              <th class="px-5 py-4 text-center">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 dark:divide-[#1B3826]">
            <tr
              v-for="user in filteredUsers"
              :key="user.id"
              class="transition hover:bg-emerald-50 dark:hover:bg-[#153322]/70"
            >
              <td class="px-5 py-4">
                <div class="flex items-center gap-3">
                  <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-emerald-100 font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                  >
                    <img
                      v-if="user.photo_url"
                      :src="user.photo_url"
                      :alt="'Foto ' + user.name"
                      class="h-full w-full object-cover"
                    />
                    <span v-else>
                      {{ user.name?.charAt(0)?.toUpperCase() || "A" }}
                    </span>
                  </div>
                  <div>
                    <p class="font-semibold text-gray-900 dark:text-[#F0F7F1]">
                      {{ user.name }}
                      <span
                        v-if="user.id === auth.user?.id"
                        class="ml-1 text-xs font-normal text-emerald-700 dark:text-emerald-400"
                        >(Akun Anda)</span
                      >
                    </p>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-[#91AA98]">
                      {{ user.email }}
                    </p>
                  </div>
                </div>
              </td>

              <td class="px-5 py-4">
                <span
                  :class="
                    user.role === 'owner'
                      ? 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-800/60'
                      : 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800/60'
                  "
                  class="inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ring-1 ring-inset"
                >
                  {{ user.role }}
                </span>
              </td>

              <td class="px-5 py-4 text-gray-500 dark:text-[#91AA98]">
                {{
                  user.created_at
                    ? new Date(user.created_at).toLocaleDateString("id-ID")
                    : "-"
                }}
              </td>

              <td class="px-5 py-4">
                <div class="flex justify-center gap-2">
                  <button
                    type="button"
                    class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 transition-colors duration-200 hover:bg-emerald-100 dark:border-[#244632] dark:text-[#D1E3D5] dark:hover:bg-[#17452D]"
                    @click="goToEdit(user.id)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 transition-colors duration-200 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-red-900/60 dark:text-red-400 dark:hover:bg-red-950/50"
                    :disabled="
                      deletingId === user.id || user.id === auth.user?.id
                    "
                    @click="handleDelete(user)"
                  >
                    {{ deletingId === user.id ? "Menghapus..." : "Hapus" }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div
      class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800/50 dark:bg-amber-950/30 dark:text-amber-200/90"
    >
      <p class="font-semibold text-amber-950 dark:text-amber-200">
        Perhatian keamanan
      </p>
      <p
        class="mt-1 text-xs leading-relaxed text-amber-800 dark:text-amber-200/75 sm:text-sm"
      >
        Akun owner terakhir tidak dapat dihapus atau diturunkan menjadi admin.
        Akun yang sedang digunakan juga tidak dapat dihapus sendiri.
      </p>
    </div>
  </div>
</template>
