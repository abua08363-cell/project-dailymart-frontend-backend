<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  createEmployee,
  fetchEmployee,
  updateEmployee,
} from "../../../api/employees";

const MAX_PHOTO_SIZE = 2 * 1024 * 1024;
const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];

const route = useRoute();
const router = useRouter();

const employeeId = route.params.id;
const isEdit = computed(() => Boolean(employeeId));

const form = reactive({
  name: "",
  position: "",
  email: "",
  phone: "",
  address: "",
  notes: "",
});

const fields = [
  {
    key: "name",
    label: "Nama lengkap",
    required: true,
    placeholder: "Contoh: Siti Rahma",
  },
  {
    key: "position",
    label: "Jabatan",
    required: true,
    placeholder: "Contoh: Kasir",
  },
  {
    key: "email",
    label: "Email",
    type: "email",
    placeholder: "nama@email.com",
  },
  {
    key: "phone",
    label: "Nomor telepon",
    type: "tel",
    placeholder: "08xxxxxxxxxx",
  },
];

const photo = ref(null);
const photoPreview = ref("");
const originalPhoto = ref("");
const photoError = ref("");
const fileInput = ref(null);
const errors = ref({});
const errorMessage = ref("");
const isLoading = ref(false);
const isFetching = ref(false);

const initial = computed(() => form.name?.trim().charAt(0).toUpperCase() || "");

function revokePreview() {
  if (photoPreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(photoPreview.value);
  }
}

function selectPhoto(event) {
  const file = event.target.files?.[0];
  event.target.value = "";

  if (!file) return;
  photoError.value = "";

  if (!ALLOWED_TYPES.includes(file.type)) {
    photoError.value = "Format foto harus JPG, PNG, atau WEBP.";
    return;
  }
  if (file.size > MAX_PHOTO_SIZE) {
    photoError.value = "Ukuran foto maksimal 2 MB.";
    return;
  }

  revokePreview();
  photo.value = file;
  photoPreview.value = URL.createObjectURL(file);
}

function removePhoto() {
  revokePreview();
  photo.value = null;
  photoError.value = "";
  // kembali ke foto yang sudah tersimpan (mode ubah)
  photoPreview.value = originalPhoto.value;
}

async function loadEmployee() {
  if (!isEdit.value) return;

  isFetching.value = true;
  errorMessage.value = "";

  try {
    const employee = await fetchEmployee(employeeId);

    Object.keys(form).forEach((key) => {
      form[key] = employee[key] ?? "";
    });

    photoPreview.value = employee.photo_url || "";
    originalPhoto.value = employee.photo_url || "";
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil data karyawan.";
  } finally {
    isFetching.value = false;
  }
}

async function submit() {
  isLoading.value = true;
  errors.value = {};
  errorMessage.value = "";

  const payload = new FormData();

  Object.entries(form).forEach(([key, value]) => {
    payload.append(key, value ?? "");
  });

  if (photo.value) {
    payload.append("photo", photo.value);
  }

  try {
    if (isEdit.value) {
      await updateEmployee(employeeId, payload);
    } else {
      await createEmployee(payload);
    }

    router.push("/admin/employees");
  } catch (error) {
    errors.value = error.response?.data?.errors ?? {};
    errorMessage.value =
      error.response?.data?.message || "Data karyawan gagal disimpan.";
  } finally {
    isLoading.value = false;
  }
}

function inputClass(key) {
  return errors.value[key]
    ? "border-red-400 focus:border-red-500 focus:ring-red-100"
    : "border-gray-300 dark:border-[#315840] focus:border-green-600 focus:ring-green-100";
}

onMounted(loadEmployee);

onBeforeUnmount(revokePreview);
</script>

<template>
  <div class="w-full">
    <!-- PAGE HEADER -->
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <nav class="mb-1 text-xs text-gray-400" aria-label="Breadcrumb">
          Manajemen <span class="mx-1">/</span>
          <RouterLink
            to="/admin/employees"
            class="hover:text-gray-600 hover:underline transition-colors duration-200"
          >
            Karyawan
          </RouterLink>
          <span class="mx-1">/</span>
          <span class="text-gray-600 dark:text-[#B5CCBA]">{{ isEdit ? "Ubah" : "Tambah" }}</span>
        </nav>
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-[#F0F7F1]">
          {{ isEdit ? "Ubah Karyawan" : "Tambah Karyawan" }}
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Lengkapi informasi karyawan DailyMart.
        </p>
      </div>

      <RouterLink
        to="/admin/employees"
        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-gray-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40"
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
      v-if="isFetching"
      class="animate-pulse space-y-6 rounded-xl border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm"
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
        <div class="h-10 rounded-lg bg-gray-200"></div>
        <div class="h-10 rounded-lg bg-gray-200"></div>
      </div>
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
      @submit.prevent="submit"
    >
      <!-- SECTION: PHOTO -->
      <section class="border-b border-gray-100 dark:border-[#1B3826] p-6">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">Foto profil</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-[#91AA98]">
          Foto ditampilkan di daftar karyawan.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-5">
          <img
            v-if="photoPreview"
            :src="photoPreview"
            alt="Pratinjau foto karyawan"
            class="h-20 w-20 rounded-full border border-gray-200 dark:border-[#244632] object-cover shadow-sm"
          />
          <div
            v-else
            class="flex h-20 w-20 items-center justify-center rounded-full bg-green-100 text-2xl font-semibold text-green-800"
            aria-hidden="true"
          >
            <template v-if="initial">{{ initial }}</template>
            <svg
              v-else
              viewBox="0 0 24 24"
              class="h-8 w-8 text-green-700/70"
              fill="none"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <circle cx="12" cy="8" r="4" />
              <path d="M4 21a8 8 0 0 1 16 0" />
            </svg>
          </div>

          <div>
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                class="rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-gray-700 dark:text-[#D1E3D5] transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40"
                @click="fileInput?.click()"
              >
                {{ photoPreview ? "Ganti foto" : "Pilih foto" }}
              </button>
              <button
                v-if="photo"
                type="button"
                class="px-2 py-2 text-sm font-medium text-red-600 hover:text-red-700 transition-colors duration-200"
                @click="removePhoto"
              >
                Batalkan
              </button>
              <input
                ref="fileInput"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                aria-label="Pilih foto karyawan"
                @change="selectPhoto"
              />
            </div>

            <p class="mt-2 text-xs text-gray-500 dark:text-[#91AA98]">
              <template v-if="photo"> {{ photo.name }} · </template>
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

      <!-- SECTION: INFO -->
      <section class="border-b border-gray-100 dark:border-[#1B3826] p-6">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">Informasi karyawan</h2>

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
          <div v-for="field in fields" :key="field.key">
            <label
              :for="field.key"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              {{ field.label }}
              <span v-if="field.required" class="text-red-500">*</span>
            </label>

            <input
              :id="field.key"
              v-model="form[field.key]"
              :type="field.type || 'text'"
              :required="field.required"
              :placeholder="field.placeholder"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="inputClass(field.key)"
            />

            <p v-if="errors[field.key]" class="mt-1.5 text-xs text-red-600">
              {{ errors[field.key][0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- SECTION: DETAILS -->
      <section class="space-y-5 p-6">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-[#F0F7F1]">Detail tambahan</h2>

        <div>
          <label
            for="address"
            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
          >
            Alamat
          </label>
          <textarea
            id="address"
            v-model="form.address"
            rows="3"
            placeholder="Alamat tempat tinggal"
            class="block w-full resize-y rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
            :class="inputClass('address')"
          />
          <p v-if="errors.address" class="mt-1.5 text-xs text-red-600">
            {{ errors.address[0] }}
          </p>
        </div>

        <div>
          <label
            for="notes"
            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
          >
            Catatan
          </label>
          <textarea
            id="notes"
            v-model="form.notes"
            rows="3"
            placeholder="Catatan internal (opsional)"
            class="block w-full resize-y rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
            :class="inputClass('notes')"
          />
          <p v-if="errors.notes" class="mt-1.5 text-xs text-red-600">
            {{ errors.notes[0] }}
          </p>
        </div>
      </section>

      <!-- FOOTER ACTIONS -->
      <div
        class="flex items-center justify-between gap-3 border-t border-gray-100 dark:border-[#1B3826] bg-gray-50/70 px-6 py-4"
      >
        <p class="hidden text-xs text-gray-500 dark:text-[#91AA98] sm:block">
          <span class="text-red-500">*</span> Wajib diisi
        </p>
        <div class="ml-auto flex gap-2">
          <RouterLink
            to="/admin/employees"
            class="rounded-lg border border-gray-300 dark:border-[#315840] bg-white dark:bg-[#0B1B12] px-4 py-2 text-sm font-medium text-gray-700 dark:text-[#D1E3D5] transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40"
          >
            Batal
          </RouterLink>

          <button
            type="submit"
            :disabled="isLoading"
            class="inline-flex items-center gap-2 rounded-lg bg-green-700 px-5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-green-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600/40 disabled:cursor-not-allowed disabled:opacity-60"
          >
            <span
              v-if="isLoading"
              class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>
            {{
              isLoading
                ? "Menyimpan..."
                : isEdit
                  ? "Simpan perubahan"
                  : "Simpan karyawan"
            }}
          </button>
        </div>
      </div>
    </form>
  </div>
</template>
