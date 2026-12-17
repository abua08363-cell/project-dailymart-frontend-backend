<template>
  <Transition name="fade">
    <div
      v-if="orderSuccess"
      class="fixed inset-0 z-[65] flex items-center justify-center p-4"
    >
      <button
        type="button"
        aria-label="Tutup"
        class="absolute inset-0 h-full w-full cursor-default bg-black/50"
        @click="$emit('close')"
      ></button>

      <div
        class="modal relative z-10 w-full max-w-sm rounded-3xl bg-white p-8 text-center shadow-2xl"
      >
        <div
          class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-[#eaf5e1] text-5xl"
        >
          🎉
        </div>

        <h2 class="mt-5 text-xl font-extrabold text-[#1d5a2a]">
          Pesanan Berhasil!
        </h2>

        <p class="mt-2 text-sm text-gray-600">
          Terima kasih sudah berbelanja di Daily Mart. Pesanan Anda sedang kami
          proses.
        </p>

        <div
          v-if="orderNumber || orderSuccess._total"
          class="mt-4 rounded-xl bg-[#f3f7ee] p-4 text-xs"
        >
          <p v-if="orderNumber" class="text-gray-500">
            Nomor pesanan
            <b class="ml-1 text-[#1f2a1f]">{{ orderNumber }}</b>
          </p>

          <p v-if="orderSuccess._total" class="mt-1 text-gray-500">
            Total
            <b class="ml-1 text-[#1d5a2a]">
              {{ formatPrice(orderSuccess._total) }}
            </b>
          </p>
          <p class="mt-2 text-gray-500">
            Metode pembayaran:
            <b class="ml-1 text-[#1f2a1f]">
              {{
                { qris: "QRIS", bank_transfer: "Transfer Bank", cod: "COD" }[
                  orderSuccess.payment_method
                ] || "Belum dipilih"
              }}
            </b>
          </p>
          <p class="mt-1 text-gray-500">
            Status pembayaran:
            <b class="ml-1 text-[#1d5a2a]">
              {{
                {
                  unpaid: "Menunggu pembayaran",
                  pending_verification: "Menunggu verifikasi",
                  paid: "Sudah dibayar",
                  rejected: "Pembayaran ditolak",
                  cod_due: "Bayar saat barang diterima",
                  refunded: "Dikembalikan",
                }[orderSuccess.payment_status] || "Belum diketahui"
              }}
            </b>
          </p>
        </div>

        <p
          v-if="orderSuccess.payment_method === 'cod'"
          class="mt-3 rounded-xl bg-blue-50 p-3 text-left text-xs text-blue-800"
        >
          Siapkan pembayaran saat pesanan diterima.
        </p>
        <p
          v-else
          class="mt-3 rounded-xl bg-amber-50 p-3 text-left text-xs text-amber-800"
        >
          Buka menu <b>Transaksi Saya</b> untuk melihat pesanan dan mengirim
          bukti pembayaran. Detail QRIS atau rekening toko perlu disediakan oleh
          pihak toko.
        </p>

        <button
          type="button"
          class="mt-6 w-full rounded-xl bg-[#1d5a2a] py-3 text-sm font-bold text-white hover:bg-[#256f34]"
          @click="$emit('continue-shopping')"
        >
          Lanjut Belanja
        </button>
      </div>
    </div>
  </Transition>
</template>

<script setup>
defineProps({
  orderSuccess: { type: Object, default: null },
  orderNumber: { type: [String, Number], default: null },
  formatPrice: { type: Function, required: true },
});

defineEmits(["close", "continue-shopping"]);
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.modal {
  animation: rise 0.25s ease-out;
}

@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .modal {
    animation: none;
  }
}
</style>
