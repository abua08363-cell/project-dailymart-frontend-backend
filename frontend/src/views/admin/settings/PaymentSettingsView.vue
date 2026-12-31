<script setup>
import { onMounted, onBeforeUnmount, ref } from "vue";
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

onMounted(loadSettings);

onBeforeUnmount(() => {
  if (qrisPreview.value.startsWith("blob:")) {
    URL.revokeObjectURL(qrisPreview.value);
  }
});
</script>

<template>
  <div class="flex min-h-full w-full min-w-0 max-w-full flex-col">
    <!-- Header -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1
          class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]"
        >
          Pengaturan Pembayaran
        </h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
          Atur metode pembayaran yang tersedia untuk pelanggan DailyMart.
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
