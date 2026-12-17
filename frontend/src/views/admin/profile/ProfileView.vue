<script setup>
import { onMounted, ref } from "vue";
import { useAuth } from "../../../store/auth";
import { fetchProfile, updateProfile } from "../../../api/profile";

const auth = useAuth();

const name = ref("");
const email = ref("");
const currentPassword = ref("");
const password = ref("");
const passwordConfirmation = ref("");
const role = ref("");
const photo = ref(null);
const photoPreview = ref("");
const errors = ref({});
const errorMessage = ref("");
const successMessage = ref("");
const isFetching = ref(false);
const isLoading = ref(false);

function selectPhoto(event) {
  const file = event.target.files?.[0];

  if (!file) return;

  photo.value = file;
  photoPreview.value = URL.createObjectURL(file);
}

async function loadProfile() {
  isFetching.value = true;
  errorMessage.value = "";

  try {
    const profile = await fetchProfile();

    name.value = profile.name || "";
    email.value = profile.email || "";
    role.value = profile.role || "";
    photoPreview.value = profile.photo_url || "";

    auth.user = profile;
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data profil.";
  } finally {
    isFetching.value = false;
  }
}

async function submit() {
  isLoading.value = true;
  errors.value = {};
  errorMessage.value = "";
  successMessage.value = "";

  const payload = new FormData();
  payload.append("name", name.value);
  payload.append("email", email.value);

  if (currentPassword.value) {
    payload.append("current_password", currentPassword.value);
  }

  if (password.value) {
    payload.append("password", password.value);
    payload.append("password_confirmation", passwordConfirmation.value);
  }

  if (photo.value) {
    payload.append("photo", photo.value);
  }

  try {
    const profile = await updateProfile(payload);

    auth.user = profile;
    name.value = profile.name || "";
    email.value = profile.email || "";
    role.value = profile.role || "";
    photoPreview.value = profile.photo_url || "";
    photo.value = null;
    currentPassword.value = "";
    password.value = "";
    passwordConfirmation.value = "";

    successMessage.value = "Profil berhasil diperbarui.";
  } catch (error) {
    errors.value = error.response?.data?.errors ?? {};
    errorMessage.value =
      error.response?.data?.message || "Profil gagal diperbarui.";
  } finally {
    isLoading.value = false;
  }
}

function inputClass(hasError) {
  return [
    "block w-full rounded-lg border bg-white dark:bg-[#0B1B12] px-3 py-2 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2",
    hasError
      ? "border-red-300 focus:border-red-500 focus:ring-red-100"
      : "border-slate-300 focus:border-indigo-500 focus:ring-indigo-100",
  ];
}

onMounted(loadProfile);
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
        Profil Akun
      </h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
        Kelola informasi dan foto akun DailyMart Anda.
      </p>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage"
      role="alert"
      class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
    >
      <svg
        class="mt-0.5 h-4 w-4 shrink-0 text-red-500"
        viewBox="0 0 20 20"
        fill="currentColor"
        aria-hidden="true"
      >
        <path
          fill-rule="evenodd"
          d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm0-11a.9.9 0 0 1 .9.9v3.2a.9.9 0 1 1-1.8 0V7.9A.9.9 0 0 1 10 7Zm0 7.6a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"
          clip-rule="evenodd"
        />
      </svg>
      <p>{{ errorMessage }}</p>
    </div>

    <!-- Success -->
    <div
      v-if="successMessage"
      role="status"
      class="mb-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
    >
      <svg
        class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500"
        viewBox="0 0 20 20"
        fill="currentColor"
        aria-hidden="true"
      >
        <path
          fill-rule="evenodd"
          d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z"
          clip-rule="evenodd"
        />
      </svg>
      <p>{{ successMessage }}</p>
    </div>

    <!-- Loading skeleton -->
    <div
      v-if="isFetching"
      class="animate-pulse space-y-5 rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm"
      aria-busy="true"
      aria-label="Memuat profil"
    >
      <div class="flex items-center gap-5">
        <div class="h-24 w-24 rounded-full bg-slate-200"></div>
        <div class="space-y-2">
          <div class="h-4 w-40 rounded bg-slate-200"></div>
          <div class="h-3 w-56 rounded bg-slate-200"></div>
        </div>
      </div>
      <div class="grid gap-5 md:grid-cols-2">
        <div v-for="n in 3" :key="n" class="h-10 rounded-lg bg-slate-200"></div>
      </div>
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
      @submit.prevent="submit"
    >
      <!-- Foto -->
      <section class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
        <img
          v-if="photoPreview"
          :src="photoPreview"
          alt="Foto profil"
          class="h-24 w-24 shrink-0 rounded-full border border-slate-200 dark:border-[#244632] object-cover"
        />
        <div
          v-else
          class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-3xl font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100"
          aria-hidden="true"
        >
          {{ name.charAt(0).toUpperCase() || "A" }}
        </div>

        <div class="min-w-0">
          <p class="truncate text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
            {{ name || "Akun" }}
          </p>
          <p class="truncate text-sm text-slate-500 dark:text-[#91AA98]">{{ email }}</p>

          <div class="mt-3 flex flex-wrap items-center gap-3">
            <label
              for="photo"
              class="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus-within:ring-2 focus-within:ring-indigo-500 focus-within:ring-offset-2"
            >
              Ganti foto
              <input
                id="photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                @change="selectPhoto"
              />
            </label>
            <span class="text-xs text-slate-500 dark:text-[#91AA98]">
              JPG, PNG, atau WEBP. Maksimal 2 MB.
            </span>
          </div>
          <p v-if="photo" class="mt-2 max-w-xs truncate text-xs text-slate-500 dark:text-[#91AA98]">
            {{ photo.name }}
          </p>
          <p v-if="errors.photo" class="mt-2 text-xs text-red-600">
            {{ errors.photo[0] }}
          </p>
        </div>
      </section>

      <!-- Informasi akun -->
      <section class="border-t border-slate-200 dark:border-[#244632] p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">Informasi akun</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Data yang tampil sebagai identitas Anda di dashboard.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
          <div>
            <label
              for="name"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Nama
            </label>
            <input
              id="name"
              v-model="name"
              type="text"
              required
              maxlength="100"
              :class="inputClass(errors.name)"
            />
            <p v-if="errors.name" class="mt-1.5 text-xs text-red-600">
              {{ errors.name[0] }}
            </p>
          </div>

          <div>
            <label
              for="email"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Email
            </label>
            <input
              id="email"
              v-model="email"
              type="email"
              required
              :class="inputClass(errors.email)"
            />
            <p v-if="errors.email" class="mt-1.5 text-xs text-red-600">
              {{ errors.email[0] }}
            </p>
          </div>

          <div class="md:col-span-2">
            <label
              for="role"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Jabatan akun
            </label>
            <input
              id="role"
              :value="role"
              disabled
              class="block w-full cursor-not-allowed rounded-lg border border-slate-200 dark:border-[#244632] bg-slate-50 dark:bg-[#10251A] px-3 py-2 text-sm capitalize text-slate-500 dark:text-[#91AA98]"
            />
            <p class="mt-1.5 text-xs text-slate-500 dark:text-[#91AA98]">
              Jabatan hanya dapat diubah oleh administrator.
            </p>
          </div>
        </div>
      </section>

      <!-- Keamanan -->
      <section class="border-t border-slate-200 dark:border-[#244632] p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">Keamanan akun</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Isi bagian ini jika ingin mengganti email atau password.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
          <div class="md:col-span-2">
            <label
              for="currentPassword"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Password lama
            </label>
            <input
              id="currentPassword"
              v-model="currentPassword"
              type="password"
              autocomplete="current-password"
              placeholder="Masukkan password lama"
              :class="inputClass(errors.current_password)"
            />
            <p
              v-if="errors.current_password"
              class="mt-1.5 text-xs text-red-600"
            >
              {{ errors.current_password[0] }}
            </p>
          </div>

          <div>
            <label
              for="password"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Password baru
            </label>
            <input
              id="password"
              v-model="password"
              type="password"
              autocomplete="new-password"
              minlength="8"
              placeholder="Kosongkan jika tidak ingin mengganti"
              :class="inputClass(errors.password)"
            />
            <p v-if="errors.password" class="mt-1.5 text-xs text-red-600">
              {{ errors.password[0] }}
            </p>
            <p v-else class="mt-1.5 text-xs text-slate-500 dark:text-[#91AA98]">
              Minimal 8 karakter.
            </p>
          </div>

          <div>
            <label
              for="passwordConfirmation"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Konfirmasi password baru
            </label>
            <input
              id="passwordConfirmation"
              v-model="passwordConfirmation"
              type="password"
              autocomplete="new-password"
              placeholder="Ulangi password baru"
              :class="inputClass(false)"
            />
          </div>
        </div>
      </section>

      <!-- Actions -->
      <div
        class="flex justify-end border-t border-slate-200 dark:border-[#244632] bg-slate-50 dark:bg-[#10251A] px-6 py-4"
      >
        <button
          type="submit"
          :disabled="isLoading"
          class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
        >
          <svg
            v-if="isLoading"
            class="h-4 w-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
          >
            <circle
              cx="12"
              cy="12"
              r="9"
              stroke="currentColor"
              stroke-opacity="0.3"
              stroke-width="3"
            />
            <path
              d="M21 12a9 9 0 0 0-9-9"
              stroke="currentColor"
              stroke-width="3"
              stroke-linecap="round"
            />
          </svg>
          {{ isLoading ? "Menyimpan..." : "Simpan perubahan" }}
        </button>
      </div>
    </form>
  </div>
</template>
