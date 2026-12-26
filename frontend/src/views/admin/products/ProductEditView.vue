<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { fetchProduct, updateProduct } from "../../../api/products";
import { fetchCategories } from "../../../api/categories";

const router = useRouter();
const route = useRoute();

const productId = route.params.id;
const isFetching = ref(false);

const categories = ref([]);
const categoryLoadError = ref("");

const form = reactive({
  category_id: "",
  code: "",
  name: "",
  price: "",
  stock: "0",
  minimum_stock: "5",
  expired_date: "",
  supplier_name: "",
});

const image = ref(null);
const imagePreview = ref("");

function selectImage(event) {
  const file = event.target.files?.[0];
  if (!file) return;

  image.value = file;
  imagePreview.value = URL.createObjectURL(file);
}

const errors = ref({});
const errorMessage = ref("");
const isLoading = ref(false);

// `full: true` membuat field memenuhi satu baris penuh di layar lebar
const fields = [
  {
    key: "code",
    label: "Kode Produk",
    type: "text",
    placeholder: "PRD-001",
    required: true,
  },
  {
    key: "name",
    label: "Nama Produk",
    type: "text",
    placeholder: "Nama produk",
    required: true,
  },
  {
    key: "price",
    label: "Harga",
    type: "number",
    placeholder: "0",
    required: true,
    prefix: "Rp",
  },
  {
    key: "stock",
    label: "Stok Tersedia",
    type: "number",
    placeholder: "0",
    required: true,
    hint: "Jumlah barang yang tersedia saat ini.",
  },
  {
    key: "minimum_stock",
    label: "Batas Minimum Stok",
    type: "number",
    placeholder: "5",
    required: true,
    hint: "Peringatan muncul saat stok sama dengan atau di bawah angka ini.",
  },
  {
    key: "expired_date",
    label: "Tanggal Kedaluwarsa",
    type: "date",
    required: false,
    hint: "Kosongkan jika produk tidak memiliki masa kedaluwarsa.",
  },
  {
    key: "supplier_name",
    label: "Nama Supplier",
    type: "text",
    placeholder: "Nama supplier",
    required: true,
    full: true,
  },
];

function inputClass(hasError) {
  return [
    "block w-full rounded-lg border bg-white dark:bg-[#0B1B12] px-3 py-2 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2",
    hasError
      ? "border-red-300 focus:border-red-500 focus:ring-red-100"
      : "border-slate-300 focus:border-indigo-500 focus:ring-indigo-100",
  ];
}

async function loadCategories() {
  try {
    categories.value = await fetchCategories();
  } catch (error) {
    categoryLoadError.value = error.message || "Kategori gagal dimuat.";
  }
}

async function loadProduct() {
  isFetching.value = true;
  errorMessage.value = "";

  try {
    const product = await fetchProduct(productId);

    Object.keys(form).forEach((key) => {
      form[key] = product[key] ?? "";
    });

    imagePreview.value = product.image_url || "";
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    isFetching.value = false;
  }
}

onMounted(() => {
  loadCategories();
  loadProduct();
});

async function submit() {
  isLoading.value = true;
  errors.value = {};
  errorMessage.value = "";
  try {
    const payload = new FormData();

    Object.entries({
      ...form,
      expired_date: form.expired_date || "",
    }).forEach(([key, value]) => payload.append(key, value));

    if (image.value) payload.append("image", image.value);

    await updateProduct(productId, payload);

    router.push({ name: "products.index" });
  } catch (error) {
    errors.value = error.errors ?? {};
    errorMessage.value = error.message;
  } finally {
    isLoading.value = false;
  }
}
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div class="mb-6 flex items-start justify-between gap-4">
      <div>
        <nav class="mb-2 text-sm text-slate-500 dark:text-[#91AA98]" aria-label="Breadcrumb">
          <RouterLink
            :to="{ name: 'products.index' }"
            class="hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors duration-200"
          >
            Produk
          </RouterLink>
          <span class="mx-1.5 text-slate-300">/</span>
          <span class="text-slate-700 dark:text-[#D1E3D5]">Ubah</span>
        </nav>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
          Ubah Produk
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Perbarui data produk di bawah ini.
        </p>
      </div>
      <RouterLink
        :to="{ name: 'products.index' }"
        class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
      >
        <svg
          class="h-4 w-4"
          viewBox="0 0 20 20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <path d="M12.5 4.5 7 10l5.5 5.5" />
        </svg>
        Kembali
      </RouterLink>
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

    <!-- Loading skeleton -->
    <div
      v-if="isFetching"
      class="animate-pulse space-y-5 rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-6 shadow-sm"
      aria-busy="true"
      aria-label="Memuat data produk"
    >
      <div class="h-5 w-40 rounded bg-slate-200"></div>
      <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div v-for="n in 4" :key="n" class="h-10 rounded-lg bg-slate-200"></div>
        <div class="h-10 rounded-lg bg-slate-200 md:col-span-2"></div>
      </div>
      <div class="h-40 w-40 rounded-xl bg-slate-200"></div>
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
      @submit.prevent="submit"
    >
      <!-- Informasi produk -->
      <section class="p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">Informasi produk</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Data utama yang tampil di daftar produk.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
          <div
            v-for="field in fields"
            :key="field.key"
            :class="field.full ? 'md:col-span-2' : ''"
          >
            <label
              :for="field.key"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              {{ field.label }}
              <span v-if="field.required" class="text-red-500">*</span>
            </label>

            <div class="relative">
              <span
                v-if="field.prefix"
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-slate-500 dark:text-[#91AA98]"
              >
                {{ field.prefix }}
              </span>
              <input
                :id="field.key"
                v-model="form[field.key]"
                :type="field.type"
                :placeholder="field.placeholder"
                :required="field.required"
                :min="field.type === 'number' ? 0 : undefined"
                :step="field.type === 'number' ? (field.key === 'price' ? '0.01' : '1') : undefined"
                :class="[
                  inputClass(errors[field.key]),
                  field.prefix ? 'pl-9' : '',
                ]"
              />
            </div>

            <p v-if="errors[field.key]" class="mt-1.5 text-xs text-red-600">
              {{ errors[field.key][0] }}
            </p>
            <p v-else-if="field.hint" class="mt-1.5 text-xs text-slate-500 dark:text-[#91AA98]">
              {{ field.hint }}
            </p>
          </div>

          <div class="md:col-span-2">
            <label
              for="category_id"
              class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
            >
              Kategori Produk
            </label>
            <select
              id="category_id"
              v-model="form.category_id"
              :class="inputClass(errors.category_id)"
            >
              <option value="">Pilih kategori</option>
              <option
                v-for="category in categories"
                :key="category.id"
                :value="String(category.id)"
              >
                {{ category.name }}
              </option>
            </select>
            <p v-if="categoryLoadError" class="mt-1.5 text-xs text-red-600">
              {{ categoryLoadError }}
            </p>
            <p v-if="errors.category_id" class="mt-1.5 text-xs text-red-600">
              {{ errors.category_id[0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- Foto produk -->
      <section class="border-t border-slate-200 dark:border-[#244632] p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">Foto produk</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          JPG, PNG, atau WEBP. Maksimal 2 MB. Pilih foto baru hanya jika ingin
          mengganti foto saat ini.
        </p>

        <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-center">
          <div
            class="flex h-40 w-40 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 dark:bg-[#10251A] text-slate-400"
          >
            <img
              v-if="imagePreview"
              :src="imagePreview"
              alt="Preview foto produk"
              class="h-full w-full object-cover"
            />
            <svg
              v-else
              class="h-10 w-10"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.4"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <rect x="3" y="4" width="18" height="16" rx="2" />
              <circle cx="9" cy="10" r="1.5" />
              <path d="m21 16-5-5-9 9" />
            </svg>
          </div>

          <div>
            <label
              for="image"
              class="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus-within:ring-2 focus-within:ring-indigo-500 focus-within:ring-offset-2"
            >
              {{ imagePreview ? "Ganti foto" : "Pilih foto" }}
              <input
                id="image"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                @change="selectImage"
              />
            </label>
            <p
              v-if="image"
              class="mt-2 max-w-xs truncate text-xs text-slate-500 dark:text-[#91AA98]"
            >
              {{ image.name }}
            </p>
            <p v-if="errors.image" class="mt-2 text-xs text-red-600">
              {{ errors.image[0] }}
            </p>
          </div>
        </div>
      </section>

      <!-- Actions -->
      <div
        class="flex justify-end gap-3 border-t border-slate-200 dark:border-[#244632] bg-slate-50 dark:bg-[#10251A] px-6 py-4"
      >
        <RouterLink
          :to="{ name: 'products.index' }"
          class="rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-4 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322]"
        >
          Batal
        </RouterLink>
        <button
          type="submit"
          class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="isLoading"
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
          {{ isLoading ? "Menyimpan..." : "Simpan" }}
        </button>
      </div>
    </form>
  </div>
</template>
