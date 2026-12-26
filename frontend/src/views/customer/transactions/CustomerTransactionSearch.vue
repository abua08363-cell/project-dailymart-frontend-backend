<script setup>
import { ref } from "vue";
import CustomerTransactions from "./CustomerTransactions.vue";

defineEmits(["close"]);

const orderNumber = ref("");
const customerPhone = ref("");
const showDetail = ref(false);
const errorMessage = ref("");

function searchTransaction() {
  if (!orderNumber.value.trim() || !customerPhone.value.trim()) {
    errorMessage.value = "Nomor pesanan dan nomor HP wajib diisi.";
    return;
  }

  errorMessage.value = "";
  showDetail.value = true;
}
</script>

<template>
  <Transition name="modal">
    <div
      v-if="!showDetail"
      class="fixed inset-0 z-[75] flex items-center justify-center bg-black/65 p-3 backdrop-blur-sm sm:p-6"
      @click.self="$emit('close')"
    >
      <section
        class="w-full max-w-2xl overflow-hidden rounded-3xl border border-[#dce9dc] bg-white shadow-2xl dark:border-[#315840] dark:bg-[#10251a]"
      >
        <header class="relative overflow-hidden bg-gradient-to-r from-[#123d28] to-[#17613b] px-6 py-7 text-white sm:px-9 sm:py-8">
          <button
            type="button"
            aria-label="Tutup"
            class="absolute right-5 top-5 flex h-9 w-9 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-xl transition hover:bg-white/20"
            @click="$emit('close')"
          >
            ×
          </button>

          <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-2xl">
            📦
          </div>

          <h2 class="text-2xl font-extrabold sm:text-3xl">Transaksi Saya</h2>
          <p class="mt-2 max-w-lg text-sm leading-relaxed text-emerald-100">
            Masukkan nomor pesanan dan nomor HP yang digunakan saat checkout
            untuk melihat status pesanan dan memberikan ulasan.
          </p>
        </header>

        <form class="space-y-5 px-6 py-7 sm:px-9 sm:py-8" @submit.prevent="searchTransaction">
          <div>
            <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-200">
              Nomor Pesanan
            </label>
            <input
              v-model="orderNumber"
              type="text"
              required
              placeholder="Masukkan nomor pesanan"
              class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3.5 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-white"
            />
          </div>

          <div>
            <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-200">
              Nomor HP / WhatsApp
            </label>
            <input
              v-model="customerPhone"
              type="tel"
              required
              placeholder="Masukkan nomor HP saat checkout"
              class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3.5 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-white"
            />
          </div>

          <p v-if="errorMessage" class="text-sm font-medium text-red-600">
            {{ errorMessage }}
          </p>

          <button
            type="submit"
            class="w-full rounded-xl bg-[#123d28] px-5 py-4 text-sm font-bold text-white shadow-lg shadow-[#123d28]/20 transition hover:bg-[#17613b] active:scale-[0.98]"
          >
            Cari Transaksi
          </button>

          <p class="text-center text-xs text-gray-400 dark:text-gray-500">
            DailyMart · Belanja mudah setiap hari
          </p>
        </form>
      </section>
    </div>
  </Transition>

  <CustomerTransactions
    v-if="showDetail"
    :order-number="orderNumber.trim()"
    :customer-phone="customerPhone.trim()"
    @close="showDetail = false"
  />
</template>
