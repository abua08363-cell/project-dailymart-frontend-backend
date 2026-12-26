<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import CustomerTransactions from "./CustomerTransactions.vue";

const router = useRouter();

const orderNumber = ref("");
const customerPhone = ref("");
const showDetail = ref(false);

function searchTransaction() {
  if (!orderNumber.value.trim() || !customerPhone.value.trim()) return;
  showDetail.value = true;
}
</script>

<template>
  <main class="flex min-h-screen items-center justify-center bg-[#f3f7ef] px-4 py-10 dark:bg-[#07130c]">
    <section class="w-full max-w-lg overflow-hidden rounded-3xl border border-[#dce9dc] bg-white shadow-xl dark:border-[#244632] dark:bg-[#10251a]">
      <header class="bg-gradient-to-r from-[#123d28] to-[#17613b] px-7 py-8 text-white">
        <button
          type="button"
          class="mb-6 text-sm text-emerald-100 transition hover:text-white"
          @click="router.push('/')"
        >
          ← Kembali ke Beranda
        </button>

        <h1 class="text-2xl font-extrabold">Cari Transaksi</h1>
        <p class="mt-2 text-sm text-emerald-100">
          Masukkan nomor pesanan dan nomor HP untuk melihat detail pesanan,
          status pembayaran, serta memberikan ulasan.
        </p>
      </header>

      <form class="space-y-5 p-7" @submit.prevent="searchTransaction">
        <div>
          <label class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-200">
            Nomor Pesanan
          </label>
          <input
            v-model="orderNumber"
            type="text"
            required
            placeholder="Contoh: DM-20261226-XXXXXXXX"
            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-white"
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
            class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0B1B12] dark:text-white"
          />
        </div>

        <button
          type="submit"
          class="w-full rounded-xl bg-[#123d28] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-[#17613b] active:scale-[0.98]"
        >
          Cari Transaksi
        </button>
      </form>

      <footer class="border-t border-gray-100 px-7 py-4 text-center text-xs text-gray-400 dark:border-[#244632]">
        DailyMart · Belanja mudah setiap hari
      </footer>
    </section>

    <CustomerTransactions
      v-if="showDetail"
      :order-number="orderNumber.trim()"
      :customer-phone="customerPhone.trim()"
      @close="showDetail = false"
    />
  </main>
</template>
