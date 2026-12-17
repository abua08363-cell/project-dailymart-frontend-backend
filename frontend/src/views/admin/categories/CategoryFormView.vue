<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  createCategory,
  fetchCategory,
  updateCategory,
} from "../../../api/categories";

const MAX_IMAGE_SIZE = 2 * 1024 * 1024;
const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];

const route = useRoute();
const router = useRouter();

const isEdit = computed(() => Boolean(route.params.id));
const isFetching = ref(false);
const isLoading = ref(false);
const errorMessage = ref("");
const errors = ref({});
const image = ref(null);
const imagePreview = ref("");
const originalImage = ref("");
const imageError = ref("");
const isDragging = ref(false);
const fileInput = ref(null);

const form = reactive({
  name: "",
  description: "",
});

function revokePreview() {
  if (imagePreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(imagePreview.value);
  }
}

function applyImage(file) {
  if (!file) return;
  imageError.value = "";

  if (!ALLOWED_TYPES.includes(file.type)) {
    imageError.value = "Format foto harus JPG, PNG, atau WEBP.";
    return;
  }
  if (file.size > MAX_IMAGE_SIZE) {
    imageError.value = "Ukuran foto maksimal 2 MB.";
    return;
  }

  revokePreview();
  image.value = file;
  imagePreview.value = URL.createObjectURL(file);
}

function selectImage(event) {
  applyImage(event.target.files?.[0]);
  // izinkan memilih file yang sama lagi setelah dihapus
  event.target.value = "";
}

function dropImage(event) {
  isDragging.value = false;
  applyImage(event.dataTransfer?.files?.[0]);
}

function removeImage() {
  revokePreview();
  image.value = null;
  imageError.value = "";
  // saat mengubah, kembali ke foto yang sudah tersimpan
  imagePreview.value = originalImage.value;
}

function formatSize(bytes) {
  return bytes >= 1024 * 1024
    ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
    : `${Math.round(bytes / 1024)} KB`;
}

async function loadCategory() {
  if (!isEdit.value) return;

  isFetching.value = true;
  errorMessage.value = "";

  try {
    const category = await fetchCategory(route.params.id);
    form.name = category.name ?? "";
    form.description = category.description ?? "";
    imagePreview.value = category.image_url ?? "";
    originalImage.value = category.image_url ?? "";
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    isFetching.value = false;
  }
}

async function submit() {
  if (!isEdit.value && !image.value) {
    imageError.value = "Foto kategori wajib diunggah.";
    return;
  }

  isLoading.value = true;
  errors.value = {};
  errorMessage.value = "";

  try {
    const payload = new FormData();
    payload.append("name", form.name);
    payload.append("description", form.description);

    if (image.value) payload.append("image", image.value);

    if (isEdit.value) {
      await updateCategory(route.params.id, payload);
    } else {
      await createCategory(payload);
    }

    router.push({ name: "categories.index" });
  } catch (error) {
    errors.value = error.errors ?? {};
    errorMessage.value = error.message;
  } finally {
    isLoading.value = false;
  }
}

onMounted(loadCategory);

onBeforeUnmount(revokePreview);
</script>

<template>
  <div class="w-full">
    <!-- PAGE HEADER -->
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <nav class="mb-1 text-xs text-gray-400" aria-label="Breadcrumb">
          Katalog <span class="mx-1">/</span>
          <RouterLink
            :to="{ name: 'categories.index' }"
            class="hover:text-gray-600 hover:underline transition-colors duration-200"
          >
            Kategori
          </RouterLink>
          <span class="mx-1">/</span>
          <span class="text-gray-600 dark:text-[#B5CCBA]">{{ isEdit ? "Ubah" : "Tambah" }}</span>
        </nav>
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-[#F0F7F1]">
          {{ isEdit ? "Ubah Kategori" : "Tambah Kategori" }}
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-[#91AA98]">
          Lengkapi informasi dan foto kategori.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'categories.index' }"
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
      class="animate-pulse space-y-5 rounded-xl border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm"
      aria-busy="true"
    >
      <div class="h-4 w-40 rounded bg-gray-200"></div>
      <div class="h-10 w-full rounded-lg bg-gray-200"></div>
      <div class="h-4 w-28 rounded bg-gray-200"></div>
      <div class="h-28 w-full rounded-lg bg-gray-200"></div>
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
      @submit.prevent="submit"
    >
      <div class="grid gap-8 p-6 lg:grid-cols-[1fr_300px]">
        <!-- LEFT: FIELDS -->
        <div class="space-y-6">
          <div>
            <label
              for="name"
              class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
            >
              Nama kategori <span class="text-red-500">*</span>
            </label>
            <input
              id="name"
              v-model="form.name"
              type="text"
              maxlength="255"
              required
              placeholder="Contoh: Buah dan Sayuran"
              class="block w-full rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="
                errors.name
                  ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                  : 'border-gray-300 dark:border-[#315840] focus:border-green-600 focus:ring-green-100'
              "
            />
            <p v-if="errors.name" class="mt-1.5 text-xs text-red-600">
              {{ errors.name[0] }}
            </p>
          </div>

          <div>
            <div class="mb-1.5 flex items-baseline justify-between">
              <label
                for="description"
                class="text-sm font-medium text-gray-700 dark:text-[#D1E3D5]"
              >
                Deskripsi
                <span class="font-normal text-gray-400">(opsional)</span>
              </label>
              <span class="text-xs text-gray-400">
                {{ form.description.length }}/2000
              </span>
            </div>
            <textarea
              id="description"
              v-model="form.description"
              rows="6"
              maxlength="2000"
              placeholder="Tulis deskripsi singkat kategori"
              class="block w-full resize-y rounded-lg border px-3.5 py-2.5 text-sm placeholder:text-gray-400 focus:outline-none focus:ring-2"
              :class="
                errors.description
                  ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
                  : 'border-gray-300 dark:border-[#315840] focus:border-green-600 focus:ring-green-100'
              "
            />
            <p v-if="errors.description" class="mt-1.5 text-xs text-red-600">
              {{ errors.description[0] }}
            </p>
          </div>
        </div>

        <!-- RIGHT: IMAGE -->
        <div>
          <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-[#D1E3D5]">
            Foto kategori
            <span v-if="!isEdit" class="text-red-500">*</span>
          </span>

          <div
            class="group relative flex aspect-square w-full cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed text-center transition-colors focus-within:ring-2 focus-within:ring-green-100"
            :class="[
              isDragging
                ? 'border-green-600 bg-green-50'
                : errors.image || imageError
                  ? 'border-red-300 bg-red-50/40'
                  : 'border-gray-300 dark:border-[#315840] bg-gray-50 dark:bg-[#10251A] hover:border-green-500 hover:bg-green-50/50',
              imagePreview ? 'border-solid' : '',
            ]"
            @click="fileInput?.click()"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="dropImage"
          >
            <input
              ref="fileInput"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="sr-only"
              aria-label="Pilih foto kategori"
              @change="selectImage"
            />

            <template v-if="imagePreview">
              <img
                :src="imagePreview"
                alt="Preview foto kategori"
                class="h-full w-full object-cover"
              />
              <div
                class="absolute inset-0 flex items-center justify-center bg-gray-900/50 text-sm font-medium text-white opacity-0 transition-opacity group-hover:opacity-100"
              >
                Ganti foto
              </div>
            </template>

            <template v-else>
              <div
                class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-white dark:bg-[#0B1B12] text-green-700 shadow-sm ring-1 ring-gray-200"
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
                  <path d="M12 16V4M7 9l5-5 5 5" />
                  <path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" />
                </svg>
              </div>
              <p class="px-4 text-sm font-medium text-gray-700 dark:text-[#D1E3D5]">
                Klik atau seret foto ke sini
              </p>
              <p class="mt-1 px-4 text-xs text-gray-500 dark:text-[#91AA98]">
                JPG, PNG, atau WEBP, maksimal 2 MB
              </p>
            </template>
          </div>

          <div
            v-if="image"
            class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] px-3 py-2 text-xs"
          >
            <div class="min-w-0">
              <p class="truncate font-medium text-gray-700 dark:text-[#D1E3D5]">{{ image.name }}</p>
              <p class="text-gray-500 dark:text-[#91AA98]">{{ formatSize(image.size) }}</p>
            </div>
            <button
              type="button"
              class="shrink-0 font-medium text-red-600 hover:text-red-700 transition-colors duration-200"
              @click="removeImage"
            >
              Batalkan
            </button>
          </div>

          <p v-if="isEdit && !image" class="mt-2 text-xs text-gray-500 dark:text-[#91AA98]">
            Biarkan jika tidak ingin mengganti foto.
          </p>
          <p v-if="imageError" class="mt-2 text-xs text-red-600">
            {{ imageError }}
          </p>
          <p v-if="errors.image" class="mt-2 text-xs text-red-600">
            {{ errors.image[0] }}
          </p>
        </div>
      </div>

      <!-- FOOTER ACTIONS -->
      <div
        class="flex items-center justify-between gap-3 border-t border-gray-100 dark:border-[#1B3826] bg-gray-50/70 px-6 py-4"
      >
        <p class="hidden text-xs text-gray-500 dark:text-[#91AA98] sm:block">
          <span class="text-red-500">*</span> Wajib diisi
        </p>
        <div class="ml-auto flex gap-2">
          <RouterLink
            :to="{ name: 'categories.index' }"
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
                  : "Simpan kategori"
            }}
          </button>
        </div>
      </div>
    </form>
  </div>
</template>
