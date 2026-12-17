<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "../../../store/auth";
import {
  fetchAdminUsers,
  createAdminUser,
  updateAdminUser,
} from "../../../api/adminUsers";

const MAX_PHOTO_SIZE = 2 * 1024 * 1024;
const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];

const route = useRoute();
const router = useRouter();
const auth = useAuth();

const userId = computed(() => route.params.id);
const isEdit = computed(() => Boolean(userId.value));

const roles = [
  {
    value: "admin",
    label: "Admin",
    description: "Hanya dapat mengakses fitur operasional toko.",
  },
  {
    value: "owner",
    label: "Owner",
    description: "Dapat mengelola akun admin dan owner.",
  },
];

const form = reactive({
  name: "",
  email: "",
  role: "admin",
  password: "",
  password_confirmation: "",
});

const photoFile = ref(null);
const photoPreview = ref("");
const currentPhoto = ref("");
const photoError = ref("");
const fileInput = ref(null);
const errors = ref({});
const errorMessage = ref("");
const loading = ref(false);
const fetching = ref(false);
const showPassword = ref(false);

const initial = computed(
  () => form.name?.trim().charAt(0).toUpperCase() || "A",
);

const passwordMismatch = computed(
  () =>
    Boolean(form.password_confirmation) &&
    form.password !== form.password_confirmation,
);

function revokePreview() {
  if (photoPreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(photoPreview.value);
  }
}

function selectPhoto(event) {
  const file = event.target.files?.[0];
  event.target.value = "";

  if (!file) return;

  if (!ALLOWED_TYPES.includes(file.type)) {
    photoError.value = "Foto harus berformat JPG, PNG, atau WEBP.";
    return;
  }

  if (file.size > MAX_PHOTO_SIZE) {
    photoError.value = "Ukuran foto maksimal 2 MB.";
    return;
  }

  photoError.value = "";
  photoFile.value = file;

  revokePreview();
  photoPreview.value = URL.createObjectURL(file);
}

function removeSelectedPhoto() {
  revokePreview();
  photoFile.value = null;
  photoError.value = "";
  photoPreview.value = currentPhoto.value || "";
}

async function loadUser() {
  if (!isEdit.value) return;

  fetching.value = true;
  errorMessage.value = "";

  try {
    const users = await fetchAdminUsers();
    const user = users.find((item) => String(item.id) === String(userId.value));

    if (!user) {
      errorMessage.value = "Akun tidak ditemukan.";
      return;
    }

    form.name = user.name || "";
    form.email = user.email || "";
    form.role = user.role || "admin";
    currentPhoto.value = user.photo_url || "";
    photoPreview.value = currentPhoto.value;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data akun.";
  } finally {
    fetching.value = false;
  }
}

async function submit() {
  loading.value = true;
  errors.value = {};
  errorMessage.value = "";

  const payload = new FormData();
  payload.append("name", form.name);
  payload.append("email", form.email);
  payload.append("role", form.role);

  if (!isEdit.value || form.password) {
    payload.append("password", form.password);
    payload.append("password_confirmation", form.password_confirmation);
  }

  if (photoFile.value) {
    payload.append("photo", photoFile.value);
  }

  try {
    if (isEdit.value) {
      const response = await updateAdminUser(userId.value, payload);

      if (String(auth.user?.id) === String(userId.value) && response.data) {
        auth.user = response.data;
      }
    } else {
      await createAdminUser(payload);
    }

    router.push("/admin/users");
  } catch (error) {
    errors.value = error.response?.data?.errors || {};
    errorMessage.value =
      error.response?.data?.message || "Akun gagal disimpan.";
  } finally {
    loading.value = false;
  }
}

function inputClass(key) {
  return errors.value[key]
    ? "border-red-400 focus:border-red-500 focus:ring-red-100"
    : "border-gray-300 dark:border-[#315840] focus:border-green-600 focus:ring-green-100";
}

watch(
  () => route.params.id,
  () => {
    if (route.params.id) {
      loadUser();
    }
  },
);

onMounted(loadUser);

onBeforeUnmount(revokePreview);
</script>

<template>
  <div class="w-full">
    <!-- PAGE HEADER -->
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <nav class="mb-1 text-xs text-gray-400" aria-label="Breadcrumb">
          Pengaturan <span class="mx-1">/</span>
          <RouterLink
            to="/admin/users"
            class="transition-colors duration-200 hover:text-gray-600 hover:underline"
          >
            Manajemen admin
          </RouterLink>
          <span class="mx-1">/</span>
          <span class="text-gray-600 dark:text-[#B5CCBA]">
            {{ isEdit ? "Ubah" : "Tambah" }}
          </span>
        </nav>
        <h1
          class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-[#F0F7F1]"
        >
          {{ isEdit ? "Ubah Akun" : "Tambah Akun" }}
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Atur identitas, foto profil, dan hak akses pengguna DailyMart.
        </p>
      </div>

      <RouterLink
        to="/admin/users"
        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
      >
        <svg
          viewBox="0 0 24 24"
          class="h-4 w-4"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="m15 18-6-6 6-6" />
        </svg>
        Kembali
      </RouterLink>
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
      <span>{{ errorMessage }}</span>
    </div>

    <!-- LOADING -->
    <div
      v-if="fetching"
      class="animate-pulse space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      aria-busy="true"
    >
      <div class="flex items-center gap-4">
        <div class="h-20 w-20 rounded-full bg-gray-200"></div>
        <div class="space-y-2">
          <div class="h-4 w-40 rounded bg-gray-200"></div>
          <div class="h-3 w-56 rounded bg-gray-200"></div>
        </div>
      </div>
      <div class="grid gap-5 sm:grid-cols-2">
        <div class="h-10 rounded-lg bg-gray-200"></div>
        <div class="h-10 rounded-lg bg-gray-200"></div>
      </div>
      <div class="h-20 rounded-lg bg-gray-200"></div>
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
      @submit.prevent="submit"
    >
      <!-- SECTION: PHOTO -->
      <section class="border-b border-gray-100 p-6 dark:border-[#1B3826]">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">
          Foto profil
        </h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-[#91AA98]">
          Ditampilkan di daftar akun dan navbar admin.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-5">
          <div
            class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gray-200 bg-green-100 text-2xl font-semibold text-green-800 shadow-sm dark:border-[#244632]"
          >
            <img
              v-if="photoPreview"
              :src="photoPreview"
              alt="Pratinjau foto profil"
              class="h-full w-full object-cover"
            />
            <span v-else aria-hidden="true">{{ initial }}</span>
          </div>

          <div>
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
                @click="fileInput?.click()"
              >
                {{ photoPreview ? "Ganti foto" : "Pilih foto" }}
              </button>
              <button
                v-if="photoFile"
                type="button"
                class="px-2 py-2 text-sm font-medium text-red-600 transition-colors duration-200 hover:text-red-700"
                @click="removeSelectedPhoto"
              >
                Batalkan
              </button>
              <input
                ref="fileInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                aria-label="Pilih foto profil"
                @change="selectPhoto"
              />
            </div>

            <p class="mt-2 text-xs text-gray-500 dark:text-[#91AA98]">
              <template v-if="photoFile">{{ photoFile.name }} · </template>
              JPG, PNG, atau WEBP, maksimal 2 MB.
            </p>
            <p v-if="photoError" class="mt-1 text-xs text-red-600">
              {{ photoError }}
            </p>
            <p v-if="errors.photo" class="mt-1 text-xs text-red-600">
              {{ errors.photo[0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- SECTION: IDENTITY -->
      <section class="border-b border-gray-100 p-6 dark:border-[#1B3826]">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">
          Identitas
        </h2>

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
          <div>
            <label
              for="name"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              Nama lengkap <span class="text-red-500">*</span>
            </label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              required
              autocomplete="name"
              placeholder="Masukkan nama lengkap"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="inputClass('name')"
            />
            <p v-if="errors.name" class="mt-1.5 text-xs text-red-600">
              {{ errors.name[0] }}
            </p>
          </div>

          <div>
            <label
              for="email"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              Alamat email <span class="text-red-500">*</span>
            </label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="nama@email.com"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="inputClass('email')"
            />
            <p v-if="errors.email" class="mt-1.5 text-xs text-red-600">
              {{ errors.email[0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- SECTION: ROLE -->
      <section class="border-b border-gray-100 p-6 dark:border-[#1B3826]">
        <h2
          id="role-label"
          class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]"
        >
          Hak akses
        </h2>

        <div
          class="mt-4 grid gap-3 sm:grid-cols-2"
          role="radiogroup"
          aria-labelledby="role-label"
        >
          <label
            v-for="role in roles"
            :key="role.value"
            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition-colors focus-within:ring-2 focus-within:ring-emerald-600/40"
            :class="
              form.role === role.value
                ? 'border-emerald-500 bg-emerald-50/80 dark:border-emerald-500/80 dark:bg-[#153322]'
                : 'border-gray-300 bg-white hover:border-gray-400 hover:bg-gray-50/70 dark:border-[#315840] dark:bg-[#0B1B12] dark:hover:border-emerald-600/60 dark:hover:bg-[#10251A]'
            "
          >
            <input
              v-model="form.role"
              type="radio"
              name="role"
              :value="role.value"
              class="mt-0.5 h-4 w-4 border-gray-300 text-emerald-700 focus:ring-emerald-600 dark:border-[#315840] dark:bg-[#10251A] dark:accent-emerald-500"
            />
            <span>
              <span
                class="block text-sm font-medium text-gray-900 dark:text-[#F0F7F1]"
              >
                {{ role.label }}
              </span>
              <span
                class="mt-0.5 block text-xs text-gray-500 dark:text-[#91AA98]"
              >
                {{ role.description }}
              </span>
            </span>
          </label>
        </div>
        <p v-if="errors.role" class="mt-2 text-xs text-red-600">
          {{ errors.role[0] }}
        </p>
      </section>

      <!-- SECTION: PASSWORD -->
      <section class="p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">
              Password akun
            </h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-[#91AA98]">
              {{
                isEdit
                  ? "Kosongkan jika tidak ingin mengganti password."
                  : "Password minimal 8 karakter."
              }}
            </p>
          </div>
          <button
            type="button"
            class="shrink-0 text-xs font-medium text-green-700 transition-colors duration-200 hover:text-green-800"
            @click="showPassword = !showPassword"
          >
            {{ showPassword ? "Sembunyikan" : "Tampilkan" }}
          </button>
        </div>

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
          <div>
            <label
              for="password"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              {{ isEdit ? "Password baru" : "Password" }}
              <span v-if="!isEdit" class="text-red-500">*</span>
            </label>
            <input
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              :required="!isEdit"
              minlength="8"
              autocomplete="new-password"
              placeholder="Minimal 8 karakter"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="inputClass('password')"
            />
            <p v-if="errors.password" class="mt-1.5 text-xs text-red-600">
              {{ errors.password[0] }}
            </p>
          </div>

          <div>
            <label
              for="password_confirmation"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              Konfirmasi password
              <span v-if="!isEdit" class="text-red-500">*</span>
            </label>
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              :type="showPassword ? 'text' : 'password'"
              :required="!isEdit || Boolean(form.password)"
              autocomplete="new-password"
              placeholder="Ulangi password"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="
                passwordMismatch
                  ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                  : inputClass('password_confirmation')
              "
            />
            <p v-if="passwordMismatch" class="mt-1.5 text-xs text-red-600">
              Konfirmasi password belum sama.
            </p>
            <p
              v-else-if="errors.password_confirmation"
              class="mt-1.5 text-xs text-red-600"
            >
              {{ errors.password_confirmation[0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- FOOTER ACTIONS -->
      <div
        class="flex items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 dark:border-[#1B3826] dark:bg-[#10251A]/70"
      >
        <p class="hidden text-xs text-gray-500 sm:block dark:text-[#91AA98]">
          <span class="text-red-500">*</span> Wajib diisi
        </p>
        <div class="ml-auto flex gap-2">
          <RouterLink
            to="/admin/users"
            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
          >
            Batal
          </RouterLink>
          <button
            type="submit"
            :disabled="loading || passwordMismatch"
            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-green-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <span
              v-if="loading"
              class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>
            {{
              loading
                ? "Menyimpan..."
                : isEdit
                  ? "Simpan perubahan"
                  : "Buat akun"
            }}
          </button>
        </div>
      </div>
    </form>
  </div>
</template>
