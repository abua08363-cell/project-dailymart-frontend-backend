<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import client from "../../../api/client";
import customerClient from "../../../api/customerClient";
import {
  lookupCustomerOrder,
  uploadCustomerPaymentProof,
} from "../../../api/orders";

const props = defineProps({
  orderNumber: { type: String, default: "" },
  customerPhone: { type: String, default: "" },
  orderId: { type: [Number, String], default: null },
});

const emit = defineEmits(["close"]);
const order = ref(null);

const mapQuery = computed(() => {
  const address = order.value?.shipping_address?.trim();
  return address ? `${address}, Indonesia` : "";
});

const mapEmbedUrl = computed(() =>
  mapQuery.value
    ? `https://maps.google.com/maps?q=${encodeURIComponent(mapQuery.value)}&output=embed`
    : ""
);

const mapOpenUrl = computed(() =>
  mapQuery.value
    ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapQuery.value)}`
    : ""
);
const paymentSettings = ref(null);
const selectedProof = ref(null);
const proofInput = ref(null);
const loading = ref(false);
const uploadLoading = ref(false);
const errorMessage = ref("");
const uploadMessage = ref("");
const paymentInfoError = ref("");
const showReceipt = ref(false);
const reviewedProductIds = ref([]);
const reviewForms = ref({});
const reviewSubmitting = ref({});
const reviewMessages = ref({});

/* ---------- state animasi ---------- */
const visible = ref(false); // memicu animasi masuk / keluar modal
const displayedTotal = ref(0); // angka total yang menghitung naik
const copiedKey = ref("");
let rafId = null;
let copyTimer = null;

/* ---------- class Tailwind (light + dark ada di satu tempat) ----------
   Semua warna dark mode memakai utility `dark:` supaya selalu mengikuti
   cara dark mode yang dipakai proyek, tanpa bergantung pada class `.dark`. */
const cardClass =
  "overflow-hidden rounded-[1.25rem] border border-[#e4eadd] bg-white shadow-[0_1px_2px_rgba(18,61,40,0.04),0_12px_28px_-18px_rgba(18,61,40,0.25)] transition-shadow duration-300 hover:shadow-[0_2px_4px_rgba(18,61,40,0.05),0_20px_38px_-20px_rgba(18,61,40,0.35)] dark:border-[#315840] dark:bg-[#0B1B12] dark:shadow-none dark:hover:shadow-none";

const tileClass =
  "rounded-[0.9rem] border border-transparent bg-[#f4f8f1] p-4 transition duration-300 hover:-translate-y-0.5 hover:border-[#bfdcc6] hover:bg-[#eef6ea] dark:border-[#244632] dark:bg-[#10251A] dark:hover:border-[#3f7a58] dark:hover:bg-[#153322]";

const heroClass =
  "bg-gradient-to-br from-[#e3f3e5] via-white to-[#f1f6e6] dark:from-[#122D1E] dark:via-[#0B1B12] dark:to-[#0F2418]";

const payPanelClass =
  "rounded-2xl border border-[#d3e8d6] bg-gradient-to-b from-[#f6faf3] to-[#eef6ea] p-4 sm:p-5 dark:border-[#315840] dark:from-[#10251A] dark:to-[#10251A]";

const uploadBoxClass =
  "rounded-2xl border-2 border-dashed border-[#8fd0a1] bg-[#f6faf3] p-4 transition-colors duration-300 hover:border-[#17613b] hover:bg-[#f0f8ec] sm:p-5 dark:border-[#315840] dark:bg-[#10251A] dark:hover:border-emerald-400 dark:hover:bg-[#12291D]";

const totalBoxClass =
  "rounded-2xl border border-[#d3e8d6] bg-gradient-to-br from-[#eef6ea] to-[#f8fbf4] p-4 sm:p-5 dark:border-[#315840] dark:from-[#10251A] dark:to-[#153322]";

const skeletonClass = "skeleton bg-[#1d5a2a]/10 dark:bg-emerald-300/10";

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

/* ---------- tahapan pesanan ---------- */
const orderSteps = [
  { key: "pending", label: "Dipesan" },
  { key: "processing", label: "Diproses" },
  { key: "shipped", label: "Dikirim" },
  { key: "completed", label: "Selesai" },
];

const currentStepIndex = computed(() =>
  orderSteps.findIndex((step) => step.key === order.value?.order_status),
);

const progressPercent = computed(() => {
  if (currentStepIndex.value < 0) return 0;
  return (currentStepIndex.value / (orderSteps.length - 1)) * 100;
});

const paymentBadgeClass = computed(() => {
  const status = order.value?.payment_status;
  if (status === "paid")
    return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300";
  if (status === "rejected")
    return "bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300";
  if (status === "pending_verification")
    return "bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300";
  return "bg-gray-100 text-gray-700 dark:bg-[#173A27] dark:text-[#D1E3D5]";
});

/* ---------- hitung naik total ---------- */
function animateTotal(target) {
  cancelAnimationFrame(rafId);

  const reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  if (reduceMotion || !target) {
    displayedTotal.value = target;
    return;
  }

  const duration = 1100;
  const start = performance.now();

  const tick = (now) => {
    const progress = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 4); // easeOutQuart
    displayedTotal.value = Math.round(target * eased);
    if (progress < 1) rafId = requestAnimationFrame(tick);
  };

  rafId = requestAnimationFrame(tick);
}

watch(
  () => order.value?.total,
  (total) => {
    if (total !== undefined) animateTotal(Number(total || 0));
  },
);

/* ---------- salin teks ---------- */
async function copyText(text, key) {
  if (!text) return;

  try {
    await navigator.clipboard.writeText(String(text));
    copiedKey.value = key;
    clearTimeout(copyTimer);
    copyTimer = setTimeout(() => (copiedKey.value = ""), 1800);
  } catch {
    copiedKey.value = "";
  }
}

/* ---------- tutup modal dengan animasi ---------- */
function closeModal() {
  showReceipt.value = false;
  visible.value = false;
}

function printReceipt() {
  window.print();
}

function onKeydown(event) {
  if (event.key === "Escape") closeModal();
}

/* ---------- data ---------- */
async function searchOrder() {
  errorMessage.value = "";
  uploadMessage.value = "";
  paymentInfoError.value = "";
  order.value = null;
  paymentSettings.value = null;
  selectedProof.value = null;

  loading.value = true;

  try {
    let result;

    if (props.orderId) {
      const response = await customerClient.get(
        `/customer/orders/${props.orderId}`
      );
      result = response.data;
    } else {
      result = await lookupCustomerOrder({
        order_number: props.orderNumber,
        customer_phone: props.customerPhone,
      });
    }

    order.value = result.data;
    reviewedProductIds.value = result.reviewed_product_ids ?? [];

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

function reviewForm(productId) {
  if (!reviewForms.value[productId]) {
    reviewForms.value[productId] = { rating: 5, comment: "" };
  }

  return reviewForms.value[productId];
}

async function submitReview(item) {
  const productId = Number(item.product_id);
  const form = reviewForm(productId);

  reviewSubmitting.value = {
    ...reviewSubmitting.value,
    [productId]: true,
  };
  reviewMessages.value = {
    ...reviewMessages.value,
    [productId]: "",
  };

  try {
    const response = await client.post("/reviews", {
      order_number: order.value.order_number,
      customer_phone: order.value.customer_phone,
      product_id: productId,
      rating: form.rating,
      comment: form.comment.trim() || null,
    });

    reviewedProductIds.value = [...reviewedProductIds.value, productId];
    reviewMessages.value = {
      ...reviewMessages.value,
      [productId]: response.data.message || "Ulasan berhasil dikirim.",
    };
  } catch (error) {
    reviewMessages.value = {
      ...reviewMessages.value,
      [productId]:
        error.response?.data?.message || "Ulasan gagal dikirim. Coba lagi.",
    };
  } finally {
    reviewSubmitting.value = {
      ...reviewSubmitting.value,
      [productId]: false,
    };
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
    formData.append("customer_phone", order.value.customer_phone);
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
  visible.value = true;
  window.addEventListener("keydown", onKeydown);
  searchOrder();
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  cancelAnimationFrame(rafId);
  clearTimeout(copyTimer);
});
</script>

<template>
  <Transition name="modal" appear @after-leave="emit('close')">
    <div
      v-if="visible"
      class="modal-backdrop fixed inset-0 z-[80] flex items-end justify-center bg-black/70 p-0 backdrop-blur-md sm:items-center sm:p-5"
      @click.self="closeModal"
    >
      <div
        class="modal-panel relative flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-[2rem] border border-white/40 bg-[#f4f8f2] text-gray-900 shadow-[0_30px_90px_-20px_rgba(6,40,22,0.6)] dark:border-[#315840] dark:bg-[#08140D] dark:text-[#F0F7F1] sm:rounded-[2rem]"
        role="dialog"
        aria-modal="true"
        aria-label="Detail transaksi"
      >
        <!-- HEADER -->
        <header
          class="header-aurora relative flex shrink-0 items-center justify-between overflow-hidden px-5 py-4 text-white sm:px-7"
        >
          <div class="orb orb-a"></div>
          <div class="orb orb-b"></div>
          <div class="header-grid"></div>

          <div class="relative flex items-center gap-3">
            <div
              class="cart-badge flex h-11 w-11 items-center justify-center rounded-2xl border border-white/20 bg-white/10 shadow-inner backdrop-blur"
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
              <p class="mt-0.5 text-[11px] text-emerald-100/80">
                Terima kasih telah berbelanja di DailyMart
              </p>
            </div>
          </div>

          <button
            type="button"
            aria-label="Tutup detail transaksi"
            class="close-btn relative flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur transition hover:bg-white/25"
            @click="closeModal"
          >
            <svg
              class="h-4 w-4"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.4"
              stroke-linecap="round"
            >
              <path d="M6 6l12 12M18 6 6 18" />
            </svg>
          </button>
        </header>

        <!-- CONTENT -->
        <main
          class="scroll-soft min-h-0 flex-1 overflow-y-auto px-3 py-4 sm:px-6 sm:py-6"
        >
          <!-- LOADING (skeleton) -->
          <div v-if="loading" class="space-y-4" aria-busy="true">
            <div
              :class="skeletonClass"
              class="h-56 rounded-3xl"
              style="animation-delay: 0s"
            ></div>
            <div
              :class="skeletonClass"
              class="h-32 rounded-2xl"
              style="animation-delay: 0.1s"
            ></div>
            <div
              :class="skeletonClass"
              class="h-44 rounded-2xl"
              style="animation-delay: 0.2s"
            ></div>
            <p
              class="pt-1 text-center text-xs font-semibold text-[#123d28] dark:text-[#91AA98]"
            >
              Memuat detail pesanan...
            </p>
          </div>

          <!-- ERROR -->
          <Transition name="slide-fade">
            <div
              v-if="errorMessage"
              class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-200"
              :class="{ shake: errorMessage }"
              :key="errorMessage"
              role="alert"
            >
              <span
                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-red-100 font-bold dark:bg-red-900/60 dark:text-red-200"
                >!</span
              >
              <p class="pt-1">{{ errorMessage }}</p>
            </div>
          </Transition>

          <template v-if="order">
            <!-- SUCCESS HERO -->
            <section
              class="reveal relative mb-5 overflow-hidden rounded-3xl border border-emerald-100 p-6 text-center dark:border-[#315840] sm:p-9"
              :class="heroClass"
              style="--d: 0.05s"
            >
              <div
                class="hero-blob hero-blob-a bg-emerald-300/40 dark:bg-emerald-500/15"
              ></div>
              <div
                class="hero-blob hero-blob-b bg-lime-200/60 dark:bg-emerald-300/10"
              ></div>
              <span class="spark spark-1"></span>
              <span class="spark spark-2"></span>
              <span class="spark spark-3"></span>
              <span class="spark spark-4"></span>
              <span class="spark spark-5"></span>
              <span class="spark spark-6"></span>

              <div class="relative mx-auto h-20 w-20 sm:h-24 sm:w-24">
                <span class="ring ring-1"></span>
                <span class="ring ring-2"></span>
                <div
                  class="check-pop relative flex h-full w-full items-center justify-center rounded-full bg-gradient-to-br from-[#2f9e62] to-[#0f4d2e] text-white shadow-[0_12px_30px_-8px_rgba(23,97,59,0.7)]"
                >
                  <svg
                    class="h-10 w-10 sm:h-12 sm:w-12"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path class="check-draw" d="m5.5 12.5 4 4 9-9.5" />
                  </svg>
                </div>
              </div>

              <p
                class="relative mt-5 text-xs font-bold tracking-wide text-emerald-700 dark:text-emerald-400"
              >
                Pesanan berhasil dibuat
              </p>
              <h2
                class="relative mt-2 text-2xl font-extrabold tracking-tight text-[#0f3a24] dark:text-[#F0F7F1] sm:text-3xl"
              >
                Terima Kasih Sudah Berbelanja!
              </h2>
              <p
                class="relative mx-auto mt-2 max-w-md text-xs leading-relaxed text-gray-600 dark:text-[#B4C9B9] sm:text-sm"
              >
                Pesanan kamu berhasil kami terima. Kami akan memproses pesananmu
                dengan segera.
              </p>

              <button
                type="button"
                class="group relative mx-auto mt-6 flex max-w-sm cursor-pointer items-center justify-between gap-4 rounded-2xl border border-emerald-200/80 bg-white/90 px-4 py-3 text-left shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:shadow-lg dark:border-[#315840] dark:bg-[#10251A]/90"
                :aria-label="'Salin nomor pesanan ' + order.order_number"
                @click="copyText(order.order_number, 'order')"
              >
                <span class="min-w-0">
                  <span
                    class="block text-[11px] font-semibold text-gray-400 dark:text-[#91AA98]"
                    >Nomor Pesanan</span
                  >
                  <span
                    class="mt-0.5 block break-all font-mono text-base font-extrabold tracking-wide text-[#0f3a24] dark:text-emerald-300 sm:text-lg"
                    >{{ order.order_number }}</span
                  >
                </span>
                <span
                  class="flex h-9 shrink-0 items-center gap-1.5 rounded-xl px-3 text-[11px] font-bold transition-colors"
                  :class="
                    copiedKey === 'order'
                      ? 'bg-emerald-600 text-white'
                      : 'bg-emerald-100 text-emerald-800 group-hover:bg-emerald-200 dark:bg-[#173A27] dark:text-emerald-300'
                  "
                >
                  <svg
                    v-if="copiedKey === 'order'"
                    class="pop h-3.5 w-3.5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <path d="m5 12 4 4L19 6" />
                  </svg>
                  <svg
                    v-else
                    class="h-3.5 w-3.5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  >
                    <rect x="9" y="9" width="11" height="11" rx="2" />
                    <path d="M5 15V6a2 2 0 0 1 2-2h9" />
                  </svg>
                  {{ copiedKey === "order" ? "Tersalin" : "Salin" }}
                </span>
              </button>
            </section>

            <!-- ORDER SUMMARY + TIMELINE -->
            <section class="reveal mb-5" :class="cardClass" style="--d: 0.15s">
              <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 dark:border-[#244632] sm:px-5"
              >
                <div>
                  <p
                    class="text-[11px] font-semibold text-gray-400 dark:text-[#91AA98]"
                  >
                    Ringkasan transaksi
                  </p>
                  <h3
                    class="mt-0.5 text-base font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]"
                  >
                    Informasi Pesanan
                  </h3>
                  <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
                    {{ formatDate(order.created_at) }}
                  </p>
                </div>

                <span
                  class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-bold"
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
                  <span class="live-dot"></span>
                  {{
                    orderStatusLabels[order.order_status] || order.order_status
                  }}
                </span>
              </div>

              <!-- Tahapan -->
              <div
                v-if="order.order_status !== 'cancelled'"
                class="px-5 pb-2 pt-6 sm:px-8"
              >
                <div class="relative">
                  <div
                    class="absolute left-[18px] right-[18px] top-[18px] h-1 rounded-full bg-gray-200 dark:bg-[#1B3826]"
                  ></div>
                  <div
                    class="absolute left-[18px] top-[18px] h-1 rounded-full bg-gradient-to-r from-emerald-400 to-[#17613b] transition-[width] duration-1000 ease-out"
                    :style="{
                      width: `calc((100% - 36px) * ${progressPercent / 100})`,
                    }"
                  ></div>

                  <ol class="relative flex justify-between">
                    <li
                      v-for="(step, index) in orderSteps"
                      :key="step.key"
                      class="flex w-16 flex-col items-center gap-2 text-center"
                    >
                      <span
                        class="relative flex h-9 w-9 items-center justify-center rounded-full border-2 text-xs font-bold transition-all duration-500"
                        :class="
                          index < currentStepIndex
                            ? 'border-[#17613b] bg-[#17613b] text-white dark:border-emerald-500 dark:bg-emerald-500 dark:text-[#052E1C]'
                            : index === currentStepIndex
                              ? 'step-current border-[#17613b] bg-white text-[#17613b] dark:border-emerald-400 dark:bg-[#0B1B12] dark:text-emerald-300'
                              : 'border-gray-200 bg-white text-gray-300 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#5f7b69]'
                        "
                        :style="{ transitionDelay: index * 160 + 'ms' }"
                      >
                        <svg
                          v-if="index < currentStepIndex"
                          class="h-4 w-4"
                          viewBox="0 0 24 24"
                          fill="none"
                          stroke="currentColor"
                          stroke-width="3"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        >
                          <path d="m5 12 4 4L19 6" />
                        </svg>
                        <span v-else>{{ index + 1 }}</span>
                      </span>
                      <span
                        class="text-[11px] font-semibold"
                        :class="
                          index <= currentStepIndex
                            ? 'text-[#0f3a24] dark:text-[#F0F7F1]'
                            : 'text-gray-400 dark:text-[#7F9A88]'
                        "
                        >{{ step.label }}</span
                      >
                    </li>
                  </ol>
                </div>
              </div>

              <!-- RIWAYAT PERUBAHAN STATUS -->
              <div class="border-t border-gray-100 px-5 py-5 dark:border-[#244632] sm:px-8">
                <div class="mb-4">
                  <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-emerald-700 dark:text-emerald-400">
                    Order Tracking
                  </p>
                  <h3 class="mt-1 text-base font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]">
                    Riwayat Pesanan
                  </h3>
                  <p class="mt-1 text-xs text-gray-500 dark:text-[#91AA98]">
                    Catatan setiap perubahan status pesanan Anda.
                  </p>
                </div>

                <ol v-if="order.status_histories && order.status_histories.length" class="space-y-0">
                  <li
                    v-for="(history, index) in order.status_histories"
                    :key="history.id || index"
                    class="relative flex gap-3 pb-5 last:pb-0"
                  >
                    <span class="relative z-10 mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-[#173A27] dark:text-emerald-300">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                      </svg>
                    </span>

                    <span
                      v-if="index !== order.status_histories.length - 1"
                      class="absolute bottom-0 left-4 top-8 w-px bg-emerald-200 dark:bg-[#315840]"
                    ></span>

                    <div class="min-w-0 flex-1 rounded-xl bg-[#f6faf3] px-3.5 py-3 dark:bg-[#10251A]">
                      <p class="text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]">
                        {{ orderStatusLabels[history.to_status] || history.to_status }}
                      </p>
                      <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-[#91AA98]">
                        <template v-if="history.from_status">
                          Status berubah dari {{ orderStatusLabels[history.from_status] || history.from_status }}
                          menjadi {{ orderStatusLabels[history.to_status] || history.to_status }}.
                        </template>
                        <template v-else>Pesanan berhasil dibuat.</template>
                      </p>
                      <p class="mt-2 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">
                        {{ formatDate(history.created_at) }}
                      </p>
                    </div>
                  </li>
                </ol>

                <div v-else class="rounded-xl border border-dashed border-[#d3e8d6] bg-[#f6faf3] px-4 py-5 text-center dark:border-[#315840] dark:bg-[#10251A]">
                  <p class="text-sm font-semibold text-gray-600 dark:text-[#D1E3D5]">
                    Riwayat status belum tersedia.
                  </p>
                  <p class="mt-1 text-xs text-gray-500 dark:text-[#91AA98]">
                    Perubahan status berikutnya akan tercatat di sini.
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5">
                <div :class="tileClass">
                  <p
                    class="text-[11px] font-medium text-gray-400 dark:text-[#91AA98]"
                  >
                    Status Pesanan
                  </p>
                  <p
                    class="mt-1.5 text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                  >
                    {{
                      orderStatusLabels[order.order_status] ||
                      order.order_status
                    }}
                  </p>
                </div>

                <div :class="tileClass">
                  <p
                    class="text-[11px] font-medium text-gray-400 dark:text-[#91AA98]"
                  >
                    Status Pembayaran
                  </p>
                  <span
                    class="mt-1.5 inline-block rounded-full px-2.5 py-1 text-xs font-bold"
                    :class="paymentBadgeClass"
                  >
                    {{
                      paymentStatusLabels[order.payment_status] ||
                      order.payment_status
                    }}
                  </span>
                </div>
              </div>
            </section>

            <!-- PAYMENT -->
            <section class="reveal mb-5" :class="cardClass" style="--d: 0.25s">
              <div
                class="border-b border-gray-100 px-4 py-4 dark:border-[#244632] sm:px-5"
              >
                <p
                  class="text-[11px] font-semibold text-gray-400 dark:text-[#91AA98]"
                >
                  Pembayaran
                </p>
                <h3
                  class="mt-0.5 text-base font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]"
                >
                  Informasi Pembayaran
                </h3>
              </div>

              <div class="p-4 sm:p-5">
                <div
                  class="flex items-center justify-between gap-3"
                  :class="tileClass"
                >
                  <div>
                    <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                      Metode Pembayaran
                    </p>
                    <p
                      class="mt-1 text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                    >
                      {{
                        paymentMethodLabels[order.payment_method] ||
                        order.payment_method
                      }}
                    </p>
                  </div>
                  <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-[#17613b] dark:bg-[#173A27] dark:text-emerald-300"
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
                  <div class="mt-4" :class="payPanelClass">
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
                        class="text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                      >
                        Rekening Tujuan Toko
                      </p>
                    </div>

                    <div class="mt-4 space-y-3">
                      <div
                        class="flex justify-between gap-3 border-b border-emerald-100 pb-3 text-sm dark:border-[#315840]"
                      >
                        <span class="text-gray-500 dark:text-[#B4C9B9]"
                          >Bank</span
                        >
                        <strong
                          class="text-right text-[#0f3a24] dark:text-[#F0F7F1]"
                          >{{ order.payment_bank || "-" }}</strong
                        >
                      </div>
                      <div
                        class="flex justify-between gap-3 border-b border-emerald-100 pb-3 text-sm dark:border-[#315840]"
                      >
                        <span class="text-gray-500 dark:text-[#B4C9B9]"
                          >Atas Nama</span
                        >
                        <strong
                          class="text-right text-[#0f3a24] dark:text-[#F0F7F1]"
                          >{{ order.payment_account_name || "-" }}</strong
                        >
                      </div>
                      <div class="flex items-end justify-between gap-3">
                        <div class="min-w-0">
                          <p class="text-xs text-gray-500 dark:text-[#B4C9B9]">
                            Nomor Rekening
                          </p>
                          <p
                            class="mt-1 select-all break-all font-mono text-lg font-extrabold tracking-wide text-[#0f3a24] dark:text-emerald-300"
                          >
                            {{ order.payment_account_number || "-" }}
                          </p>
                        </div>
                        <button
                          v-if="order.payment_account_number"
                          type="button"
                          class="flex h-9 shrink-0 items-center gap-1.5 rounded-xl px-3 text-[11px] font-bold transition-colors"
                          :class="
                            copiedKey === 'account'
                              ? 'bg-emerald-600 text-white'
                              : 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-[#173A27] dark:text-emerald-300 dark:hover:bg-[#1E4A32]'
                          "
                          @click="
                            copyText(order.payment_account_number, 'account')
                          "
                        >
                          {{ copiedKey === "account" ? "Tersalin" : "Salin" }}
                        </button>
                      </div>
                    </div>
                    <p
                      class="mt-4 rounded-lg bg-white px-3 py-2 text-xs leading-relaxed text-gray-500 dark:bg-[#0B1B12] dark:text-[#B4C9B9]"
                    >
                      Transfer sesuai total pesanan ke rekening tujuan di atas.
                    </p>
                  </div>
                </template>

                <!-- QRIS -->
                <template v-if="order.payment_method === 'qris'">
                  <div class="mt-4" :class="payPanelClass">
                    <p
                      class="text-center text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                    >
                      QRIS Pembayaran DailyMart
                    </p>

                    <!-- latar putih sengaja dipertahankan agar QR mudah discan -->
                    <div
                      class="qris-frame mt-4 flex min-h-48 items-center justify-center rounded-2xl bg-white p-4"
                    >
                      <img
                        v-if="paymentSettings?.qris_image_url"
                        :src="paymentSettings.qris_image_url"
                        alt="QRIS pembayaran DailyMart"
                        class="relative z-10 max-h-72 w-auto rounded-lg object-contain"
                      />
                      <p v-else class="text-center text-sm text-gray-500">
                        {{ paymentInfoError || "Gambar QRIS belum tersedia." }}
                      </p>
                      <span
                        v-if="paymentSettings?.qris_image_url"
                        class="scan-line"
                      ></span>
                    </div>

                    <p
                      class="mt-3 text-center text-xs text-gray-500 dark:text-[#B4C9B9]"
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
                    Pembayaran dilakukan saat pesanan diterima. Tidak perlu
                    upload bukti transfer.
                  </p>
                </div>

                <!-- UPLOAD PROOF -->
                <div
                  v-if="
                    ['qris', 'bank_transfer'].includes(order.payment_method) &&
                    !['paid', 'refunded'].includes(order.payment_status)
                  "
                  class="mt-5"
                  :class="uploadBoxClass"
                >
                  <div class="flex items-start gap-3">
                    <div
                      class="upload-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-[#173A27] dark:text-emerald-300"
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
                        class="text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                      >
                        Upload Bukti Pembayaran
                      </h4>
                      <p
                        class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-[#B4C9B9]"
                      >
                        Setelah melakukan pembayaran, unggah foto atau
                        screenshot bukti pembayaran. Format JPG, PNG, WEBP
                        maksimal 4 MB.
                      </p>
                    </div>
                  </div>

                  <input
                    ref="proofInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="mt-4 block w-full cursor-pointer rounded-xl border border-gray-200 bg-white p-2 text-xs text-gray-600 transition file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#e8f1e7] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#123d28] hover:border-emerald-300 hover:file:bg-[#dcebdc] dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#D1E3D5] dark:file:bg-[#173A27] dark:file:text-emerald-200 dark:hover:border-emerald-400 dark:hover:file:bg-[#1E4A32]"
                    @change="handleProofChange"
                  />

                  <Transition name="slide-fade">
                    <div
                      v-if="selectedProof"
                      class="mt-3 flex items-center gap-2 rounded-lg bg-white p-3 text-xs text-emerald-800 dark:border dark:border-[#315840] dark:bg-[#0B1B12] dark:text-emerald-300"
                    >
                      <svg
                        class="pop h-4 w-4 shrink-0"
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
                  </Transition>

                  <button
                    type="button"
                    :disabled="!selectedProof || uploadLoading"
                    class="shine-btn mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#123d28] to-[#1f6b44] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:-translate-y-0.5 hover:shadow-xl active:translate-y-0 disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-50 disabled:shadow-none dark:from-emerald-700 dark:to-emerald-600"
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
                    <span
                      v-else
                      class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                    ></span>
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

                <Transition name="slide-fade">
                  <div
                    v-if="uploadMessage"
                    class="mt-4 flex items-start gap-2 rounded-xl border border-green-100 bg-green-50 p-3 text-sm text-green-700 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                    role="status"
                  >
                    <span class="pop font-bold">✓</span>
                    <p>{{ uploadMessage }}</p>
                  </div>
                </Transition>
              </div>
            </section>

            <!-- SHIPPING -->
            <section class="reveal mb-5" :class="cardClass" style="--d: 0.35s">
              <div
                class="border-b border-gray-100 px-4 py-4 dark:border-[#244632] sm:px-5"
              >
                <p
                  class="text-[11px] font-semibold text-gray-400 dark:text-[#91AA98]"
                >
                  Tujuan Pesanan
                </p>
                <h3
                  class="mt-0.5 text-base font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]"
                >
                  Informasi Pengiriman
                </h3>
              </div>

              <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5">
                <div :class="tileClass">
                  <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                    Nama Penerima
                  </p>
                  <p
                    class="mt-1 text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                  >
                    {{ order.customer_name }}
                  </p>
                </div>
                <div :class="tileClass">
                  <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                    Nomor WhatsApp
                  </p>
                  <p
                    class="mt-1 break-all text-sm font-bold text-[#0f3a24] dark:text-[#F0F7F1]"
                  >
                    {{ order.customer_phone }}
                  </p>
                </div>
                <div class="sm:col-span-2" :class="tileClass">
                  <p class="text-[11px] text-gray-400 dark:text-[#91AA98]">
                    Alamat Pengiriman
                  </p>
                  <p
                    class="mt-1 text-sm leading-relaxed text-[#0f3a24] dark:text-[#D1E3D5]"
                  >
                    {{ order.shipping_address }}
                  </p>
                </div>
                <!-- MAPS LOKASI PENGIRIMAN -->
                <div
                  v-if="mapQuery"
                  class="sm:col-span-2 overflow-hidden rounded-2xl border border-[#d3e8d6] bg-white dark:border-[#315840] dark:bg-[#10251A]"
                >
                  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e4eadd] px-4 py-3 dark:border-[#244632]">
                    <div>
                      <p class="text-sm font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]">
                        Lokasi Pengiriman
                      </p>
                      <p class="mt-1 text-xs text-gray-500 dark:text-[#91AA98]">
                        Peta alamat tujuan pesanan Anda
                      </p>
                    </div>

                    <a
                      :href="mapOpenUrl"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-2 rounded-xl bg-[#123d28] px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-[#17613b]"
                    >
                      <span>↗</span>
                      Buka Google Maps
                    </a>
                  </div>

                  <iframe
                    :src="mapEmbedUrl"
                    title="Peta lokasi pengiriman DailyMart"
                    class="h-[260px] w-full border-0 sm:h-[320px]"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                  ></iframe>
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
            <section class="reveal" :class="cardClass" style="--d: 0.45s">
              <div
                class="border-b border-gray-100 px-4 py-4 dark:border-[#244632] sm:px-5"
              >
                <p
                  class="text-[11px] font-semibold text-gray-400 dark:text-[#91AA98]"
                >
                  Daftar belanja
                </p>
                <h3
                  class="mt-0.5 text-base font-extrabold text-[#0f3a24] dark:text-[#F0F7F1]"
                >
                  Rincian Produk
                </h3>
                <p class="mt-1 text-xs text-gray-400 dark:text-[#91AA98]">
                  {{ order.items?.length || 0 }} jenis produk
                </p>
              </div>

              <div class="px-4 sm:px-5">
                <div
                  v-for="(item, index) in order.items"
                  :key="item.id"
                  class="item-row reveal-item block border-b border-gray-100 py-4 last:border-b-0 hover:bg-[#1d5a2a]/5 dark:border-[#244632] dark:hover:bg-emerald-300/5"
                  :style="{ '--d': 0.55 + index * 0.07 + 's' }"
                >
                  <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                    <span
                      class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xs font-extrabold text-[#17613b] dark:bg-[#173A27] dark:text-emerald-300"
                      >{{ item.quantity }}×</span
                    >
                    <div class="min-w-0">
                      <p
                        class="break-words text-sm font-bold text-[#25382d] dark:text-[#F0F7F1]"
                      >
                        {{ item.product_name }}
                      </p>
                      <p
                        class="mt-0.5 text-xs text-gray-400 dark:text-[#91AA98]"
                      >
                        {{ formatPrice(item.price) }} / item
                      </p>
                    </div>
                  </div>
                  <p
                    class="shrink-0 text-sm font-bold text-[#0f3a24] dark:text-emerald-300"
                  >
                    {{ formatPrice(item.subtotal) }}
                  </p>
                  </div>

                  <div
                    v-if="order.order_status === 'completed'"
                    class="mt-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3 dark:border-[#315840] dark:bg-[#10251A]"
                  >
                    <template v-if="reviewedProductIds.includes(Number(item.product_id))">
                      <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                        ✓ Terima kasih, produk ini sudah kamu ulas.
                      </p>
                    </template>
                    <template v-else>
                      <p class="mb-2 text-xs font-bold text-[#315840] dark:text-[#D1E3D5]">
                        Bagaimana produk ini?
                      </p>
                      <div class="mb-3 flex items-center gap-1" role="group" aria-label="Pilih rating">
                        <button
                          v-for="star in 5"
                          :key="star"
                          type="button"
                          :aria-label="`Beri ${star} bintang`"
                          :aria-pressed="reviewForm(item.product_id).rating === star"
                          class="rounded-md px-1 text-2xl transition hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                          :class="star <= reviewForm(item.product_id).rating ? 'text-amber-400' : 'text-gray-300 dark:text-gray-600'"
                          @click="reviewForm(item.product_id).rating = star"
                        >
                          ★
                        </button>
                      </div>
                      <textarea
                        v-model="reviewForm(item.product_id).comment"
                        rows="2"
                        maxlength="1000"
                        placeholder="Tulis pengalamanmu tentang produk ini (opsional)"
                        class="w-full resize-y rounded-xl border border-[#dce8d8] bg-white px-3 py-2 text-xs text-gray-700 outline-none transition focus:border-emerald-500 dark:border-[#315840] dark:bg-[#10251A] dark:text-[#F0F7F1]"
                      ></textarea>
                      <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <p
                          v-if="reviewMessages[item.product_id]"
                          class="text-xs text-emerald-700 dark:text-emerald-300"
                          role="status"
                        >
                          {{ reviewMessages[item.product_id] }}
                        </p>
                        <button
                          type="button"
                          :disabled="reviewSubmitting[item.product_id]"
                          class="rounded-full bg-[#123d28] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#1f6b44] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-[#E7C66D] dark:text-[#123d28]"
                          @click="submitReview(item)"
                        >
                          {{ reviewSubmitting[item.product_id] ? "Mengirim..." : "Kirim ulasan" }}
                        </button>
                      </div>
                    </template>
                  </div>
                </div>
              </div>

              <div class="m-4 sm:m-5" :class="totalBoxClass">
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between gap-3">
                    <span class="text-gray-500 dark:text-[#B4C9B9]"
                      >Subtotal</span
                    >
                    <span
                      class="font-medium text-gray-700 dark:text-[#D1E3D5]"
                      >{{ formatPrice(order.subtotal) }}</span
                    >
                  </div>
                  <div class="flex justify-between gap-3">
                    <span class="text-gray-500 dark:text-[#B4C9B9]"
                      >Ongkos Kirim</span
                    >
                    <span
                      class="font-medium text-gray-700 dark:text-[#D1E3D5]"
                      >{{ formatPrice(order.shipping_cost) }}</span
                    >
                  </div>
                </div>

                <div
                  class="mt-4 flex items-center justify-between gap-3 border-t border-dashed border-emerald-300/70 pt-4 dark:border-[#3f7a58]"
                >
                  <div>
                    <p
                      class="text-xs font-semibold text-gray-500 dark:text-[#B4C9B9]"
                    >
                      Total Pembayaran
                    </p>
                    <p
                      class="mt-1 text-[11px] text-gray-400 dark:text-[#91AA98]"
                    >
                      Termasuk seluruh biaya pesanan
                    </p>
                  </div>
                  <p
                    class="text-xl font-extrabold tabular-nums tracking-tight text-[#17613b] dark:text-emerald-300 sm:text-2xl"
                  >
                    {{ formatPrice(displayedTotal) }}
                  </p>
                </div>
              </div>
            </section>
          </template>

          <!-- EMPTY STATE -->
          <div
            v-if="!loading && !order && !errorMessage"
            class="p-8 text-center text-sm text-gray-500 dark:text-[#B4C9B9]"
            :class="cardClass"
          >
            Detail pesanan belum tersedia.
          </div>
        </main>

        <!-- FOOTER -->
        <footer
          class="flex shrink-0 items-center justify-between gap-3 border-t border-[#e2e8dc] bg-white/80 px-4 py-3 backdrop-blur dark:border-[#315840] dark:bg-[#0B1B12]/90 sm:px-6"
        >
          <p class="text-[11px] text-gray-400 dark:text-[#91AA98] sm:text-xs">
            DailyMart · Belanja mudah setiap hari
          </p>
          <div class="flex items-center gap-2">
            <button
              v-if="order"
              type="button"
              class="rounded-xl bg-[#123d28] px-4 py-2 text-xs font-bold text-white"
              @click="showReceipt = true"
            >
              Lihat Struk
            </button>
            <button
              type="button"
              class="rounded-xl border border-gray-200 px-5 py-2 text-xs font-bold text-gray-600 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:bg-emerald-50 hover:text-[#123d28] active:translate-y-0 dark:border-[#315840] dark:bg-[#10251A] dark:text-[#D1E3D5] dark:hover:bg-[#153322] dark:hover:text-[#F0F7F1]"
              @click="closeModal"
            >
              Tutup
            </button>
          </div>
        </footer>
      </div>

      <!-- PRATINJAU STRUK CUSTOMER -->
      <div
        v-if="showReceipt && order"
        class="receipt-overlay fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-black/75 p-4"
        @click.self="showReceipt = false"
      >
        <div class="receipt-dialog w-full max-w-md rounded-2xl bg-white p-4 shadow-2xl sm:p-6">
          <div class="receipt-actions mb-4 flex items-center justify-between gap-3">
            <p class="text-sm font-bold text-gray-800">Pratinjau Struk</p>
            <button type="button" class="rounded-lg border border-gray-200 px-3 py-2 text-xs text-gray-600" @click="showReceipt = false">
              Tutup
            </button>
          </div>

          <section class="receipt-paper mx-auto w-full max-w-[72mm] bg-white px-2 py-3 font-mono text-[11px] leading-[1.45] text-black">
            <div class="text-center">
              <img src="/images/logoDailyMart.jpeg" alt="Logo DailyMart" class="mx-auto mb-2 h-12 w-12 rounded-full object-cover" />
              <h2 class="text-base font-extrabold tracking-wide">DailyMart</h2>
              <p class="text-[10px]">Belanja mudah setiap hari</p>
              <p class="mt-2 border-y border-dashed border-black py-2 font-bold">STRUK PEMBELIAN</p>
            </div>

            <div class="my-3 space-y-1">
              <div class="flex justify-between gap-2"><span>No. Pesanan</span><span class="text-right font-bold">{{ order.order_number }}</span></div>
              <div class="flex justify-between gap-2"><span>Tanggal</span><span class="text-right">{{ formatDate(order.created_at) }}</span></div>
              <div class="flex justify-between gap-2"><span>Pelanggan</span><span class="text-right">{{ order.customer_name }}</span></div>
              <div class="flex justify-between gap-2"><span>No. WhatsApp</span><span class="text-right">{{ order.customer_phone }}</span></div>
            </div>

            <div class="border-y border-dashed border-black py-2">
              <div v-for="(item, index) in (order.items || [])" :key="item.id || index" class="mb-2 last:mb-0">
                <p class="break-words font-bold">{{ item.product_name }}</p>
                <div class="flex justify-between gap-2">
                  <span>{{ item.quantity }} x {{ formatPrice(item.price) }}</span>
                  <span>{{ formatPrice(item.subtotal) }}</span>
                </div>
              </div>
            </div>

            <div class="my-3 space-y-1">
              <div class="flex justify-between gap-2"><span>Subtotal</span><span>{{ formatPrice(order.subtotal) }}</span></div>
              <div class="flex justify-between gap-2"><span>Ongkos kirim</span><span>{{ formatPrice(order.shipping_cost) }}</span></div>
              <div class="mt-2 flex justify-between gap-2 border-t border-dashed border-black pt-2 text-sm font-extrabold"><span>TOTAL</span><span>{{ formatPrice(order.total) }}</span></div>
            </div>

            <div class="space-y-1 border-t border-dashed border-black pt-2">
              <div class="flex justify-between gap-2"><span>Metode bayar</span><span class="text-right">{{ paymentMethodLabels[order.payment_method] || order.payment_method }}</span></div>
              <div class="flex justify-between gap-2"><span>Status bayar</span><span class="text-right font-bold">{{ paymentStatusLabels[order.payment_status] || order.payment_status }}</span></div>
              <div class="flex justify-between gap-2"><span>Status pesanan</span><span class="text-right">{{ orderStatusLabels[order.order_status] || order.order_status }}</span></div>
            </div>

            <div class="mt-4 border-t border-dashed border-black pt-3 text-center">
              <p class="font-bold">Terima kasih telah berbelanja!</p>
              <p class="mt-1 text-[10px]">Simpan struk ini sebagai bukti transaksi.</p>
            </div>
          </section>

          <div class="receipt-actions mt-5 flex flex-col gap-2 sm:flex-row">
            <button type="button" class="flex-1 rounded-xl bg-[#123d28] px-4 py-3 text-sm font-bold text-white" @click="printReceipt">
              Cetak Struk / Simpan PDF
            </button>
            <button type="button" class="rounded-xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-600" @click="showReceipt = false">
              Kembali
            </button>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<!--
  CSS di bawah ini hanya berisi hal yang tidak bisa dibuat dengan utility
  (keyframes, pseudo-element, transisi Vue). Warna light/dark semuanya
  memakai utility `dark:` di template.
-->
<style scoped>
/* ============ Modal masuk / keluar ============ */
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}
.modal-enter-active .modal-panel {
  transition:
    transform 0.55s cubic-bezier(0.22, 1.2, 0.36, 1),
    opacity 0.35s ease;
}
.modal-leave-active .modal-panel {
  transition:
    transform 0.28s cubic-bezier(0.4, 0, 1, 1),
    opacity 0.25s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
.modal-enter-from .modal-panel {
  opacity: 0;
  transform: translateY(40px) scale(0.94);
}
.modal-leave-to .modal-panel {
  opacity: 0;
  transform: translateY(24px) scale(0.97);
}

/* ============ Header (hijau gelap, cocok untuk light & dark) ============ */
.header-aurora {
  background: linear-gradient(
    120deg,
    #0b2f1d,
    #14573a 45%,
    #0e3d28 70%,
    #0b2f1d
  );
  background-size: 220% 220%;
  animation: aurora 14s ease-in-out infinite;
}
.header-grid {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(
    rgba(255, 255, 255, 0.14) 1px,
    transparent 1px
  );
  background-size: 16px 16px;
  mask-image: linear-gradient(90deg, transparent 30%, #000 100%);
  -webkit-mask-image: linear-gradient(90deg, transparent 30%, #000 100%);
  opacity: 0.5;
}
.orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(2px);
}
.orb-a {
  width: 10rem;
  height: 10rem;
  right: -2.5rem;
  top: -4rem;
  background: rgba(255, 255, 255, 0.06);
  animation: drift 9s ease-in-out infinite;
}
.orb-b {
  width: 9rem;
  height: 9rem;
  right: 5rem;
  bottom: -6rem;
  background: rgba(110, 231, 183, 0.12);
  animation: drift 11s ease-in-out infinite reverse;
}
.cart-badge {
  animation: bob 3.6s ease-in-out infinite;
}
.close-btn {
  transition:
    transform 0.35s cubic-bezier(0.3, 1.4, 0.5, 1),
    background-color 0.2s;
}
.close-btn:hover {
  transform: rotate(90deg);
}

/* ============ Scrollbar ============ */
.scroll-soft {
  scrollbar-width: thin;
  scrollbar-color: rgba(29, 90, 42, 0.45) transparent;
}

/* ============ Skeleton (warna dasar dari utility, kilau dari sini) ============ */
.skeleton {
  position: relative;
  overflow: hidden;
}
.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    100deg,
    transparent 30%,
    rgba(255, 255, 255, 0.28) 50%,
    transparent 70%
  );
  transform: translateX(-100%);
  animation: sweep 1.4s ease-in-out infinite;
}

/* ============ Reveal ============ */
.reveal {
  opacity: 0;
  transform: translateY(22px);
  animation: reveal 0.7s cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0s) forwards;
}
.reveal-item {
  opacity: 0;
  transform: translateX(-14px);
  animation: reveal-x 0.55s cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0s) forwards;
}
.item-row {
  transition:
    background-color 0.2s ease,
    padding 0.25s ease;
}
.item-row:hover {
  padding-left: 0.5rem;
  padding-right: 0.5rem;
  border-radius: 0.75rem;
}

/* ============ Hero (warna dari utility) ============ */
.hero-blob {
  position: absolute;
  border-radius: 9999px;
  filter: blur(30px);
  pointer-events: none;
}
.hero-blob-a {
  width: 11rem;
  height: 11rem;
  left: -3rem;
  top: -3rem;
  animation: drift 10s ease-in-out infinite;
}
.hero-blob-b {
  width: 12rem;
  height: 12rem;
  right: -3.5rem;
  bottom: -4rem;
  animation: drift 13s ease-in-out infinite reverse;
}

.check-pop {
  animation: check-pop 0.8s cubic-bezier(0.2, 1.5, 0.4, 1) 0.25s both;
}
.check-draw {
  stroke-dasharray: 28;
  stroke-dashoffset: 28;
  animation: draw 0.55s ease-out 0.75s forwards;
}
.ring {
  position: absolute;
  inset: 0;
  border-radius: 9999px;
  border: 2px solid rgba(52, 211, 153, 0.55);
  opacity: 0;
  animation: ring 2.6s ease-out infinite;
}
.ring-1 {
  animation-delay: 1s;
}
.ring-2 {
  animation-delay: 1.9s;
}

.spark {
  position: absolute;
  width: 8px;
  height: 8px;
  border-radius: 9999px;
  opacity: 0;
  animation: burst 1.6s ease-out 0.9s forwards;
}
.spark-1 {
  left: 50%;
  top: 18%;
  background: #34d399;
  --x: -120px;
  --y: -10px;
}
.spark-2 {
  left: 50%;
  top: 18%;
  background: #a3e635;
  --x: 120px;
  --y: -20px;
}
.spark-3 {
  left: 50%;
  top: 22%;
  background: #fbbf24;
  --x: -80px;
  --y: 40px;
}
.spark-4 {
  left: 50%;
  top: 22%;
  background: #2dd4bf;
  --x: 90px;
  --y: 46px;
}
.spark-5 {
  left: 50%;
  top: 16%;
  background: #86efac;
  --x: -40px;
  --y: -50px;
}
.spark-6 {
  left: 50%;
  top: 16%;
  background: #fde68a;
  --x: 46px;
  --y: -56px;
}

/* ============ Status ============ */
.live-dot {
  width: 8px;
  height: 8px;
  border-radius: 9999px;
  background: currentColor;
  animation: blink 1.8s ease-in-out infinite;
}
.step-current {
  animation: step-glow 2s ease-in-out infinite;
}

/* ============ Pembayaran ============ */
.qris-frame {
  position: relative;
  overflow: hidden;
  box-shadow: inset 0 0 0 1px rgba(23, 97, 59, 0.12);
}
.scan-line {
  position: absolute;
  left: 8%;
  right: 8%;
  height: 2px;
  z-index: 20;
  border-radius: 9999px;
  background: linear-gradient(90deg, transparent, #34d399, transparent);
  box-shadow: 0 0 14px 2px rgba(52, 211, 153, 0.7);
  animation: scan 3.2s ease-in-out infinite;
  pointer-events: none;
}
.upload-icon {
  animation: bob 2.8s ease-in-out infinite;
}

.shine-btn {
  position: relative;
  overflow: hidden;
}
.shine-btn::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.32) 50%,
    transparent 70%
  );
  transform: translateX(-120%);
}
.shine-btn:not(:disabled):hover::after {
  transform: translateX(120%);
  transition: transform 0.8s ease;
}

/* ============ Transisi kecil ============ */
.slide-fade-enter-active,
.slide-fade-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.slide-fade-enter-from,
.slide-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
.shake {
  animation: shake 0.45s ease;
}
.pop {
  animation: pop 0.4s cubic-bezier(0.2, 1.6, 0.4, 1);
}

/* ============ Keyframes ============ */
@keyframes aurora {
  0%,
  100% {
    background-position: 0% 50%;
  }
  50% {
    background-position: 100% 50%;
  }
}
@keyframes drift {
  0%,
  100% {
    transform: translate(0, 0) scale(1);
  }
  50% {
    transform: translate(-14px, 12px) scale(1.08);
  }
}
@keyframes bob {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-3px);
  }
}
@keyframes sweep {
  to {
    transform: translateX(100%);
  }
}
@keyframes reveal {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@keyframes reveal-x {
  to {
    opacity: 1;
    transform: translateX(0);
  }
}
@keyframes check-pop {
  0% {
    transform: scale(0) rotate(-30deg);
  }
  100% {
    transform: scale(1) rotate(0);
  }
}
@keyframes draw {
  to {
    stroke-dashoffset: 0;
  }
}
@keyframes ring {
  0% {
    transform: scale(1);
    opacity: 0.6;
  }
  100% {
    transform: scale(1.9);
    opacity: 0;
  }
}
@keyframes burst {
  0% {
    opacity: 1;
    transform: translate(0, 0) scale(1);
  }
  100% {
    opacity: 0;
    transform: translate(var(--x), var(--y)) scale(0.2);
  }
}
@keyframes blink {
  0%,
  100% {
    opacity: 1;
    transform: scale(1);
  }
  50% {
    opacity: 0.35;
    transform: scale(0.7);
  }
}
@keyframes step-glow {
  0%,
  100% {
    box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.5);
  }
  50% {
    box-shadow: 0 0 0 8px rgba(52, 211, 153, 0);
  }
}
@keyframes scan {
  0%,
  100% {
    top: 10%;
    opacity: 0;
  }
  10%,
  90% {
    opacity: 1;
  }
  50% {
    top: 90%;
  }
}
@keyframes shake {
  0%,
  100% {
    transform: translateX(0);
  }
  20% {
    transform: translateX(-7px);
  }
  40% {
    transform: translateX(6px);
  }
  60% {
    transform: translateX(-4px);
  }
  80% {
    transform: translateX(3px);
  }
}
@keyframes pop {
  0% {
    transform: scale(0.4);
  }
  100% {
    transform: scale(1);
  }
}

/* ============ Hormati preferensi gerak ============ */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
  }
  .reveal,
  .reveal-item {
    opacity: 1;
    transform: none;
  }
  .check-draw {
    stroke-dashoffset: 0;
  }
}

/* ============ STRUK THERMAL CUSTOMER ============ */
@media print {
  @page {
    size: 80mm auto;
    margin: 4mm;
  }

  :global(html),
  :global(body) {
    background: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  :global(body *) {
    visibility: hidden !important;
  }

  .receipt-overlay,
  .receipt-overlay * {
    visibility: visible !important;
  }

  .receipt-overlay {
    position: absolute !important;
    top: 0 !important;
    left: 50% !important;
    display: block !important;
    width: 72mm !important;
    overflow: visible !important;
    padding: 0 !important;
    transform: translateX(-50%) !important;
    background: #fff !important;
  }

  .receipt-dialog {
    width: 72mm !important;
    max-width: 72mm !important;
    margin: 0 auto !important;
    padding: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
  }

  .receipt-paper {
    width: 72mm !important;
    max-width: 72mm !important;
    margin: 0 auto !important;
    padding: 0 !important;
    color: #000 !important;
    background: #fff !important;
  }

  .receipt-actions {
    display: none !important;
  }
}

</style>
