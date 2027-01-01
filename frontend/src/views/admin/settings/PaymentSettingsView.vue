<script setup>
import { onMounted, onBeforeUnmount, ref, reactive, computed } from "vue";
import client from "../../../api/client";

const loading = ref(true);
const saving = ref(false);
const errorMessage = ref("");
const successMessage = ref("");
const qrisImage = ref(null);
const qrisPreview = ref("");

const form = ref({
  qris_enabled: true,
  bank_transfer_enabled: true,
  cod_enabled: true,
  bank_accounts: [
    { bank: "BCA", account_name: "", account_number: "" },
    { bank: "BRI", account_name: "", account_number: "" },
    { bank: "BNI", account_name: "", account_number: "" },
    { bank: "Mandiri", account_name: "", account_number: "" },
  ],
});

async function loadSettings() {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await client.get("/payment-settings");
    const data = response.data.data;

    form.value.qris_enabled = data.qris_enabled;
    form.value.bank_transfer_enabled = data.bank_transfer_enabled;
    form.value.cod_enabled = data.cod_enabled;

    const savedAccounts = data.bank_accounts || [];

    form.value.bank_accounts = ["BCA", "BRI", "BNI", "Mandiri"].map((bank) => {
      const account = savedAccounts.find((item) => item.bank === bank);

      return {
        bank,
        account_name: account?.account_name || "",
        account_number: account?.account_number || "",
      };
    });

    qrisPreview.value = data.qris_image_url || "";
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Pengaturan pembayaran gagal dimuat.";
  } finally {
    loading.value = false;
  }
}

function handleImageChange(event) {
  const file = event.target.files?.[0] || null;

  if (qrisPreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(qrisPreview.value);
  }

  qrisImage.value = file;
  qrisPreview.value = file ? URL.createObjectURL(file) : qrisPreview.value;
}

async function saveSettings() {
  errorMessage.value = "";
  successMessage.value = "";

  const accounts = form.value.bank_accounts.filter(
    (item) => item.account_name.trim() || item.account_number.trim(),
  );

  const incomplete = accounts.some(
    (item) => !item.account_name.trim() || !item.account_number.trim(),
  );

  if (incomplete) {
    errorMessage.value = "Nama pemilik dan nomor rekening harus diisi lengkap.";
    return;
  }

  if (form.value.qris_enabled && !qrisPreview.value) {
    errorMessage.value =
      "Upload gambar QRIS terlebih dahulu sebelum mengaktifkan QRIS.";
    return;
  }

  if (form.value.bank_transfer_enabled && accounts.length === 0) {
    errorMessage.value =
      "Isi minimal satu rekening sebelum mengaktifkan transfer bank.";
    return;
  }

  const payload = new FormData();
  payload.append("_method", "PUT");
  payload.append("qris_enabled", form.value.qris_enabled ? "1" : "0");
  payload.append(
    "bank_transfer_enabled",
    form.value.bank_transfer_enabled ? "1" : "0",
  );
  payload.append("cod_enabled", form.value.cod_enabled ? "1" : "0");

  accounts.forEach((account, index) => {
    payload.append(`bank_accounts[${index}][bank]`, account.bank);
    payload.append(
      `bank_accounts[${index}][account_name]`,
      account.account_name.trim(),
    );
    payload.append(
      `bank_accounts[${index}][account_number]`,
      account.account_number.trim(),
    );
  });

  if (qrisImage.value) {
    payload.append("qris_image", qrisImage.value);
  }

  saving.value = true;

  try {
    const response = await client.post("/admin/payment-settings", payload);
    const data = response.data.data;

    if (qrisPreview.value.startsWith("blob:")) {
      URL.revokeObjectURL(qrisPreview.value);
    }

    qrisPreview.value = data.qris_image_url || "";
    qrisImage.value = null;
    successMessage.value = response.data.message;

    await loadSettings();
  } catch (error) {
    const errors = error.response?.data?.errors || {};

    errorMessage.value =
      Object.values(errors).flat().join(" ") ||
      error.response?.data?.message ||
      "Pengaturan gagal disimpan.";
  } finally {
    saving.value = false;
  }
}

const emptyForm = () => ({
  site_name: "DailyMart",
  tagline: "",
  description: "",
  address: "",
  phone: "",
  whatsapp: "",
  email: "",
  facebook_url: "",
  instagram_url: "",
  x_url: "",
  pinterest_url: "",
  opening_days: "Senin - Minggu",
  opening_time: "08:00",
  closing_time: "22:00",
  is_open: true,
  footer_text: "",
});

const websiteForm = reactive(emptyForm());
const websiteLoading = ref(true);
const websiteSaving = ref(false);
const websiteError = ref("");
const websiteMessage = ref("");
const selectedLogo = ref(null);
const existingLogo = ref("");
const objectUrl = ref("");

const logoPreview = computed(() => objectUrl.value || existingLogo.value);

function chooseLogo(event) {
  const file = event.target.files?.[0] || null;
  if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
  objectUrl.value = file ? URL.createObjectURL(file) : "";
  selectedLogo.value = file;
}

async function loadWebsiteSettings() {
  websiteLoading.value = true;
  websiteError.value = "";
  try {
    const response = await client.get("/website-settings");
    const data = response.data.data || {};
    Object.assign(websiteForm, emptyForm(), data);

    websiteForm.opening_time = String(data.opening_time || "08:00").slice(0, 5);
    websiteForm.closing_time = String(data.closing_time || "22:00").slice(0, 5);

    existingLogo.value = data.logo_url || "";
  } catch (e) {
    websiteError.value = e.response?.data?.websiteMessage || "Pengaturan website gagal dimuat.";
  } finally {
    websiteLoading.value = false;
  }
}

async function saveWebsiteSettings() {
  websiteSaving.value = true;
  websiteError.value = "";
  websiteMessage.value = "";
  try {
    const payload = new FormData();
    Object.entries(websiteForm).forEach(([key, value]) => {
      if (key === "is_open") {
        payload.append(key, value ? "1" : "0");
      } else if (key === "opening_time" || key === "closing_time") {
        payload.append(key, String(value || "").slice(0, 5));
      } else {
        payload.append(key, value === null ? "" : String(value));
      }
    });
    if (selectedLogo.value) payload.append("logo", selectedLogo.value);

    // Laravel membaca multipart melalui POST dengan method spoofing.
    payload.append("_method", "PUT");

    const response = await client.post("/admin/website-settings", payload, {
      headers: { "Content-Type": "multipart/form-data" },
    });
    const data = response.data.data || {};
    existingLogo.value = data.logo_url || existingLogo.value;
    selectedLogo.value = null;
    if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
    objectUrl.value = "";
    websiteMessage.value = response.data.websiteMessage || "Pengaturan berhasil disimpan.";
  } catch (e) {
    websiteError.value = e.response?.data?.websiteMessage
      || Object.values(e.response?.data?.errors || {}).flat()[0]
      || "Pengaturan website gagal disimpan.";
  } finally {
    websiteSaving.value = false;
  }
}



onMounted(() => {
  loadSettings();
  loadWebsiteSettings();
});

onBeforeUnmount(() => {
  if (qrisPreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(qrisPreview.value);
  }
  if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
});
</script>

<template>
  <div class="settings-page flex min-h-full w-full min-w-0 max-w-full flex-col">
    <!-- Header -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1
          class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          Pengaturan Web
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Kelola identitas website, informasi toko, dan metode pembayaran DailyMart.
        </p>
      </div>

      <button
        type="button"
        :disabled="loading || saving"
        @click="loadSettings"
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
    </div>

    <!-- Area konten -->
    <div class="w-full min-w-0 max-w-full flex-1">
      <!-- Loading -->
      <div v-if="loading" class="animate-pulse space-y-4">
        <div
          v-for="n in 3"
          :key="n"
          class="h-24 rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12]"
        ></div>
      </div>

      <template v-else>
        <!-- Error -->
        <div
          v-if="errorMessage"
          role="alert"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
        >
          {{ errorMessage }}
        </div>

        <!-- Success -->
        <div
          v-if="successMessage"
          role="status"
          class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
          {{ successMessage }}
        </div>

        <form class="w-full min-w-0 space-y-4" @submit.prevent="saveSettings">
          <!-- PENGATURAN WEBSITE -->
          <div class="mb-2">
            <h2 class="text-lg font-bold text-slate-900 dark:text-[#F0F7F1]">
              Pengaturan Website
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
              Identitas, kontak, media sosial, dan operasional toko.
            </p>
          </div>

      <section class="setting-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <h2 class="setting-title">Identitas Website</h2>
        <div class="grid gap-4">
          
<label class="block">
  <span class="setting-label">Nama toko</span>
  <input
    type="text"
    v-model="websiteForm.site_name"
    required
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Tagline</span>
  <input
    type="text"
    v-model="websiteForm.tagline"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Deskripsi toko</span>
  <textarea
    v-model="websiteForm.description"
    rows="3"
    class="setting-input resize-y"
  ></textarea>
</label>
          <div>
            <label class="setting-label">Logo website</label>
            <div class="mt-2 flex flex-wrap items-center gap-4">
              <img
                v-if="logoPreview"
                :src="logoPreview"
                alt="Preview logo website"
                class="h-20 w-20 rounded-2xl border border-slate-200 object-cover dark:border-[#294333]"
              />
              <div v-else class="flex h-20 w-20 items-center justify-center rounded-2xl bg-slate-100 text-xs text-slate-400 dark:bg-[#14291D]">
                Belum ada logo
              </div>
              <input type="file" accept="image/jpeg,image/png,image/webp" @change="chooseLogo" class="min-w-0 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-emerald-800 dark:file:bg-[#1c3b29] dark:file:text-emerald-200" />
            </div>
            <p class="mt-1 text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
          </div>
        </div>
      </section>

      <section class="setting-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <h2 class="setting-title">Informasi Kontak</h2>
        <div class="grid gap-4">
          
<label class="block">
  <span class="setting-label">Alamat toko</span>
  <textarea
    v-model="websiteForm.address"
    rows="3"
    class="setting-input resize-y"
  ></textarea>
</label>
          
<label class="block">
  <span class="setting-label">Nomor telepon</span>
  <input
    type="text"
    v-model="websiteForm.phone"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Nomor WhatsApp</span>
  <input
    type="text"
    v-model="websiteForm.whatsapp"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Email</span>
  <input
    type="email"
    v-model="websiteForm.email"
    
    placeholder=""
    class="setting-input"
  />
</label>
        </div>
      </section>

      <section class="setting-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <h2 class="setting-title">Media Sosial</h2>
        <div class="grid gap-4">
          
<label class="block">
  <span class="setting-label">Facebook URL</span>
  <input
    type="url"
    v-model="websiteForm.facebook_url"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Instagram URL</span>
  <input
    type="url"
    v-model="websiteForm.instagram_url"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">X URL</span>
  <input
    type="url"
    v-model="websiteForm.x_url"
    
    placeholder=""
    class="setting-input"
  />
</label>
          
<label class="block">
  <span class="setting-label">Pinterest URL</span>
  <input
    type="url"
    v-model="websiteForm.pinterest_url"
    
    placeholder=""
    class="setting-input"
  />
</label>
        </div>
      </section>

      <section class="setting-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <h2 class="setting-title">Jam Operasional</h2>
        <div class="grid gap-4">
          
<label class="block">
  <span class="setting-label">Hari operasional</span>
  <input
    type="text"
    v-model="websiteForm.opening_days"
    
    placeholder="Senin - Minggu"
    class="setting-input"
  />
</label>
          <div class="grid grid-cols-2 gap-3">
            
<label class="block">
  <span class="setting-label">Jam buka</span>
  <input
    type="time"
    v-model="websiteForm.opening_time"
    
    placeholder=""
    class="setting-input"
  />
</label>
            
<label class="block">
  <span class="setting-label">Jam tutup</span>
  <input
    type="time"
    v-model="websiteForm.closing_time"
    
    placeholder=""
    class="setting-input"
  />
</label>
          </div>
          <label class="flex items-center gap-3 rounded-xl bg-slate-50 p-3 text-sm font-medium text-slate-700 dark:bg-[#14291D] dark:text-[#D8E8DB]">
            <input v-model="websiteForm.is_open" type="checkbox" class="h-4 w-4 accent-emerald-700" />
            Toko sedang beroperasi
          </label>
        </div>
      </section>

      <section class="setting-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
        <h2 class="setting-title">Informasi Footer</h2>
        
<label class="block">
  <span class="setting-label">Teks tambahan footer</span>
  <textarea
    v-model="websiteForm.footer_text"
    rows="3"
    class="setting-input resize-y"
  ></textarea>
</label>
      </section>

      
          <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 class="font-semibold text-slate-900 dark:text-[#F0F7F1]">Simpan Pengaturan Website</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  Simpan identitas, kontak, media sosial, operasional, dan footer toko.
                </p>
              </div>
              <button
                type="button"
                :disabled="websiteLoading || websiteSaving"
                @click="saveWebsiteSettings"
                class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50"
              >
                {{ websiteSaving ? "Menyimpan..." : "Simpan Pengaturan Website" }}
              </button>
            </div>
            <p v-if="websiteMessage" role="status" class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">
              {{ websiteMessage }}
            </p>
            <p v-if="websiteError" role="alert" class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">
              {{ websiteError }}
            </p>
          </section>

          <div class="mb-2 border-t border-slate-200 pt-5 dark:border-[#244632]">
            <h2 class="text-lg font-bold text-slate-900 dark:text-[#F0F7F1]">
              Pengaturan Pembayaran
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
              Atur QRIS, transfer bank, dan pembayaran di tempat.
            </p>
          </div>

          <!-- QRIS -->
          <section
            class="overflow-hidden rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-[#244632] px-5 py-4"
            >
              <div>
                <h2 class="font-semibold text-slate-900 dark:text-[#F0F7F1]">
                  QRIS
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  Upload gambar QRIS resmi milik toko.
                </p>
              </div>

              <button
                type="button"
                role="switch"
                :aria-checked="form.qris_enabled"
                @click="form.qris_enabled = !form.qris_enabled"
                class="inline-flex cursor-pointer items-center gap-2 focus:outline-none"
              >
                <span
                  class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200"
                  :class="form.qris_enabled ? 'bg-emerald-700' : 'bg-slate-300'"
                >
                  <span
                    class="inline-block h-5 w-5 translate-y-0.5 rounded-full bg-white shadow transition-transform duration-200"
                    :class="
                      form.qris_enabled ? 'translate-x-5' : 'translate-x-0.5'
                    "
                  />
                </span>
                <span
                  class="text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  {{ form.qris_enabled ? "Aktif" : "Nonaktif" }}
                </span>
              </button>
            </div>

            <div
              class="flex min-w-0 flex-col gap-5 p-5 sm:flex-row sm:items-center"
            >
              <div
                class="flex h-40 w-40 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 dark:bg-[#10251A]"
              >
                <img
                  v-if="qrisPreview"
                  :src="qrisPreview"
                  alt="Preview QRIS toko"
                  class="h-full w-full object-contain p-2"
                />
                <span v-else class="text-sm text-slate-400"
                  >Belum ada QRIS</span
                >
              </div>

              <div class="min-w-0">
                <p
                  class="text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  Gambar QRIS
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  {{
                    qrisPreview
                      ? "Pilih gambar baru untuk mengganti QRIS."
                      : "Upload gambar QRIS toko."
                  }}
                </p>

                <label
                  for="qris_image"
                  class="mt-3 inline-flex cursor-pointer items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] transition hover:bg-emerald-50 dark:hover:bg-[#153322]"
                >
                  {{ qrisPreview ? "Ganti gambar" : "Pilih gambar" }}
                  <input
                    id="qris_image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    @change="handleImageChange"
                  />
                </label>

                <p
                  v-if="qrisImage"
                  class="mt-2 text-xs text-slate-500 dark:text-[#91AA98]"
                >
                  {{ qrisImage.name }}
                </p>
                <p class="mt-2 text-xs text-slate-500 dark:text-[#91AA98]">
                  JPG, PNG, WEBP. Maksimal 2 MB.
                </p>
              </div>
            </div>
          </section>

          <!-- Transfer Bank -->
          <section
            class="overflow-hidden rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] shadow-sm"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 dark:border-[#244632] px-5 py-4"
            >
              <div>
                <h2 class="font-semibold text-slate-900 dark:text-[#F0F7F1]">
                  Transfer Bank
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  Atur rekening resmi toko.
                </p>
              </div>

              <button
                type="button"
                role="switch"
                :aria-checked="form.bank_transfer_enabled"
                @click="
                  form.bank_transfer_enabled = !form.bank_transfer_enabled
                "
                class="inline-flex cursor-pointer items-center gap-2 focus:outline-none"
              >
                <span
                  class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200"
                  :class="
                    form.bank_transfer_enabled
                      ? 'bg-emerald-700'
                      : 'bg-slate-300'
                  "
                >
                  <span
                    class="inline-block h-5 w-5 translate-y-0.5 rounded-full bg-white shadow transition-transform duration-200"
                    :class="
                      form.bank_transfer_enabled
                        ? 'translate-x-5'
                        : 'translate-x-0.5'
                    "
                  />
                </span>
                <span
                  class="text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  {{ form.bank_transfer_enabled ? "Aktif" : "Nonaktif" }}
                </span>
              </button>
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-3 p-5 md:grid-cols-2">
              <div
                v-for="account in form.bank_accounts"
                :key="account.bank"
                class="min-w-0 rounded-lg border border-slate-200 dark:border-[#244632] bg-slate-50/50 p-4"
              >
                <div class="mb-3 flex items-center gap-2">
                  <span
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-xs font-semibold text-emerald-800"
                  >
                    {{ account.bank.slice(0, 3).toUpperCase() }}
                  </span>
                  <h3
                    class="text-sm font-semibold text-slate-900 dark:text-[#F0F7F1]"
                  >
                    Bank {{ account.bank }}
                  </h3>
                </div>

                <label
                  :for="`name-${account.bank}`"
                  class="mb-1 block text-xs font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  Nama pemilik rekening
                </label>
                <input
                  :id="`name-${account.bank}`"
                  v-model="account.account_name"
                  type="text"
                  maxlength="100"
                  placeholder="Nama pemilik rekening"
                  class="mb-3 block w-full min-w-0 rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-2 text-sm text-slate-900 dark:text-[#F0F7F1] outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                />

                <label
                  :for="`number-${account.bank}`"
                  class="mb-1 block text-xs font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  Nomor rekening
                </label>
                <input
                  :id="`number-${account.bank}`"
                  v-model="account.account_number"
                  type="text"
                  inputmode="numeric"
                  maxlength="40"
                  placeholder="Nomor rekening"
                  class="block w-full min-w-0 rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3 py-2 font-mono text-sm text-slate-900 dark:text-[#F0F7F1] outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                />
              </div>
            </div>
          </section>

          <!-- COD -->
          <section
            class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] px-5 py-4 shadow-sm"
          >
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 class="font-semibold text-slate-900 dark:text-[#F0F7F1]">
                  COD (Bayar di Tempat)
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-[#91AA98]">
                  Pelanggan membayar saat pesanan diterima.
                </p>
              </div>

              <button
                type="button"
                role="switch"
                :aria-checked="form.cod_enabled"
                @click="form.cod_enabled = !form.cod_enabled"
                class="inline-flex cursor-pointer items-center gap-2 focus:outline-none"
              >
                <span
                  class="relative inline-flex h-6 w-11 shrink-0 rounded-full transition-colors duration-200"
                  :class="form.cod_enabled ? 'bg-emerald-700' : 'bg-slate-300'"
                >
                  <span
                    class="inline-block h-5 w-5 translate-y-0.5 rounded-full bg-white shadow transition-transform duration-200"
                    :class="
                      form.cod_enabled ? 'translate-x-5' : 'translate-x-0.5'
                    "
                  />
                </span>
                <span
                  class="text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  {{ form.cod_enabled ? "Aktif" : "Nonaktif" }}
                </span>
              </button>
            </div>
          </section>

          <!-- Tombol -->
          <div class="flex justify-end pb-2">
            <button
              type="submit"
              :disabled="saving"
              class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {{ saving ? "Menyimpan..." : "Simpan pengaturan" }}
            </button>
          </div>
        </form>
      </template>
    </div>
  </div>
</template>


<style scoped>
@reference "../../../style.css";

.setting-card {
  @apply rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-[#294333] dark:bg-[#0d2118] sm:p-6;
}
.setting-title {
  @apply mb-5 flex items-center gap-3 text-base font-bold text-slate-900 dark:text-[#F0F7F1];
}
.setting-title::before {
  content: "";
  width: 4px;
  height: 20px;
  border-radius: 99px;
  background: linear-gradient(#10b981, #d9b45b);
  transition: height 0.35s;
}
.setting-card:hover .setting-title::before { height: 28px; }
.setting-label {
  @apply mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#C8D9CC];
}
.setting-input {
  @apply w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-600/10 dark:border-[#34513D] dark:bg-[#10251A] dark:text-[#F0F7F1];
}
.setting-input:hover { border-color: #6ee7b7; }

/* Judul halaman */
h1::after {
  content: "";
  display: block;
  width: 56px;
  height: 3px;
  margin-top: 4px;
  border-radius: 99px;
  background: linear-gradient(90deg, #10b981, #d9b45b);
  animation: grow 1s 0.2s cubic-bezier(0.22, 1, 0.36, 1) backwards;
  transform-origin: left;
}

/* Kartu masuk berurutan dan terangkat halus */
form > * {
  animation: rise 0.6s cubic-bezier(0.22, 1, 0.36, 1) backwards;
}
form > :nth-child(2) { animation-delay: 0.07s; }
form > :nth-child(3) { animation-delay: 0.14s; }
form > :nth-child(4) { animation-delay: 0.21s; }
form > :nth-child(5) { animation-delay: 0.28s; }
form > :nth-child(n + 6) { animation-delay: 0.35s; }
form > section { transition: box-shadow 0.4s, border-color 0.4s; }
form > section:hover,
form > section:focus-within {
  border-color: rgb(16 185 129 / 45%);
  box-shadow: 0 18px 36px -22px rgb(6 95 70 / 45%);
}

/* Kartu rekening bank (termasuk mode gelap) */
form .grid > div.rounded-lg {
  @apply transition dark:bg-[#10251A];
}
form .grid > div.rounded-lg:hover { transform: translateY(-3px); }

/* Sakelar */
[role="switch"] > span:first-child > span { transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
[role="switch"][aria-checked="true"] > span:first-child { box-shadow: 0 0 0 4px rgb(16 185 129 / 18%); }
[role="switch"]:focus-visible { outline: 2px solid #10b981; outline-offset: 3px; }

/* Gambar QRIS dan logo */
img { animation: zoom 0.5s backwards; transition: transform 0.4s; }
img:hover { transform: scale(1.05); }

/* Tombol simpan dengan kilau */
button.bg-emerald-700 {
  position: relative;
  overflow: hidden;
  background-image: linear-gradient(110deg, #047857, #065f46);
  transition: transform 0.3s, box-shadow 0.3s, opacity 0.3s;
}
button.bg-emerald-700::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(110deg, transparent 30%, rgb(241 213 133 / 40%) 50%, transparent 70%);
  transform: translateX(-100%);
  transition: transform 0.7s;
}
button.bg-emerald-700:not(:disabled):hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 22px rgb(4 120 87 / 35%);
}
button.bg-emerald-700:not(:disabled):hover::after { transform: translateX(100%); }

[role="status"],
[role="alert"] { animation: rise 0.4s backwards; }

@keyframes rise { from { opacity: 0; transform: translateY(16px); } }
@keyframes grow { from { transform: scaleX(0); } }
@keyframes zoom { from { opacity: 0; transform: scale(0.85); } }

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
}
</style>
