<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  fetchOrder,
  updateOrderStatus,
  fetchOrderPaymentProof,
  archiveOrder,
} from "../../../api/orders";

const route = useRoute();
const router = useRouter();

const order = ref(null);
const loading = ref(false);
const saving = ref(false);
const archiving = ref(false);
const errorMessage = ref("");
const successMessage = ref("");
const proofUrl = ref("");
const proofError = ref("");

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

function statusLabel(status) {
  const labels = {
    pending: "Menunggu",
    processing: "Diproses",
    shipped: "Dikirim",
    completed: "Selesai",
    cancelled: "Dibatalkan",
  };

  return labels[status] || status || "-";
}

function statusClass(status) {
  const classes = {
    pending: "bg-amber-50 text-amber-800 ring-amber-200",
    processing: "bg-blue-50 text-blue-800 ring-blue-200",
    shipped: "bg-violet-50 text-violet-800 ring-violet-200",
    completed: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    cancelled: "bg-red-50 text-red-800 ring-red-200",
  };

  return classes[status] || "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200";
}

function statusDot(status) {
  const dots = {
    pending: "bg-amber-500",
    processing: "bg-blue-500",
    shipped: "bg-violet-500",
    completed: "bg-emerald-500",
    cancelled: "bg-red-500",
  };

  return dots[status] || "bg-slate-400";
}

function paymentLabel(status) {
  const labels = {
    unpaid: "Belum dibayar",
    pending_verification: "Menunggu verifikasi",
    paid: "Sudah dibayar",
    rejected: "Bukti ditolak",
    cod_due: "COD belum dibayar",
    refunded: "Dikembalikan",
  };

  return labels[status] || status || "-";
}

function paymentClass(status) {
  const classes = {
    unpaid: "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200",
    pending_verification: "bg-amber-50 text-amber-800 ring-amber-200",
    paid: "bg-emerald-50 text-emerald-800 ring-emerald-200",
    rejected: "bg-red-50 text-red-800 ring-red-200",
    cod_due: "bg-sky-50 text-sky-800 ring-sky-200",
    refunded: "bg-violet-50 text-violet-800 ring-violet-200",
  };

  return classes[status] || "bg-slate-100 dark:bg-[#10251A] text-slate-700 dark:text-[#D1E3D5] ring-slate-200";
}

function paymentMethodLabel(method) {
  if (method === "qris") return "QRIS";
  if (method === "bank_transfer") return "Transfer Bank";

  return "COD";
}

function printReceipt() {
  window.print();
}

async function loadDetail() {
  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await fetchOrder(route.params.id);

    order.value = {
      ...response.data,
      edit_order_status: response.data.order_status,
      edit_payment_status: response.data.payment_status,
    };

    if (proofUrl.value) {
      URL.revokeObjectURL(proofUrl.value);
      proofUrl.value = "";
    }

    proofError.value = "";

    if (response.data.payment_proof_path) {
      try {
        const proof = await fetchOrderPaymentProof(response.data.id);
        proofUrl.value = URL.createObjectURL(proof);
      } catch {
        proofError.value = "Bukti pembayaran gagal dimuat.";
      }
    }
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal mengambil detail pesanan.";
  } finally {
    loading.value = false;
  }
}

async function handleArchiveOrder() {
  if (!order.value || archiving.value) return;

  const confirmed = window.confirm(
    `Hapus permanen pesanan ${order.value.order_number}? Detail barang dan bukti pembayaran pesanan ini juga akan dihapus. Tindakan ini tidak dapat dibatalkan.`,
  );

  if (!confirmed) return;

  archiving.value = true;
  errorMessage.value = "";

  try {
    const response = await archiveOrder(order.value.id);

    window.alert(response.message || "Pesanan berhasil dihapus.");
    router.push({ name: "orders.index" });
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal menghapus pesanan.";
  } finally {
    archiving.value = false;
  }
}

async function saveOrderStatus() {
  if (!order.value) return;

  saving.value = true;
  errorMessage.value = "";
  successMessage.value = "";

  try {
    const changes = {};

    if (order.value.edit_order_status !== order.value.order_status) {
      changes.order_status = order.value.edit_order_status;
    }

    if (order.value.edit_payment_status !== order.value.payment_status) {
      changes.payment_status = order.value.edit_payment_status;
    }

    if (Object.keys(changes).length === 0) {
      successMessage.value = "Tidak ada perubahan status.";
      return;
    }

    const response = await updateOrderStatus(order.value.id, changes);

    order.value = {
      ...response.data,
      edit_order_status: response.data.order_status,
      edit_payment_status: response.data.payment_status,
    };

    successMessage.value = "Status pesanan berhasil diperbarui.";
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message || "Gagal menyimpan perubahan status.";
  } finally {
    saving.value = false;
  }
}

onMounted(loadDetail);

onBeforeUnmount(() => {
  if (proofUrl.value) {
    URL.revokeObjectURL(proofUrl.value);
  }
});
</script>

<template>
  <div class="w-full">
    <!-- Header -->
    <div class="mb-6">
      <nav class="mb-2 text-sm text-slate-500 dark:text-[#91AA98]" aria-label="Breadcrumb">
        <button
          type="button"
          class="hover:text-emerald-700 dark:hover:text-emerald-300 focus:outline-none focus-visible:underline transition-colors duration-200"
          @click="router.push({ name: 'orders.index' })"
        >
          Pesanan
        </button>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="text-slate-700 dark:text-[#D1E3D5]">Detail</span>
      </nav>

      <div
        class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
      >
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]">
            Detail Pesanan
          </h1>
          <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
            Informasi lengkap dan pengelolaan pesanan pelanggan.
          </p>
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-[#D1E3D5] shadow-sm transition hover:bg-emerald-50 dark:hover:bg-[#153322] focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2"
            @click="router.push({ name: 'orders.index' })"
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
          </button>

          <button
            v-if="order && !loading"
            type="button"
            class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
            @click="printReceipt"
          >
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
              <path d="M5 7V3h10v4M5 14H3V8h14v6h-2M5 11h10v6H5z" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Cetak Struk
          </button>

          <button
            v-if="order && !loading"
            type="button"
            :disabled="archiving"
            class="inline-flex items-center rounded-lg border border-red-200 bg-white dark:bg-[#0B1B12] px-3.5 py-2 text-sm font-medium text-red-600 shadow-sm transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            @click="handleArchiveOrder"
          >
            {{ archiving ? "Menghapus..." : "Hapus pesanan" }}
          </button>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div
      v-if="loading"
      class="animate-pulse space-y-5"
      aria-busy="true"
      aria-label="Memuat detail pesanan"
    >
      <div class="h-24 rounded-xl bg-slate-200"></div>
      <div class="grid gap-5 lg:grid-cols-2">
        <div class="h-72 rounded-xl bg-slate-200"></div>
        <div class="h-72 rounded-xl bg-slate-200"></div>
      </div>
    </div>

    <!-- Error saat memuat -->
    <div
      v-else-if="errorMessage && !order"
      role="alert"
      class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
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

    <div v-else-if="order" class="space-y-5">
      <!-- Ringkasan pesanan -->
      <div
        class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm sm:p-6"
      >
        <div class="flex flex-wrap items-center justify-between gap-4">
          <div>
            <p class="text-sm text-slate-500 dark:text-[#91AA98]">Nomor pesanan</p>
            <h2
              class="mt-1 font-mono text-xl font-semibold tracking-tight text-slate-900 dark:text-[#F0F7F1]"
            >
              {{ order.order_number }}
            </h2>
            <p class="mt-1.5 text-sm text-slate-500 dark:text-[#91AA98]">
              {{ formatDate(order.created_at) }}
            </p>
          </div>

          <div class="flex flex-wrap gap-2">
            <span
              class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
              :class="statusClass(order.order_status)"
            >
              <span
                class="h-1.5 w-1.5 rounded-full"
                :class="statusDot(order.order_status)"
              ></span>
              {{ statusLabel(order.order_status) }}
            </span>

            <span
              class="inline-flex rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
              :class="paymentClass(order.payment_status)"
            >
              {{ paymentLabel(order.payment_status) }}
            </span>
          </div>
        </div>
      </div>

      <div class="grid gap-5 lg:grid-cols-2">
        <!-- Kolom kiri -->
        <div class="space-y-5">
          <section
            class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm sm:p-6"
          >
            <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
              Informasi pelanggan
            </h2>

            <dl class="mt-5 space-y-4 text-sm">
              <div>
                <dt class="text-slate-500 dark:text-[#91AA98]">Nama pelanggan</dt>
                <dd class="mt-1 font-medium text-slate-900 dark:text-[#F0F7F1]">
                  {{ order.customer_name }}
                </dd>
              </div>
              <div>
                <dt class="text-slate-500 dark:text-[#91AA98]">Nomor telepon</dt>
                <dd class="mt-1 font-medium tabular-nums text-slate-900 dark:text-[#F0F7F1]">
                  {{ order.customer_phone }}
                </dd>
              </div>
              <div>
                <dt class="text-slate-500 dark:text-[#91AA98]">Alamat pengiriman</dt>
                <dd class="mt-1 leading-relaxed text-slate-900 dark:text-[#F0F7F1]">
                  {{ order.shipping_address }}
                </dd>
              </div>
              <div>
                <dt class="text-slate-500 dark:text-[#91AA98]">Catatan pelanggan</dt>
                <dd class="mt-1 text-slate-900 dark:text-[#F0F7F1]">{{ order.notes || "-" }}</dd>
              </div>
            </dl>
          </section>

          <section
            class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm sm:p-6"
          >
            <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
              Rincian produk
            </h2>

            <ul class="mt-3 divide-y divide-slate-100">
              <li
                v-for="item in order.items || []"
                :key="item.id"
                class="flex justify-between gap-4 py-3"
              >
                <div class="min-w-0">
                  <p class="text-sm font-medium text-slate-900 dark:text-[#F0F7F1]">
                    {{ item.product_name }}
                  </p>
                  <p class="mt-0.5 text-xs tabular-nums text-slate-500 dark:text-[#91AA98]">
                    {{ item.quantity }} &times; {{ formatPrice(item.price) }}
                  </p>
                </div>
                <p
                  class="shrink-0 text-sm font-semibold tabular-nums text-slate-900 dark:text-[#F0F7F1]"
                >
                  {{ formatPrice(item.subtotal) }}
                </p>
              </li>
            </ul>

            <dl class="mt-2 space-y-2.5 border-t border-slate-200 dark:border-[#244632] pt-4 text-sm">
              <div class="flex justify-between text-slate-600">
                <dt>Subtotal</dt>
                <dd class="tabular-nums">{{ formatPrice(order.subtotal) }}</dd>
              </div>
              <div class="flex justify-between text-slate-600">
                <dt>Ongkos kirim</dt>
                <dd class="tabular-nums">
                  {{ formatPrice(order.shipping_cost) }}
                </dd>
              </div>
              <div
                class="flex justify-between border-t border-slate-200 dark:border-[#244632] pt-3 text-base font-semibold text-slate-900 dark:text-[#F0F7F1]"
              >
                <dt>Total pembayaran</dt>
                <dd class="tabular-nums text-emerald-700">
                  {{ formatPrice(order.total) }}
                </dd>
              </div>
            </dl>
          </section>
        </div>

        <!-- Kolom kanan -->
        <div class="space-y-5">
          <section
            class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm sm:p-6"
          >
            <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
              Kelola status pesanan
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
              Perbarui status pesanan dan pembayaran setelah melakukan
              pemeriksaan.
            </p>

            <div
              v-if="errorMessage"
              role="alert"
              class="mt-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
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

            <div
              v-if="successMessage"
              role="status"
              class="mt-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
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

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
              <div>
                <label
                  for="order-status"
                  class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  Status pesanan
                </label>
                <select
                  id="order-status"
                  v-model="order.edit_order_status"
                  class="block w-full rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2.5 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
                  <option value="pending">Menunggu</option>
                  <option value="processing">Diproses</option>
                  <option value="shipped">Dikirim</option>
                  <option value="completed">Selesai</option>
                  <option value="cancelled">Dibatalkan</option>
                </select>
              </div>

              <div>
                <label
                  for="payment-status"
                  class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-[#D1E3D5]"
                >
                  Status pembayaran
                </label>
                <select
                  id="payment-status"
                  v-model="order.edit_payment_status"
                  class="block w-full rounded-lg border border-slate-300 bg-white dark:bg-[#0B1B12] px-3.5 py-2.5 text-sm text-slate-900 dark:text-[#F0F7F1] shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"
                >
                  <template v-if="order.payment_method === 'cod'">
                    <option value="cod_due">COD Belum Dibayar</option>
                    <option value="paid">Sudah Dibayar</option>
                  </template>

                  <template v-else>
                    <option
                      v-if="order.payment_status === 'unpaid'"
                      value="unpaid"
                      disabled
                    >
                      Belum Dibayar
                    </option>
                    <option
                      v-if="order.payment_status === 'pending_verification'"
                      value="pending_verification"
                      disabled
                    >
                      Menunggu Verifikasi
                    </option>
                    <option
                      v-if="order.payment_status === 'rejected'"
                      value="rejected"
                      disabled
                    >
                      Bukti Ditolak
                    </option>
                    <option
                      v-if="order.payment_status === 'pending_verification'"
                      value="paid"
                    >
                      Setujui Pembayaran
                    </option>
                    <option
                      v-if="order.payment_status === 'pending_verification'"
                      value="rejected"
                    >
                      Tolak Pembayaran
                    </option>
                    <option
                      v-if="order.payment_status === 'paid'"
                      value="paid"
                      disabled
                    >
                      Sudah Dibayar
                    </option>
                    <option
                      v-if="order.payment_status === 'paid'"
                      value="refunded"
                    >
                      Dikembalikan
                    </option>
                    <option
                      v-if="order.payment_status === 'refunded'"
                      value="refunded"
                      disabled
                    >
                      Dikembalikan
                    </option>
                  </template>
                </select>
              </div>
            </div>

            <div class="mt-5 flex justify-end border-t border-slate-100 pt-5">
              <button
                type="button"
                :disabled="saving"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                @click="saveOrderStatus"
              >
                <svg
                  v-if="saving"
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
                {{ saving ? "Menyimpan..." : "Simpan perubahan" }}
              </button>
            </div>
          </section>

          <section
            class="rounded-xl border border-slate-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] p-5 shadow-sm sm:p-6"
          >
            <h2 class="text-base font-semibold text-slate-900 dark:text-[#F0F7F1]">
              Bukti pembayaran
            </h2>

            <p class="mt-1 text-sm text-slate-500 dark:text-[#91AA98]">
              Metode pembayaran:
              <span class="font-medium text-slate-700 dark:text-[#D1E3D5]">{{
                paymentMethodLabel(order.payment_method)
              }}</span>
            </p>

            <div v-if="proofUrl" class="mt-4">
              <img
                :src="proofUrl"
                alt="Bukti pembayaran pelanggan"
                class="max-h-[500px] w-full rounded-lg border border-slate-200 dark:border-[#244632] bg-slate-50 dark:bg-[#10251A] object-contain"
              />
              <a
                :href="proofUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-emerald-700 hover:text-emerald-900 transition-colors duration-200"
              >
                Buka gambar ukuran penuh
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
                  <path d="M8 5h7v7M15 5 6 14" />
                </svg>
              </a>
            </div>

            <p v-else-if="proofError" class="mt-4 text-sm text-red-600">
              {{ proofError }}
            </p>

            <p
              v-else
              class="mt-4 rounded-lg bg-slate-50 dark:bg-[#10251A] px-4 py-6 text-center text-sm text-slate-500 dark:text-[#91AA98]"
            >
              Belum ada bukti pembayaran yang dikirim pelanggan.
            </p>
          </section>
        </div>
      </div>
    </div>

    <!-- STRUK CETAK THERMAL 80 MM -->
    <section v-if="order" class="receipt-print" aria-label="Struk pembelian DailyMart">
      <header class="receipt-center">
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          class="receipt-logo"
        />
        <h1>DailyMart</h1>
        <p>GROCERY STORE</p>
        <div class="receipt-divider"></div>
        <p>STRUK PEMBELIAN</p>
      </header>

      <div class="receipt-meta">
        <div><span>No. Pesanan</span><strong>{{ order.order_number }}</strong></div>
        <div><span>Tanggal</span><strong>{{ formatDate(order.created_at) }}</strong></div>
        <div><span>Pelanggan</span><strong>{{ order.customer_name }}</strong></div>
        <div><span>Telepon</span><strong>{{ order.customer_phone }}</strong></div>
        <div><span>Alamat</span><strong>{{ order.shipping_address }}</strong></div>
      </div>

      <div class="receipt-divider"></div>

      <div class="receipt-items">
        <div v-for="item in order.items || []" :key="item.id" class="receipt-item">
          <strong>{{ item.product_name }}</strong>
          <div class="receipt-item-detail">
            <span>{{ item.quantity }} x {{ formatPrice(item.price) }}</span>
            <strong>{{ formatPrice(item.subtotal) }}</strong>
          </div>
        </div>
      </div>

      <div class="receipt-divider"></div>

      <div class="receipt-total">
        <div><span>Subtotal</span><strong>{{ formatPrice(order.subtotal) }}</strong></div>
        <div><span>Ongkos kirim</span><strong>{{ formatPrice(order.shipping_cost) }}</strong></div>
        <div class="receipt-grand-total">
          <span>TOTAL</span><strong>{{ formatPrice(order.total) }}</strong>
        </div>
      </div>

      <div class="receipt-divider"></div>

      <div class="receipt-meta">
        <div><span>Metode bayar</span><strong>{{ paymentMethodLabel(order.payment_method) }}</strong></div>
        <div><span>Status bayar</span><strong>{{ paymentLabel(order.payment_status) }}</strong></div>
        <div><span>Status pesanan</span><strong>{{ statusLabel(order.order_status) }}</strong></div>
      </div>

      <footer class="receipt-center receipt-thanks">
        <div class="receipt-divider"></div>
        <strong>TERIMA KASIH</strong>
        <p>Sudah berbelanja di DailyMart.</p>
        <p>Simpan struk ini sebagai bukti pembelian.</p>
        <p class="receipt-code">{{ order.order_number }}</p>
        <p>Selamat berbelanja kembali!</p>
      </footer>
    </section>
  </div>
</template>

<style>
.receipt-print {
  display: none;
}

@media print {
  @page {
    size: 80mm auto;
    margin: 4mm;
  }

  html,
  body {
    width: 80mm !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    background: #fff !important;
  }

  body * {
    visibility: hidden !important;
  }

  .receipt-print,
  .receipt-print * {
    visibility: visible !important;
  }

  .receipt-print {
    display: block !important;
    position: absolute !important;
    top: 0 !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    width: 72mm !important;
    padding: 0 !important;
    color: #000 !important;
    background: #fff !important;
    font-family: Arial, Helvetica, sans-serif !important;
    font-size: 10px !important;
    line-height: 1.45 !important;
  }

  .receipt-center {
    text-align: center;
  }

  .receipt-logo {
    display: block;
    width: 17mm;
    height: 17mm;
    margin: 0 auto 5px;
    border-radius: 50%;
    object-fit: cover;
  }

  .receipt-center h1 {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
  }

  .receipt-center p {
    margin: 2px 0;
  }

  .receipt-center h1 + p {
    font-size: 8px;
    letter-spacing: 2px;
    font-weight: bold;
  }

  .receipt-divider {
    margin: 9px 0;
    border-top: 1px dashed #555;
  }

  .receipt-meta > div,
  .receipt-total > div {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin: 4px 0;
  }

  .receipt-meta strong,
  .receipt-total strong {
    max-width: 58%;
    text-align: right;
    overflow-wrap: anywhere;
  }

  .receipt-items {
    margin: 8px 0;
  }

  .receipt-item {
    margin: 7px 0;
    overflow-wrap: anywhere;
  }

  .receipt-item-detail {
    display: flex;
    justify-content: space-between;
    gap: 8px;
  }

  .receipt-grand-total {
    margin-top: 8px !important;
    padding-top: 7px;
    border-top: 1px solid #000;
    font-size: 13px;
    font-weight: 800;
  }

  .receipt-thanks {
    margin-top: 12px;
    font-size: 9px;
  }

  .receipt-code {
    margin-top: 10px !important;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 1px;
    overflow-wrap: anywhere;
  }
}
</style>
