<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";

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
  customerAddresses: { type: Array, default: () => [] },
  addressesLoading: Boolean,
});

const emit = defineEmits(["close", "submit", "select-address"]);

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

/* ---------- class Tailwind (light + dark ada di satu tempat) ----------
   Semua warna dark mode memakai utility `dark:` supaya selalu mengikuti
   cara dark mode yang dipakai proyek, tanpa bergantung pada class `.dark`. */
const labelClass =
  "mb-1 block text-xs font-bold text-[#1f2a1f] transition-colors duration-200 group-focus-within:text-[#1d5a2a] dark:text-[#D1E3D5] dark:group-focus-within:text-emerald-300";

const inputClass =
  "w-full rounded-xl border border-[#d9e3d3] bg-white px-3.5 py-2.5 text-sm text-gray-900 outline-none transition duration-200 placeholder:text-[#9aa79a] hover:border-[#b5cbb0] focus:-translate-y-px focus:border-[#1d5a2a] focus:ring-4 focus:ring-[#1d5a2a]/15 dark:border-[#315840] dark:bg-[#10251A] dark:text-[#F0F7F1] dark:[color-scheme:dark] dark:placeholder:text-[#7F9A88] dark:hover:border-[#3f7a58] dark:focus:border-emerald-400 dark:focus:ring-emerald-400/20";

const isSelected = (value) => props.form.payment_method === value;

const methodCardClass = (value) => [
  "relative flex cursor-pointer items-center gap-3 rounded-2xl border-[1.5px] px-3.5 py-3 transition duration-300 hover:-translate-y-0.5 focus-within:ring-4 focus-within:ring-[#1d5a2a]/20 dark:focus-within:ring-emerald-400/25",
  isSelected(value)
    ? "border-[#1d5a2a] bg-gradient-to-br from-[#f1f8ec] to-[#e4f2dd] shadow-lg shadow-[#1d5a2a]/15 dark:border-emerald-400 dark:from-[#19452D] dark:to-[#153322] dark:shadow-none"
    : "border-[#dfe8da] bg-white hover:border-[#b9d3b4] hover:shadow-lg hover:shadow-[#1d5a2a]/10 dark:border-[#315840] dark:bg-[#10251A] dark:hover:border-[#3f7a58] dark:hover:shadow-none",
];

const methodIconClass = (value) => [
  "flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-all duration-300",
  isSelected(value)
    ? "scale-110 -rotate-6 bg-[#1d5a2a] text-white dark:bg-emerald-400 dark:text-[#052E1C]"
    : "bg-[#e6f1e1] text-[#1d5a2a] dark:bg-[#1B402B] dark:text-emerald-300",
];

const radioClass = (value) => [
  "relative h-5 w-5 shrink-0 rounded-full border-2 transition-colors duration-300",
  isSelected(value)
    ? "border-[#1d5a2a] dark:border-emerald-400"
    : "border-[#c5d3c1] dark:border-[#4a6b55]",
];

const radioDotClass = (value) => [
  "absolute inset-[3px] rounded-full bg-[#1d5a2a] transition-transform duration-300 ease-[cubic-bezier(0.3,1.8,0.5,1)] dark:bg-emerald-400",
  isSelected(value) ? "scale-100" : "scale-0",
];

/* ---------- total menghitung naik ---------- */
const displayedTotal = ref(0);
let rafId = null;

function animateTotal(target) {
  cancelAnimationFrame(rafId);

  const reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  if (reduceMotion || !target) {
    displayedTotal.value = target;
    return;
  }

  const from = displayedTotal.value;
  const duration = 700;
  const start = performance.now();

  const tick = (now) => {
    const progress = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    displayedTotal.value = Math.round(from + (target - from) * eased);
    if (progress < 1) rafId = requestAnimationFrame(tick);
  };

  rafId = requestAnimationFrame(tick);
}

watch(
  () => [props.open, props.cartTotal],
  ([isOpen, total]) => {
    if (!isOpen) return;
    if (displayedTotal.value === 0 || !rafId) displayedTotal.value = 0;
    animateTotal(Number(total || 0));
  },
  { immediate: true },
);

/* ---------- tutup dengan Esc ---------- */
function onKeydown(event) {
  if (event.key === "Escape" && props.open) emit("close");
}

onMounted(() => window.addEventListener("keydown", onKeydown));
onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  cancelAnimationFrame(rafId);
});
</script>

<template>
  <Transition name="modal" :duration="420">
    <div
      v-if="open"
      class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    >
      <button
        type="button"
        aria-label="Tutup checkout"
        class="overlay absolute inset-0 h-full w-full cursor-default bg-black/60 backdrop-blur-sm"
        @click="$emit('close')"
      ></button>

      <div
        class="dialog relative z-10 flex max-h-[94vh] w-full max-w-lg flex-col overflow-hidden rounded-t-[2rem] border border-white/40 bg-[#f6f9f3] text-gray-900 shadow-[0_30px_90px_-20px_rgba(6,40,22,0.6)] dark:border-[#315840] dark:bg-[#0B1B12] dark:text-[#F0F7F1] sm:rounded-[2rem]"
        role="dialog"
        aria-modal="true"
        aria-label="Checkout"
      >
        <!-- HEADER -->
        <div
          class="header-aurora relative flex items-center justify-between overflow-hidden px-6 py-5 text-white"
        >
          <span class="orb orb-a"></span>
          <span class="orb orb-b"></span>
          <span class="header-grid"></span>

          <div class="relative flex items-center gap-3">
            <div
              class="bag-badge flex h-11 w-11 items-center justify-center rounded-2xl border border-white/20 bg-white/10 backdrop-blur"
            >
              <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <path d="M6 7h12l1 13H5L6 7Z" />
                <path d="M9 7a3 3 0 0 1 6 0" />
              </svg>
            </div>
            <div>
              <h2 class="text-lg font-extrabold tracking-tight">Checkout</h2>
              <p class="text-xs text-emerald-100/80">
                Lengkapi data pengiriman Anda
              </p>
            </div>
          </div>

          <button
            type="button"
            class="close-btn relative flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white backdrop-blur hover:bg-white/25"
            aria-label="Tutup"
            @click="$emit('close')"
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
        </div>

        <form
          class="scroll-soft flex-1 space-y-4 overflow-y-auto px-6 py-5"
          @submit.prevent="$emit('submit')"
        >
          <section v-if="customerAddresses.length || addressesLoading" class="rounded-2xl border border-[#d9e3d3] bg-white p-4 dark:border-[#315840] dark:bg-[#10251A]">
            <div class="mb-3 flex items-center justify-between gap-3">
              <div>
                <h3 class="text-sm font-extrabold text-[#183b2b] dark:text-white">Alamat Tersimpan</h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-[#91aa98]">Pilih alamat untuk mengisi data pengiriman.</p>
              </div>
              <span class="text-lg">📍</span>
            </div>
            <p v-if="addressesLoading" class="text-xs text-gray-500 dark:text-gray-400">Memuat alamat...</p>
            <div v-else class="space-y-2">
              <button v-for="item in customerAddresses" :key="item.id" type="button" class="w-full rounded-xl border p-3 text-left transition hover:border-[#1d5a2a] dark:hover:border-emerald-400" :class="form.customer_name === item.recipient_name && form.customer_phone === item.phone ? 'border-[#1d5a2a] bg-[#f1f8ec] dark:border-emerald-400 dark:bg-[#19452D]' : 'border-[#dfe8da] dark:border-[#315840] dark:bg-[#0B1B12]'" @click="emit('select-address', item)">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-extrabold text-[#183b2b] dark:text-white">{{ item.label }}</span>
                  <span v-if="item.is_default" class="rounded-md bg-[#e3bf63]/25 px-2 py-1 text-[9px] font-black text-[#85651d] dark:text-[#f3d98d]">UTAMA</span>
                </div>
                <p class="mt-1 text-xs font-semibold text-gray-700 dark:text-[#d1e3d5]">{{ item.recipient_name }} · {{ item.phone }}</p>
                <p class="mt-1 line-clamp-2 text-[11px] text-gray-500 dark:text-[#91aa98]">{{ item.address }}</p>
              </button>
            </div>
          </section>

          <div class="field group" style="--d: 0.12s">
            <label for="co-name" :class="labelClass">Nama lengkap</label>
            <input
              id="co-name"
              v-model="form.customer_name"
              type="text"
              autocomplete="name"
              placeholder="Contoh: Budi Santoso"
              :class="inputClass"
            />
          </div>

          <div class="field group" style="--d: 0.18s">
            <label for="co-phone" :class="labelClass"
              >Nomor telepon / WhatsApp</label
            >
            <input
              id="co-phone"
              v-model="form.customer_phone"
              type="tel"
              autocomplete="tel"
              placeholder="08xxxxxxxxxx"
              :class="inputClass"
            />
          </div>

          <div class="field group" style="--d: 0.24s">
            <label for="co-address" :class="labelClass"
              >Alamat pengiriman</label
            >
            <textarea
              id="co-address"
              v-model="form.shipping_address"
              rows="3"
              autocomplete="street-address"
              placeholder="Jalan, nomor rumah, kelurahan, kota"
              class="resize-none"
              :class="inputClass"
            ></textarea>
          </div>

          <div class="field group" style="--d: 0.3s">
            <label for="co-notes" :class="labelClass">Catatan (opsional)</label>
            <textarea
              id="co-notes"
              v-model="form.notes"
              rows="2"
              placeholder="Contoh: titip ke satpam"
              class="resize-none"
              :class="inputClass"
            ></textarea>
          </div>

          <section class="field" style="--d: 0.36s">
            <h3
              class="mb-2 text-xs font-extrabold text-gray-800 dark:text-[#D1E3D5]"
            >
              Metode Pembayaran
            </h3>

            <Transition name="soft" mode="out-in">
              <p
                v-if="paymentSettingsError"
                class="shake rounded-xl bg-red-50 p-3 text-xs text-red-700 dark:bg-red-950/40 dark:text-red-200"
                role="alert"
              >
                Pengaturan pembayaran gagal dimuat. Silakan tutup checkout dan
                coba lagi.
              </p>

              <div
                v-else-if="!paymentSettings"
                class="space-y-2"
                aria-busy="true"
              >
                <div
                  class="skeleton h-[58px] rounded-xl bg-[#1d5a2a]/10 dark:bg-emerald-300/10"
                ></div>
                <div
                  class="skeleton h-[58px] rounded-xl bg-[#1d5a2a]/10 dark:bg-emerald-300/10"
                  style="animation-delay: 0.12s"
                ></div>
                <p
                  class="pt-1 text-center text-xs text-gray-500 dark:text-[#91AA98]"
                >
                  Memuat metode pembayaran...
                </p>
              </div>

              <p
                v-else-if="availableMethods.length === 0"
                class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/35 dark:text-amber-200"
              >
                Belum ada metode pembayaran yang tersedia. Silakan hubungi toko.
              </p>

              <div v-else class="space-y-2">
                <!-- QRIS -->
                <label
                  v-if="availableMethods.includes('qris')"
                  :class="methodCardClass('qris')"
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="qris"
                    class="sr-only"
                  />
                  <span :class="methodIconClass('qris')">
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    >
                      <rect x="3" y="3" width="7" height="7" rx="1" />
                      <rect x="14" y="3" width="7" height="7" rx="1" />
                      <rect x="3" y="14" width="7" height="7" rx="1" />
                      <path d="M14 14h3v3h-3zM20 14v.01M14 20h3M20 17v4" />
                    </svg>
                  </span>
                  <span class="min-w-0 flex-1">
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]"
                      >QRIS</b
                    >
                    <small class="text-xs text-gray-500 dark:text-[#B4C9B9]">
                      Pembayaran menggunakan QRIS toko.
                    </small>
                  </span>
                  <span :class="radioClass('qris')">
                    <span :class="radioDotClass('qris')"></span>
                  </span>
                </label>

                <Transition name="soft">
                  <div
                    v-if="
                      form.payment_method === 'qris' &&
                      paymentSettings?.qris_image_url
                    "
                    class="rounded-2xl border border-emerald-200/70 bg-white p-4 dark:border-[#315840] dark:bg-[#10251A]"
                  >
                    <p
                      class="mb-3 text-center text-sm font-bold text-gray-800 dark:text-[#F0F7F1]"
                    >
                      Scan QRIS untuk membayar
                    </p>
                    <!-- latar putih sengaja dipertahankan agar QR mudah discan -->
                    <div class="qris-frame bg-white">
                      <img
                        :src="paymentSettings.qris_image_url"
                        alt="Kode QRIS pembayaran DailyMart"
                        class="relative z-10 mx-auto max-h-72 w-auto rounded-lg object-contain"
                      />
                      <span class="scan-line"></span>
                    </div>
                    <p
                      class="mt-3 text-center text-xs text-gray-500 dark:text-[#B4C9B9]"
                    >
                      Scan menggunakan aplikasi pembayaran yang mendukung QRIS.
                    </p>
                  </div>
                </Transition>

                <!-- Transfer Bank -->
                <label
                  v-if="availableMethods.includes('bank_transfer')"
                  :class="methodCardClass('bank_transfer')"
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="bank_transfer"
                    class="sr-only"
                  />
                  <span :class="methodIconClass('bank_transfer')">
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    >
                      <path
                        d="M3 10h18M5 10v9m4-9v9m6-9v9m4-9v9M3 21h18M12 3 2 9h20L12 3Z"
                      />
                    </svg>
                  </span>
                  <span class="min-w-0 flex-1">
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]"
                      >Transfer Bank</b
                    >
                    <small class="text-xs text-gray-500 dark:text-[#B4C9B9]">
                      Pilih rekening tujuan transfer.
                    </small>
                  </span>
                  <span :class="radioClass('bank_transfer')">
                    <span :class="radioDotClass('bank_transfer')"></span>
                  </span>
                </label>

                <!-- COD -->
                <label
                  v-if="availableMethods.includes('cod')"
                  :class="methodCardClass('cod')"
                >
                  <input
                    v-model="form.payment_method"
                    type="radio"
                    value="cod"
                    class="sr-only"
                  />
                  <span :class="methodIconClass('cod')">
                    <svg
                      class="h-5 w-5"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    >
                      <rect x="2" y="6" width="20" height="12" rx="2" />
                      <circle cx="12" cy="12" r="2.5" />
                      <path d="M6 12h.01M18 12h.01" />
                    </svg>
                  </span>
                  <span class="min-w-0 flex-1">
                    <b class="block text-sm text-gray-800 dark:text-[#F0F7F1]">
                      COD (Bayar di Tempat)
                    </b>
                    <small class="text-xs text-gray-500 dark:text-[#B4C9B9]">
                      Bayar saat pesanan diterima.
                    </small>
                  </span>
                  <span :class="radioClass('cod')">
                    <span :class="radioDotClass('cod')"></span>
                  </span>
                </label>
              </div>
            </Transition>

            <Transition name="soft">
              <div
                v-if="
                  form.payment_method === 'bank_transfer' && bankAccounts.length
                "
                class="group mt-3"
              >
                <label for="co-bank" :class="labelClass"
                  >Pilih Bank Tujuan</label
                >
                <select
                  id="co-bank"
                  v-model="form.payment_bank"
                  :class="inputClass"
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

          <!-- RINGKASAN -->
          <div
            class="field rounded-2xl border border-[#d3e8d6] bg-gradient-to-br from-[#eef6ea] to-[#f8fbf4] p-4 text-xs dark:border-[#315840] dark:from-[#10251A] dark:to-[#153322]"
            style="--d: 0.42s"
          >
            <div class="flex justify-between text-gray-600 dark:text-[#B4C9B9]">
              <span>{{ cartCount }} barang</span>
              <span>{{ cartLength }} jenis produk</span>
            </div>
            <div
              class="mt-3 flex items-center justify-between border-t border-dashed border-emerald-300/70 pt-3 dark:border-[#3f7a58]"
            >
              <span class="font-bold text-gray-800 dark:text-[#D1E3D5]"
                >Total</span
              >
              <strong
                class="text-xl font-extrabold tabular-nums tracking-tight text-[#1d5a2a] dark:text-emerald-300"
              >
                {{ formatPrice(displayedTotal) }}
              </strong>
            </div>
          </div>

          <Transition name="soft">
            <p
              v-if="checkoutError"
              :key="checkoutError"
              class="shake rounded-xl bg-red-50 px-3 py-2.5 text-xs font-medium text-red-600 dark:bg-red-950/40 dark:text-red-200"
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
            class="field shine-btn flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-[#124a22] to-[#25803a] py-3.5 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/25 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl active:translate-y-0 active:scale-[0.98] disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 disabled:shadow-none dark:from-emerald-700 dark:to-emerald-600"
            style="--d: 0.48s"
          >
            <span
              v-if="submitting"
              class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
            ></span>
            <svg
              v-else
              class="h-4 w-4"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <path d="m22 2-7 20-4-9-9-4 20-7Z" />
              <path d="M22 2 11 13" />
            </svg>
            {{ submitting ? "Mengirim pesanan..." : "Kirim Pesanan" }}
          </button>
        </form>
      </div>
    </div>
  </Transition>
</template>

<!--
  CSS di bawah ini hanya berisi hal yang tidak bisa dibuat dengan utility
  (keyframes, pseudo-element, transisi Vue). Tidak ada warna light/dark di sini,
  semuanya sudah memakai utility `dark:` di template.
-->
<style scoped>
/* ============ Buka / tutup ============ */
.modal-enter-active .overlay,
.modal-leave-active .overlay {
  transition: opacity 0.3s ease;
}
.modal-enter-active .dialog {
  transition:
    opacity 0.35s ease,
    transform 0.55s cubic-bezier(0.22, 1.2, 0.36, 1);
}
.modal-leave-active .dialog {
  transition:
    opacity 0.25s ease,
    transform 0.3s cubic-bezier(0.4, 0, 1, 1);
}
.modal-enter-from .overlay,
.modal-leave-to .overlay {
  opacity: 0;
}
.modal-enter-from .dialog {
  opacity: 0;
  transform: translateY(44px) scale(0.95);
}
.modal-leave-to .dialog {
  opacity: 0;
  transform: translateY(26px) scale(0.98);
}

/* ============ Header (hijau gelap, cocok untuk light & dark) ============ */
.header-aurora {
  background: linear-gradient(
    120deg,
    #0b2f1a,
    #1d5a2a 45%,
    #14492a 70%,
    #0b2f1a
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
}
.orb-a {
  width: 9rem;
  height: 9rem;
  right: -2rem;
  top: -4rem;
  background: rgba(255, 255, 255, 0.07);
  animation: drift 9s ease-in-out infinite;
}
.orb-b {
  width: 8rem;
  height: 8rem;
  right: 5rem;
  bottom: -5.5rem;
  background: rgba(110, 231, 183, 0.14);
  animation: drift 11s ease-in-out infinite reverse;
}
.bag-badge {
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

.scroll-soft {
  scrollbar-width: thin;
  scrollbar-color: rgba(29, 90, 42, 0.45) transparent;
}

/* ============ Field muncul bertahap ============ */
.field {
  opacity: 0;
  transform: translateY(14px);
  animation: field-in 0.55s cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0s) forwards;
}

/* ============ QRIS ============ */
.qris-frame {
  position: relative;
  overflow: hidden;
  border-radius: 0.9rem;
  padding: 0.5rem;
}
.scan-line {
  position: absolute;
  left: 6%;
  right: 6%;
  z-index: 20;
  height: 2px;
  border-radius: 9999px;
  background: linear-gradient(90deg, transparent, #34d399, transparent);
  box-shadow: 0 0 14px 2px rgba(52, 211, 153, 0.7);
  animation: scan 3.2s ease-in-out infinite;
  pointer-events: none;
}

/* ============ Tombol kirim ============ */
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

/* ============ Blok kecil di dalam form ============ */
.soft-enter-active,
.soft-leave-active {
  transition:
    opacity 0.28s ease,
    transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
}
.soft-enter-from,
.soft-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
.shake {
  animation: shake 0.45s ease;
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
@keyframes field-in {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
@keyframes sweep {
  to {
    transform: translateX(100%);
  }
}
@keyframes scan {
  0%,
  100% {
    top: 6%;
    opacity: 0;
  }
  10%,
  90% {
    opacity: 1;
  }
  50% {
    top: 94%;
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

/* ============ Hormati preferensi gerak ============ */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
  }
  .field {
    opacity: 1;
    transform: none;
  }
}
</style>
