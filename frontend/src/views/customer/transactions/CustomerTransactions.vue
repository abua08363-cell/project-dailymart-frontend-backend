<script setup>
import { onMounted, ref } from "vue";
import client from "../../../api/client";
import {
  lookupCustomerOrder,
  uploadCustomerPaymentProof,
} from "../../../api/orders";

const props = defineProps({
  orderNumber: { type: String, required: true },
  customerPhone: { type: String, required: true },
});

const emit = defineEmits(["close"]);
const order = ref(null);
const paymentSettings = ref(null);
const selectedProof = ref(null);
const proofInput = ref(null);
const loading = ref(false);
const uploadLoading = ref(false);
const errorMessage = ref("");
const uploadMessage = ref("");
const paymentInfoError = ref("");

const formatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

function formatPrice(value) {
  return formatter.format(Number(value || 0));
}

function formatDate(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID", {
    dateStyle: "long",
    timeStyle: "short",
  });
}

const orderStatusLabels = {
  pending: "Menunggu",
  processing: "Diproses",
  shipped: "Dikirim",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};

const paymentStatusLabels = {
  unpaid: "Belum Dibayar",
  pending_verification: "Menunggu Verifikasi Admin",
  paid: "Lunas",
  rejected: "Pembayaran Ditolak",
  cod_due: "Bayar Saat Barang Diterima",
  refunded: "Dikembalikan",
};

const paymentMethodLabels = {
  qris: "QRIS",
  bank_transfer: "Transfer Bank",
  cod: "COD (Bayar di Tempat)",
};

async function searchOrder() {
  errorMessage.value = "";
  uploadMessage.value = "";
  paymentInfoError.value = "";
  order.value = null;
  paymentSettings.value = null;
  selectedProof.value = null;

  loading.value = true;

  try {
    const result = await lookupCustomerOrder({
      order_number: props.orderNumber,
      customer_phone: props.customerPhone,
    });

    order.value = result.data;

    if (order.value.payment_method === "qris") {
      try {
        const settings = await client.get("/payment-settings");
        paymentSettings.value = settings.data.data;
      } catch {
        paymentInfoError.value = "Informasi QRIS gagal dimuat.";
      }
    }
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message ||
      "Terjadi kesalahan. Silakan coba kembali.";
  } finally {
    loading.value = false;
  }
}

function handleProofChange(event) {
  uploadMessage.value = "";
  errorMessage.value = "";

  const file = event.target.files?.[0];
  if (!file) {
    selectedProof.value = null;
    return;
  }

  const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

  if (!allowedTypes.includes(file.type)) {
    errorMessage.value = "Format bukti harus JPG, PNG, atau WEBP.";
    selectedProof.value = null;
    event.target.value = "";
    return;
  }

  if (file.size > 4 * 1024 * 1024) {
    errorMessage.value = "Ukuran bukti pembayaran maksimal 4 MB.";
    selectedProof.value = null;
    event.target.value = "";
    return;
  }

  selectedProof.value = file;
}

async function submitPaymentProof() {
  if (!selectedProof.value || !order.value) {
    errorMessage.value = "Pilih gambar bukti pembayaran terlebih dahulu.";
    return;
  }

  errorMessage.value = "";
  uploadMessage.value = "";
  uploadLoading.value = true;

  try {
    const formData = new FormData();
    formData.append("order_number", order.value.order_number);
    formData.append("customer_phone", props.customerPhone);
    formData.append("payment_proof", selectedProof.value);

    const result = await uploadCustomerPaymentProof(formData);

    order.value = result.data;
    uploadMessage.value =
      result.message || "Bukti pembayaran berhasil dikirim.";

    selectedProof.value = null;

    if (proofInput.value) {
      proofInput.value.value = "";
    }
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message ||
      error.response?.data?.errors?.payment_proof?.[0] ||
      "Bukti pembayaran gagal dikirim. Silakan coba kembali.";
  } finally {
    uploadLoading.value = false;
  }
}

onMounted(() => {
  searchOrder();
});
</script>

<template>
  <div
    class="fixed inset-0 z-[80] flex items-center justify-center bg-black/70 p-2 backdrop-blur-sm sm:p-5"
  >
    <div
      class="flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl border border-gray-200 bg-[#f7f9f5] text-gray-900 shadow-2xl dark:border-[#244632] dark:bg-[#08140D] dark:text-[#F0F7F1]"
    >
      <!-- HEADER -->
      <header
        class="relative flex shrink-0 items-center justify-between overflow-hidden bg-[#123d28] px-5 py-4 text-white dark:border-b dark:border-[#244632] dark:bg-[#0E2418] sm:px-7"
      >
        <div
          class="absolute -right-10 -top-16 h-40 w-40 rounded-full bg-white/[0.05]"
        ></div>
        <div
          class="absolute -right-2 -bottom-20 h-36 w-36 rounded-full bg-emerald-300/[0.07]"
        ></div>

        <div class="relative flex items-center gap-3">
          <div
            class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/15 bg-white/10"
          >
            <svg
              class="h-5 w-5"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
            >
              <path
                d="M3 3h2l2.4 11.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H5"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
              <circle cx="10" cy="20" r="1" />
              <circle cx="18" cy="20" r="1" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-extrabold tracking-tight sm:text-lg">
              Detail Transaksi
            </h2>
            <p
              class="mt-0.5 text-[11px] text-emerald-100/75 dark:text-[#91AA98]"
            >
              Terima kasih telah berbelanja di DailyMart
            </p>
          </div>
        </div>

        <button
          type="button"
          aria-label="Tutup detail transaksi"
          class="relative flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-xl text-white transition hover:bg-white/20"
          @click="emit('close')"
        >
          ×
        </button>
      </header>

      <!-- CONTENT -->
      <main class="min-h-0 flex-1 overflow-y-auto px-3 py-4 sm:px-6 sm:py-6">
        <!-- LOADING -->
        <div
          v-if="loading"
          class="flex flex-col items-center justify-center rounded-2xl border border-gray-200 bg-white px-5 py-16 text-center shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
        >
          <div
            class="h-10 w-10 animate-spin rounded-full border-4 border-emerald-100 border-t-[#17613b] dark:border-[#1B3826] dark:border-t-emerald-400"
          ></div>
          <p
            class="mt-4 text-sm font-semibold text-[#123d28] dark:text-[#F0F7F1]"
          >
            Memuat detail pesanan...
          </p>
          <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
            Mohon tunggu sebentar
          </p>
        </div>

        <!-- ERROR -->
        <div
          v-if="errorMessage"
          class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-200"
          role="alert"
        >
          <span
            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-red-100 font-bold dark:bg-red-900/60 dark:text-red-200"
            >!</span
          >
          <p class="pt-1">{{ errorMessage }}</p>
        </div>

        <template v-if="order">
          <!-- SUCCESS HERO -->
          <section
            class="relative mb-5 overflow-hidden rounded-3xl border border-emerald-100 bg-gradient-to-br from-[#e9f5e9] via-white to-[#f5f8ed] p-5 text-center dark:border-[#244632] dark:bg-gradient-to-br dark:from-[#122D1E] dark:via-[#0B1B12] dark:to-[#0F2418] sm:p-8"
          >
            <div
              class="absolute -left-12 -top-12 h-36 w-36 rounded-full bg-emerald-100/60 dark:bg-emerald-500/[0.05]"
            ></div>
            <div
              class="absolute -right-12 -bottom-16 h-44 w-44 rounded-full bg-lime-100/50 dark:bg-emerald-300/[0.05]"
            ></div>

            <div
              class="relative mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#d7eed8] text-[#17613b] shadow-sm dark:bg-[#173A27] dark:text-emerald-300 sm:h-16 sm:w-16"
            >
              <svg
                class="h-8 w-8 sm:h-9 sm:w-9"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.3"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="m5 12 4 4L19 6"
                />
              </svg>
            </div>

            <p
              class="relative mt-4 text-[10px] font-bold uppercase tracking-[0.22em] text-emerald-700 dark:text-emerald-400"
            >
              Pesanan berhasil dibuat
            </p>
            <h2
              class="relative mt-2 text-xl font-extrabold tracking-tight text-[#123d28] dark:text-[#F0F7F1] sm:text-2xl"
            >
              Terima Kasih Sudah Berbelanja!
            </h2>
            <p
              class="relative mx-auto mt-2 max-w-md text-xs leading-relaxed text-gray-600 dark:text-[#91AA98] sm:text-sm"
            >
              Pesanan kamu berhasil kami terima. Kami akan memproses pesananmu
              dengan segera.
            </p>

            <div
              class="relative mx-auto mt-5 max-w-sm rounded-2xl border border-emerald-100 bg-white/90 px-4 py-3 shadow-sm dark:border-[#244632] dark:bg-[#10251A]"
            >
              <p
                class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 dark:text-[#91AA98]"
              >
                Nomor Pesanan
              </p>
              <p
                class="mt-1 break-all font-mono text-base font-extrabold tracking-wide text-[#123d28] dark:text-emerald-300 sm:text-lg"
              >
                {{ order.order_number }}
              </p>
            </div>
          </section>

          <!-- ORDER SUMMARY -->
          <section
            class="mb-5 overflow-hidden rounded-2xl border border-[#e7eadf] bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
          >
            <div
              class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 dark:border-[#1B3826] sm:px-5"
            >
              <div>
                <p
                  class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-[#91AA98]"
                >
                  Ringkasan transaksi
                </p>
                <h3
                  class="mt-1 text-base font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
                >
                  Informasi Pesanan
                </h3>
                <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
                  {{ formatDate(order.created_at) }}
                </p>
              </div>

              <span
                class="rounded-full px-3 py-1.5 text-xs font-bold"
                :class="{
                  'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300':
                    order.order_status === 'pending',
                  'bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300':
                    order.order_status === 'processing',
                  'bg-teal-50 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300':
                    order.order_status === 'shipped',
                  'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300':
                    order.order_status === 'completed',
                  'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300':
                    order.order_status === 'cancelled',
                }"
              >
                {{
                  orderStatusLabels[order.order_status] || order.order_status
                }}
              </span>
            </div>

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5">
              <div
                class="rounded-xl border border-transparent bg-[#f7f9f5] p-4 dark:border-[#1B3826] dark:bg-[#10251A]"
              >
                <p
                  class="text-[11px] font-medium text-gray-400 dark:text-[#91AA98]"
                >
                  Status Pesanan
                </p>
                <p
                  class="mt-1.5 text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                >
                  {{
                    orderStatusLabels[order.order_status] || order.order_status
                  }}
                </p>
              </div>

              <div
                class="rounded-xl border border-transparent bg-[#f7f9f5] p-4 dark:border-[#1B3826] dark:bg-[#10251A]"
              >
                <p
                  class="text-[11px] font-medium text-gray-400 dark:text-[#91AA98]"
                >
                  Status Pembayaran
                </p>
                <p
                  class="mt-1.5 text-sm font-bold text-[#123d28] dark:text-emerald-300"
                >
                  {{
                    paymentStatusLabels[order.payment_status] ||
                    order.payment_status
                  }}
                </p>
              </div>
            </div>
          </section>

          <!-- PAYMENT -->
          <section
            class="mb-5 overflow-hidden rounded-2xl border border-[#e7eadf] bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
          >
            <div
              class="border-b border-gray-100 px-4 py-4 dark:border-[#1B3826] sm:px-5"
            >
              <p
                class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-[#91AA98]"
              >
                Pembayaran
              </p>
              <h3
                class="mt-1 text-base font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
              >
                Informasi Pembayaran
              </h3>
            </div>

            <div class="p-4 sm:p-5">
              <div
                class="flex items-center justify-between gap-3 rounded-xl border border-transparent bg-[#f7f9f5] p-4 dark:border-[#1B3826] dark:bg-[#10251A]"
              >
                <div>
                  <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                    Metode Pembayaran
                  </p>
                  <p
                    class="mt-1 text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                  >
                    {{
                      paymentMethodLabels[order.payment_method] ||
                      order.payment_method
                    }}
                  </p>
                </div>
                <div
                  class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-[#17613b] dark:bg-[#173A27] dark:text-emerald-300"
                >
                  <svg
                    class="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                  >
                    <rect x="3" y="5" width="18" height="14" rx="2" />
                    <path d="M3 10h18M7 15h3" stroke-linecap="round" />
                  </svg>
                </div>
              </div>

              <!-- BANK TRANSFER -->
              <template v-if="order.payment_method === 'bank_transfer'">
                <div
                  class="mt-4 rounded-2xl border border-emerald-100 bg-[#f7faf5] p-4 dark:border-[#244632] dark:bg-[#10251A] sm:p-5"
                >
                  <div class="flex items-center gap-2">
                    <div
                      class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800 dark:bg-[#173A27] dark:text-emerald-300"
                    >
                      <svg
                        class="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                      >
                        <path
                          d="M3 10h18M5 10v9m4-9v9m6-9v9m4-9v9M3 21h18M12 3 2 9h20L12 3Z"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                    </div>
                    <p
                      class="text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                    >
                      Rekening Tujuan Toko
                    </p>
                  </div>

                  <div class="mt-4 space-y-3">
                    <div
                      class="flex justify-between gap-3 border-b border-emerald-100 pb-3 text-sm dark:border-[#1B3826]"
                    >
                      <span class="text-gray-500 dark:text-[#91AA98]"
                        >Bank</span
                      >
                      <strong
                        class="text-right text-[#123d28] dark:text-[#F0F7F1]"
                        >{{ order.payment_bank || "-" }}</strong
                      >
                    </div>
                    <div
                      class="flex justify-between gap-3 border-b border-emerald-100 pb-3 text-sm dark:border-[#1B3826]"
                    >
                      <span class="text-gray-500 dark:text-[#91AA98]"
                        >Atas Nama</span
                      >
                      <strong
                        class="text-right text-[#123d28] dark:text-[#F0F7F1]"
                        >{{ order.payment_account_name || "-" }}</strong
                      >
                    </div>
                    <div>
                      <p class="text-xs text-gray-500 dark:text-[#91AA98]">
                        Nomor Rekening
                      </p>
                      <p
                        class="mt-1 select-all break-all font-mono text-lg font-extrabold tracking-wide text-[#123d28] dark:text-emerald-300"
                      >
                        {{ order.payment_account_number || "-" }}
                      </p>
                    </div>
                  </div>
                  <p
                    class="mt-4 rounded-lg bg-white px-3 py-2 text-xs leading-relaxed text-gray-500 dark:bg-[#0B1B12] dark:text-[#91AA98]"
                  >
                    Transfer sesuai total pesanan ke rekening tujuan di atas.
                  </p>
                </div>
              </template>

              <!-- QRIS -->
              <template v-if="order.payment_method === 'qris'">
                <div
                  class="mt-4 rounded-2xl border border-emerald-100 bg-[#f7faf5] p-4 dark:border-[#244632] dark:bg-[#10251A] sm:p-5"
                >
                  <p
                    class="text-center text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                  >
                    QRIS Pembayaran DailyMart
                  </p>

                  <div
                    class="mt-4 flex min-h-48 items-center justify-center rounded-xl bg-white p-3 dark:bg-[#0B1B12]"
                  >
                    <img
                      v-if="paymentSettings?.qris_image_url"
                      :src="paymentSettings.qris_image_url"
                      alt="QRIS pembayaran DailyMart"
                      class="max-h-72 w-auto rounded-lg object-contain"
                    />
                    <p
                      v-else
                      class="text-center text-sm text-gray-500 dark:text-[#91AA98]"
                    >
                      {{ paymentInfoError || "Gambar QRIS belum tersedia." }}
                    </p>
                  </div>

                  <p
                    class="mt-3 text-center text-xs text-gray-500 dark:text-[#91AA98]"
                  >
                    Scan QRIS menggunakan aplikasi pembayaran dan bayar sesuai
                    total pesanan.
                  </p>
                </div>
              </template>

              <!-- COD -->
              <div
                v-if="order.payment_method === 'cod'"
                class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-4 dark:border-sky-800/50 dark:bg-sky-950/35"
              >
                <p class="text-sm font-bold text-blue-900 dark:text-sky-200">
                  Pembayaran di Tempat
                </p>
                <p
                  class="mt-1 text-xs leading-relaxed text-blue-800 dark:text-sky-200/80"
                >
                  Pembayaran dilakukan saat pesanan diterima. Tidak perlu upload
                  bukti transfer.
                </p>
              </div>

              <!-- UPLOAD PROOF -->
              <div
                v-if="
                  ['qris', 'bank_transfer'].includes(order.payment_method) &&
                  !['paid', 'refunded'].includes(order.payment_status)
                "
                class="mt-5 rounded-2xl border border-dashed border-emerald-300 bg-[#f7faf5] p-4 dark:border-[#315840] dark:bg-[#10251A] sm:p-5"
              >
                <div class="flex items-start gap-3">
                  <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-[#173A27] dark:text-emerald-300"
                  >
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                    >
                      <path
                        d="M12 16V4m0 0L8 8m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                    </svg>
                  </div>
                  <div>
                    <h4
                      class="text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                    >
                      Upload Bukti Pembayaran
                    </h4>
                    <p
                      class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-[#91AA98]"
                    >
                      Setelah melakukan pembayaran, unggah foto atau screenshot
                      bukti pembayaran. Format JPG, PNG, WEBP maksimal 4 MB.
                    </p>
                  </div>
                </div>

                <input
                  ref="proofInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="mt-4 block w-full rounded-xl border border-gray-200 bg-white p-2 text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#e8f1e7] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#123d28] hover:file:bg-[#dcebdc] dark:border-[#244632] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:file:bg-[#173A27] dark:file:text-emerald-200 dark:hover:file:bg-[#1E4A32]"
                  @change="handleProofChange"
                />

                <div
                  v-if="selectedProof"
                  class="mt-3 flex items-center gap-2 rounded-lg bg-white p-3 text-xs text-emerald-800 dark:border dark:border-[#244632] dark:bg-[#0B1B12] dark:text-emerald-300"
                >
                  <svg
                    class="h-4 w-4 shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                  >
                    <path
                      d="m5 12 4 4L19 6"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>
                  <span class="break-all">{{ selectedProof.name }}</span>
                </div>

                <button
                  type="button"
                  :disabled="!selectedProof || uploadLoading"
                  class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#123d28] px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#1f6b44] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-emerald-700 dark:hover:bg-emerald-600"
                  @click="submitPaymentProof"
                >
                  <svg
                    v-if="!uploadLoading"
                    class="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                  >
                    <path
                      d="M12 16V4m0 0L8 8m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>
                  {{
                    uploadLoading
                      ? "Mengirim Bukti..."
                      : "Kirim Bukti Pembayaran"
                  }}
                </button>

                <p
                  class="mt-3 text-center text-[11px] text-gray-400 dark:text-[#91AA98]"
                >
                  Bukti pembayaran akan diperiksa oleh admin.
                </p>
              </div>

              <div
                v-if="uploadMessage"
                class="mt-4 flex items-start gap-2 rounded-xl border border-green-100 bg-green-50 p-3 text-sm text-green-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                role="status"
              >
                <span class="font-bold">✓</span>
                <p>{{ uploadMessage }}</p>
              </div>
            </div>
          </section>

          <!-- SHIPPING -->
          <section
            class="mb-5 overflow-hidden rounded-2xl border border-[#e7eadf] bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
          >
            <div
              class="border-b border-gray-100 px-4 py-4 dark:border-[#1B3826] sm:px-5"
            >
              <p
                class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-[#91AA98]"
              >
                Tujuan Pesanan
              </p>
              <h3
                class="mt-1 text-base font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
              >
                Informasi Pengiriman
              </h3>
            </div>

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5">
              <div
                class="rounded-xl border border-transparent bg-[#f7f9f5] p-3.5 dark:border-[#1B3826] dark:bg-[#10251A]"
              >
                <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                  Nama Penerima
                </p>
                <p
                  class="mt-1 text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                >
                  {{ order.customer_name }}
                </p>
              </div>
              <div
                class="rounded-xl border border-transparent bg-[#f7f9f5] p-3.5 dark:border-[#1B3826] dark:bg-[#10251A]"
              >
                <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                  Nomor WhatsApp
                </p>
                <p
                  class="mt-1 break-all text-sm font-bold text-[#123d28] dark:text-[#F0F7F1]"
                >
                  {{ order.customer_phone }}
                </p>
              </div>
              <div
                class="rounded-xl border border-transparent bg-[#f7f9f5] p-3.5 dark:border-[#1B3826] dark:bg-[#10251A] sm:col-span-2"
              >
                <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                  Alamat Pengiriman
                </p>
                <p
                  class="mt-1 text-sm leading-relaxed text-[#123d28] dark:text-[#D1E3D5]"
                >
                  {{ order.shipping_address }}
                </p>
              </div>
              <div
                v-if="order.notes"
                class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 dark:border-amber-800/50 dark:bg-amber-950/35 sm:col-span-2"
              >
                <p class="text-[11px] text-amber-700 dark:text-amber-300">
                  Catatan Pesanan
                </p>
                <p
                  class="mt-1 text-sm leading-relaxed text-amber-900 dark:text-amber-100"
                >
                  {{ order.notes }}
                </p>
              </div>
            </div>
          </section>

          <!-- PRODUCTS AND TOTAL -->
          <section
            class="overflow-hidden rounded-2xl border border-[#e7eadf] bg-white shadow-sm dark:border-[#244632] dark:bg-[#0B1B12]"
          >
            <div
              class="border-b border-gray-100 px-4 py-4 dark:border-[#1B3826] sm:px-5"
            >
              <p
                class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-[#91AA98]"
              >
                Daftar belanja
              </p>
              <h3
                class="mt-1 text-base font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
              >
                Rincian Produk
              </h3>
              <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
                {{ order.items?.length || 0 }} jenis produk
              </p>
            </div>

            <div class="px-4 sm:px-5">
              <div
                v-for="item in order.items"
                :key="item.id"
                class="flex items-center justify-between gap-3 border-b border-gray-100 py-4 dark:border-[#1B3826]"
              >
                <div class="min-w-0">
                  <p
                    class="break-words text-sm font-bold text-[#25382d] dark:text-[#F0F7F1]"
                  >
                    {{ item.product_name }}
                  </p>
                  <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
                    {{ item.quantity }} × {{ formatPrice(item.price) }}
                  </p>
                </div>
                <p
                  class="shrink-0 text-sm font-bold text-[#123d28] dark:text-emerald-300"
                >
                  {{ formatPrice(item.subtotal) }}
                </p>
              </div>
            </div>

            <div
              class="m-4 rounded-xl border border-transparent bg-[#f7f9f5] p-4 dark:border-[#1B3826] dark:bg-[#10251A] sm:m-5 sm:p-5"
            >
              <div class="space-y-3 text-sm">
                <div class="flex justify-between gap-3">
                  <span class="text-gray-500 dark:text-[#91AA98]"
                    >Subtotal</span
                  >
                  <span class="font-medium text-gray-700 dark:text-[#D1E3D5]">{{
                    formatPrice(order.subtotal)
                  }}</span>
                </div>
                <div class="flex justify-between gap-3">
                  <span class="text-gray-500 dark:text-[#91AA98]"
                    >Ongkos Kirim</span
                  >
                  <span class="font-medium text-gray-700 dark:text-[#D1E3D5]">{{
                    formatPrice(order.shipping_cost)
                  }}</span>
                </div>
              </div>

              <div
                class="mt-4 flex items-center justify-between gap-3 border-t border-dashed border-emerald-200 pt-4 dark:border-[#244632]"
              >
                <div>
                  <p
                    class="text-xs font-semibold text-gray-500 dark:text-[#91AA98]"
                  >
                    Total Pembayaran
                  </p>
                  <p class="mt-1 text-[10px] text-gray-400 dark:text-[#7F9A88]">
                    Termasuk seluruh biaya pesanan
                  </p>
                </div>
                <p
                  class="text-lg font-extrabold tracking-tight text-[#17613b] dark:text-emerald-300 sm:text-xl"
                >
                  {{ formatPrice(order.total) }}
                </p>
              </div>
            </div>
          </section>
        </template>

        <!-- EMPTY STATE -->
        <div
          v-if="!loading && !order && !errorMessage"
          class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 dark:border-[#244632] dark:bg-[#0B1B12] dark:text-[#91AA98]"
        >
          Detail pesanan belum tersedia.
        </div>
      </main>

      <!-- FOOTER -->
      <footer
        class="flex shrink-0 items-center justify-between gap-3 border-t border-[#e7eadf] bg-white px-4 py-3 dark:border-[#244632] dark:bg-[#0B1B12] sm:px-6"
      >
        <p class="text-[10px] text-gray-400 dark:text-[#91AA98] sm:text-xs">
          DailyMart · Belanja mudah setiap hari
        </p>
        <button
          type="button"
          class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-600 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-[#123d28] dark:border-[#315840] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:bg-[#153322] dark:hover:text-[#F0F7F1]"
          @click="emit('close')"
        >
          Tutup
        </button>
      </footer>
    </div>
  </div>
</template>
