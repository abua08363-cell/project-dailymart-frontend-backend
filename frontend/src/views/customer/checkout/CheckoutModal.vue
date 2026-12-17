<script setup>
import { computed } from "vue";

const props = defineProps({
  open: Boolean,
  form: { type: Object, required: true },
  cartCount: { type: Number, required: true },
  cartLength: { type: Number, required: true },
  cartTotal: { type: Number, required: true },
  formatPrice: { type: Function, required: true },
  checkoutError: { type: String, default: "" },
  submitting: Boolean,
  paymentSettings: { type: Object, default: null },
  paymentSettingsError: { type: String, default: "" },
});

defineEmits(["close", "submit"]);

const bankAccounts = computed(() =>
  (props.paymentSettings?.bank_accounts || []).filter(
    (account) => account.account_name && account.account_number,
  ),
);

const availableMethods = computed(() => {
  const settings = props.paymentSettings;
  if (!settings) return [];

  const methods = [];

  if (settings.qris_enabled && settings.qris_image_url) {
    methods.push("qris");
  }

  if (settings.bank_transfer_enabled && bankAccounts.value.length) {
    methods.push("bank_transfer");
  }

  if (settings.cod_enabled) {
    methods.push("cod");
  }

  return methods;
});
</script>

<template>
  <Transition name="modal" :duration="320">
    <div
      v-if="open"
      class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    >
      <button
        type="button"
        aria-label="Tutup checkout"
        class="overlay absolute inset-0 h-full w-full cursor-default bg-black/60"
        @click="$emit('close')"
      ></button>

      <div
        class="dialog relative z-10 flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-gray-200 bg-white text-gray-900 shadow-2xl dark:border-[#244632] dark:bg-[#0B1B12] dark:text-[#F0F7F1] sm:rounded-3xl"
      >
        <div
          class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-[#244632]"
        >
          <div>
            <h2
              class="text-lg font-extrabold text-[#1d5a2a] dark:text-emerald-400"
            >
              Checkout
            </h2>
            <p class="text-xs text-gray-500 dark:text-[#91AA98]">
              Lengkapi data pengiriman Anda
            </p>
          </div>

          <button
            type="button"
            class="rounded-lg px-3 py-2 text-lg text-gray-700 transition-colors duration-200 hover:bg-gray-100 dark:text-[#D1E3D5] dark:hover:bg-[#153322]"
            aria-label="Tutup"
            @click="$emit('close')"
          >
            ✕
          </button>
        </div>

        <form
          class="flex-1 space-y-4 overflow-y-auto px-6 py-5"
          @submit.prevent="$emit('submit')"
        >
          <div>
            <label
              for="co-name"
              class="mb-1 block text-xs font-bold text-gray-800 dark:text-[#D1E3D5]"
            >
              Nama lengkap
            </label>
            <input
              id="co-name"
              v-model="form.customer_name"
              type="text"
              autocomplete="name"
              placeholder="Contoh: Budi Santoso"
              class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition duration-200 focus:border-[#1d5a2a] focus:ring-2 focus:ring-[#1d5a2a]/15 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:placeholder:text-[#7F9A88] dark:focus:border-emerald-500 dark:focus:ring-emerald-500/20"
            />
          </div>

          <div>
            <label
              for="co-phone"
              class="mb-1 block text-xs font-bold text-gray-800 dark:text-[#D1E3D5]"
            >
              Nomor telepon / WhatsApp
            </label>
            <input
              id="co-phone"
              v-model="form.customer_phone"
              type="tel"
              autocomplete="tel"
              placeholder="08xxxxxxxxxx"
              class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition duration-200 focus:border-[#1d5a2a] focus:ring-2 focus:ring-[#1d5a2a]/15 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:placeholder:text-[#7F9A88] dark:focus:border-emerald-500 dark:focus:ring-emerald-500/20"
            />
          </div>

          <div>
            <label
              for="co-address"
              class="mb-1 block text-xs font-bold text-gray-800 dark:text-[#D1E3D5]"
            >
              Alamat pengiriman
            </label>
            <textarea
              id="co-address"
              v-model="form.shipping_address"
              rows="3"
              autocomplete="street-address"
              placeholder="Jalan, nomor rumah, kelurahan, kota"
              class="w-full resize-none rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition duration-200 focus:border-[#1d5a2a] focus:ring-2 focus:ring-[#1d5a2a]/15 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:placeholder:text-[#7F9A88] dark:focus:border-emerald-500 dark:focus:ring-emerald-500/20"
            ></textarea>
          </div>

          <div>
            <label
              for="co-notes"
              class="mb-1 block text-xs font-bold text-gray-800 dark:text-[#D1E3D5]"
            >
              Catatan (opsional)
            </label>
            <textarea
              id="co-notes"
              v-model="form.notes"
              rows="2"
              placeholder="Contoh: titip ke satpam"
              class="w-full resize-none rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition duration-200 focus:border-[#1d5a2a] focus:ring-2 focus:ring-[#1d5a2a]/15 dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:placeholder:text-[#7F9A88] dark:focus:border-emerald-500 dark:focus:ring-emerald-500/20"
            ></textarea>
          </div>

          <section>
            <h3
              class="mb-2 text-xs font-extrabold text-gray-800 dark:text-[#D1E3D5]"
            >
              Metode Pembayaran
            </h3>

            <Transition name="soft" mode="out-in">
              <p
                v-if="paymentSettingsError"
                class="rounded-lg bg-red-50 p-3 text-xs text-red-700 dark:bg-red-950/40 dark:text-red-200"
                role="alert"
              >
                Pengaturan pembayaran gagal dimuat. Silakan tutup checkout dan
                coba lagi.
              </p>

              <p
                v-else-if="!paymentSettings"
                class="rounded-lg bg-gray-50 p-3 text-xs text-gray-500 dark:bg-[#10251A] dark:text-[#91AA98]"
              >
                Memuat metode pembayaran...
              </p>

              <p
                v-else-if="availableMethods.length === 0"
                class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/35 dark:text-amber-200"
              >
                Belum ada metode pembayaran yang tersedia. Silakan hubungi toko.
              </p>

              <div v-else class="space-y-2">
                <label
                  v-if="availableMethods.includes('qris')"
                  class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors duration-200"
                  :class="
                    form.payment_method === 'qris'
                      ? 'border-[#1d5a2a] bg-[#f3f7ee] dark:border-emerald-500/80 dark:bg-[#153322]'
                      : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-[#244632] dark:bg-[#10251A]/60 dark:hover:bg-[#10251A]'
                  "
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="qris"
                    class="mt-1 accent-[#1d5a2a] dark:accent-emerald-500"
                  />
                  <span>
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]"
                      >QRIS</b
                    >
                    <small class="text-xs text-gray-500 dark:text-[#91AA98]">
                      Pembayaran menggunakan QRIS toko.
                    </small>
                  </span>
                </label>

                <Transition name="soft">
                  <div
                    v-if="
                      form.payment_method === 'qris' &&
                      paymentSettings?.qris_image_url
                    "
                    class="rounded-xl border border-gray-200 bg-white p-4 dark:border-[#244632] dark:bg-[#10251A]"
                  >
                    <p
                      class="mb-3 text-center text-sm font-bold text-gray-800 dark:text-[#F0F7F1]"
                    >
                      Scan QRIS untuk membayar
                    </p>
                    <img
                      :src="paymentSettings.qris_image_url"
                      alt="Kode QRIS pembayaran DailyMart"
                      class="mx-auto max-h-72 w-auto rounded-lg object-contain"
                    />
                    <p
                      class="mt-3 text-center text-xs text-gray-500 dark:text-[#91AA98]"
                    >
                      Scan menggunakan aplikasi pembayaran yang mendukung QRIS.
                    </p>
                  </div>
                </Transition>

                <label
                  v-if="availableMethods.includes('bank_transfer')"
                  class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors duration-200"
                  :class="
                    form.payment_method === 'bank_transfer'
                      ? 'border-[#1d5a2a] bg-[#f3f7ee] dark:border-emerald-500/80 dark:bg-[#153322]'
                      : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-[#244632] dark:bg-[#10251A]/60 dark:hover:bg-[#10251A]'
                  "
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="bank_transfer"
                    class="mt-1 accent-[#1d5a2a] dark:accent-emerald-500"
                  />
                  <span>
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]"
                      >Transfer Bank</b
                    >
                    <small class="text-xs text-gray-500 dark:text-[#91AA98]">
                      Pilih rekening tujuan transfer.
                    </small>
                  </span>
                </label>

                <label
                  v-if="availableMethods.includes('cod')"
                  class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors duration-200"
                  :class="
                    form.payment_method === 'cod'
                      ? 'border-[#1d5a2a] bg-[#f3f7ee] dark:border-emerald-500/80 dark:bg-[#153322]'
                      : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-[#244632] dark:bg-[#10251A]/60 dark:hover:bg-[#10251A]'
                  "
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="cod"
                    class="mt-1 accent-[#1d5a2a] dark:accent-emerald-500"
                  />
                  <span>
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]">
                      COD (Bayar di Tempat)
                    </b>
                    <small class="text-xs text-gray-500 dark:text-[#91AA98]">
                      Bayar saat pesanan diterima.
                    </small>
                  </span>
                </label>
              </div>
            </Transition>

            <Transition name="soft">
              <div
                v-if="
                  form.payment_method === 'bank_transfer' && bankAccounts.length
                "
                class="mt-3"
              >
                <label
                  for="co-bank"
                  class="mb-1 block text-xs font-bold text-gray-700 dark:text-[#D1E3D5]"
                >
                  Pilih Bank Tujuan
                </label>
                <select
                  id="co-bank"
                  v-model="form.payment_bank"
                  class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition duration-200 focus:border-[#1d5a2a] dark:border-[#244632] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:focus:border-emerald-500"
                >
                  <option value="" disabled>Pilih bank</option>
                  <option
                    v-for="account in bankAccounts"
                    :key="account.bank"
                    :value="account.bank"
                  >
                    {{ account.bank }}
                  </option>
                </select>
              </div>
            </Transition>
          </section>

          <div
            class="rounded-xl border border-emerald-900/10 bg-[#f3f7ee] p-4 text-xs dark:border-[#244632] dark:bg-[#10251A]"
          >
            <div class="flex justify-between text-gray-600 dark:text-[#91AA98]">
              <span>{{ cartCount }} barang</span>
              <span>{{ cartLength }} jenis produk</span>
            </div>
            <div class="mt-2 flex items-center justify-between">
              <span class="font-bold text-gray-800 dark:text-[#D1E3D5]"
                >Total</span
              >
              <strong class="text-lg text-[#1d5a2a] dark:text-emerald-300">
                {{ formatPrice(cartTotal) }}
              </strong>
            </div>
          </div>

          <Transition name="soft">
            <p
              v-if="checkoutError"
              class="rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-600 dark:bg-red-950/40 dark:text-red-200"
              role="alert"
            >
              {{ checkoutError }}
            </p>
          </Transition>

          <button
            type="submit"
            :disabled="
              submitting ||
              availableMethods.length === 0 ||
              !!paymentSettingsError
            "
            class="w-full rounded-xl bg-[#1d5a2a] py-3.5 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/20 transition duration-200 hover:bg-[#256f34] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
          >
            {{ submitting ? "Mengirim pesanan..." : "Kirim Pesanan" }}
          </button>
        </form>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
/* Overlay memudar, dialog naik halus (buka DAN tutup) */
.modal-enter-active .overlay,
.modal-leave-active .overlay {
  transition: opacity 0.3s ease;
}

.modal-enter-active .dialog,
.modal-leave-active .dialog {
  transition:
    opacity 0.3s ease,
    transform 0.32s cubic-bezier(0.22, 0.8, 0.3, 1);
}

.modal-enter-from .overlay,
.modal-leave-to .overlay {
  opacity: 0;
}

.modal-enter-from .dialog,
.modal-leave-to .dialog {
  opacity: 0;
  transform: translateY(24px) scale(0.98);
}

/* Blok kecil di dalam form (QRIS, pilih bank, error, status) */
.soft-enter-active,
.soft-leave-active {
  transition:
    opacity 0.25s ease,
    transform 0.25s ease;
}

.soft-enter-from,
.soft-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (prefers-reduced-motion: reduce) {
  .modal-enter-active .overlay,
  .modal-leave-active .overlay,
  .modal-enter-active .dialog,
  .modal-leave-active .dialog,
  .soft-enter-active,
  .soft-leave-active {
    transition: none;
  }
}
</style>
