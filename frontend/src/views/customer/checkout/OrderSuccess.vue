<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";

const props = defineProps({
  orderSuccess: { type: Object, default: null },
  orderNumber: { type: [String, Number], default: null },
  formatPrice: { type: Function, required: true },
});

const emit = defineEmits(["close", "continue-shopping"]);

const methodLabels = {
  qris: "QRIS",
  bank_transfer: "Transfer Bank",
  cod: "COD",
};

const paymentStatusLabels = {
  unpaid: "Menunggu pembayaran",
  pending_verification: "Menunggu verifikasi",
  paid: "Sudah dibayar",
  rejected: "Pembayaran ditolak",
  cod_due: "Bayar saat barang diterima",
  refunded: "Dikembalikan",
};

/* ---------- confetti (posisi tetap, tanpa random agar konsisten) ---------- */
const palette = [
  "#34d399",
  "#a3e635",
  "#fbbf24",
  "#2dd4bf",
  "#86efac",
  "#fde68a",
  "#f472b6",
  "#60a5fa",
];

const confetti = Array.from({ length: 22 }, (_, i) => {
  const angle = (i / 22) * Math.PI * 2 + (i % 2 ? 0.15 : -0.1);
  const distance = 110 + (i % 4) * 28;
  return {
    id: i,
    style: {
      "--x": `${Math.round(Math.cos(angle) * distance)}px`,
      "--y": `${Math.round(Math.sin(angle) * distance - 20)}px`,
      "--r": `${(i * 67) % 360}deg`,
      "--c": palette[i % palette.length],
      "--delay": `${0.55 + (i % 5) * 0.04}s`,
    },
    round: i % 3 === 0,
  };
});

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

  const duration = 1000;
  const start = performance.now() + 700; // tunggu centang selesai tergambar

  const tick = (now) => {
    const progress = Math.min(Math.max((now - start) / duration, 0), 1);
    const eased = 1 - Math.pow(1 - progress, 4);
    displayedTotal.value = Math.round(target * eased);
    if (progress < 1) rafId = requestAnimationFrame(tick);
  };

  rafId = requestAnimationFrame(tick);
}

watch(
  () => props.orderSuccess?._total,
  (total) => {
    if (total !== undefined && total !== null) {
      displayedTotal.value = 0;
      animateTotal(Number(total || 0));
    }
  },
  { immediate: true },
);

/* ---------- salin nomor pesanan ---------- */
const copied = ref(false);
let copyTimer = null;

async function copyOrderNumber() {
  if (!props.orderNumber) return;

  try {
    await navigator.clipboard.writeText(String(props.orderNumber));
    copied.value = true;
    clearTimeout(copyTimer);
    copyTimer = setTimeout(() => (copied.value = false), 1800);
  } catch {
    copied.value = false;
  }
}

/* ---------- tutup dengan Esc ---------- */
function onKeydown(event) {
  if (event.key === "Escape" && props.orderSuccess) emit("close");
}

onMounted(() => window.addEventListener("keydown", onKeydown));
onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  cancelAnimationFrame(rafId);
  clearTimeout(copyTimer);
});
</script>

<template>
  <Transition name="fade" :duration="450">
    <div
      v-if="orderSuccess"
      class="fixed inset-0 z-[65] flex items-center justify-center p-4"
    >
      <button
        type="button"
        aria-label="Tutup"
        class="overlay absolute inset-0 h-full w-full cursor-default bg-black/60 backdrop-blur-sm"
        @click="$emit('close')"
      ></button>

      <div
        class="modal relative z-10 w-full max-w-sm overflow-hidden rounded-[2rem] border border-white/50 bg-white text-center shadow-[0_30px_90px_-20px_rgba(6,40,22,0.65)] dark:border-[#244632] dark:bg-[#0B1B12]"
        role="dialog"
        aria-modal="true"
        aria-label="Pesanan berhasil"
      >
        <!-- HERO -->
        <div class="hero relative overflow-hidden px-8 pb-7 pt-9">
          <span class="blob blob-a"></span>
          <span class="blob blob-b"></span>

          <div class="relative mx-auto h-24 w-24">
            <span class="ring ring-1"></span>
            <span class="ring ring-2"></span>

            <div class="burst" aria-hidden="true">
              <span
                v-for="piece in confetti"
                :key="piece.id"
                class="piece"
                :class="{ round: piece.round }"
                :style="piece.style"
              ></span>
            </div>

            <div
              class="check-pop relative flex h-full w-full items-center justify-center rounded-full bg-gradient-to-br from-[#34a96a] to-[#14502c] text-white shadow-[0_14px_34px_-8px_rgba(29,90,42,0.75)]"
            >
              <svg
                class="h-12 w-12"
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

          <h2
            class="rise relative mt-6 text-2xl font-extrabold tracking-tight text-[#14502c] dark:text-[#F0F7F1]"
            style="--d: 0.6s"
          >
            Pesanan Berhasil!
          </h2>

          <p
            class="rise relative mt-2 text-sm leading-relaxed text-gray-600 dark:text-[#91AA98]"
            style="--d: 0.68s"
          >
            Terima kasih sudah berbelanja di Daily Mart. Pesanan Anda sedang
            kami proses.
          </p>
        </div>

        <div class="px-6 pb-6">
          <!-- DETAIL -->
          <div
            v-if="orderNumber || orderSuccess._total"
            class="rise summary rounded-2xl p-4 text-left text-xs"
            style="--d: 0.78s"
          >
            <div
              v-if="orderNumber"
              class="flex items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <p class="text-gray-500 dark:text-[#91AA98]">Nomor pesanan</p>
                <p
                  class="mt-0.5 break-all font-mono text-sm font-extrabold tracking-wide text-[#1f2a1f] dark:text-emerald-300"
                >
                  {{ orderNumber }}
                </p>
              </div>
              <button
                type="button"
                class="flex h-8 shrink-0 items-center gap-1.5 rounded-lg px-3 text-[11px] font-bold transition-colors"
                :class="
                  copied
                    ? 'bg-emerald-600 text-white'
                    : 'bg-white text-emerald-800 hover:bg-emerald-100 dark:bg-[#173A27] dark:text-emerald-300 dark:hover:bg-[#1E4A32]'
                "
                :aria-label="'Salin nomor pesanan ' + orderNumber"
                @click="copyOrderNumber"
              >
                <svg
                  v-if="copied"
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
                {{ copied ? "Tersalin" : "Salin" }}
              </button>
            </div>

            <div
              v-if="orderSuccess._total"
              class="flex items-center justify-between"
              :class="
                orderNumber
                  ? 'mt-3 border-t border-dashed border-emerald-300/70 pt-3 dark:border-[#315840]'
                  : ''
              "
            >
              <span class="text-gray-500 dark:text-[#91AA98]">Total</span>
              <b
                class="text-lg font-extrabold tabular-nums tracking-tight text-[#1d5a2a] dark:text-emerald-300"
              >
                {{ formatPrice(displayedTotal) }}
              </b>
            </div>

            <div
              class="mt-3 space-y-1.5 border-t border-dashed border-emerald-300/70 pt-3 dark:border-[#315840]"
            >
              <p
                class="flex justify-between gap-3 text-gray-500 dark:text-[#91AA98]"
              >
                <span>Metode pembayaran</span>
                <b class="text-right text-[#1f2a1f] dark:text-[#F0F7F1]">
                  {{
                    methodLabels[orderSuccess.payment_method] || "Belum dipilih"
                  }}
                </b>
              </p>
              <p
                class="flex justify-between gap-3 text-gray-500 dark:text-[#91AA98]"
              >
                <span>Status pembayaran</span>
                <b class="text-right text-[#1d5a2a] dark:text-emerald-300">
                  {{
                    paymentStatusLabels[orderSuccess.payment_status] ||
                    "Belum diketahui"
                  }}
                </b>
              </p>
            </div>
          </div>

          <p
            v-if="orderSuccess.payment_method === 'cod'"
            class="rise mt-3 rounded-xl bg-blue-50 p-3 text-left text-xs text-blue-800 dark:bg-sky-950/35 dark:text-sky-200"
            style="--d: 0.88s"
          >
            Siapkan pembayaran saat pesanan diterima.
          </p>
          <p
            v-else
            class="rise mt-3 rounded-xl bg-amber-50 p-3 text-left text-xs text-amber-800 dark:bg-amber-950/35 dark:text-amber-200"
            style="--d: 0.88s"
          >
            Buka menu <b>Transaksi Saya</b> untuk melihat pesanan dan mengirim
            bukti pembayaran. Detail QRIS atau rekening toko perlu disediakan
            oleh pihak toko.
          </p>

          <button
            type="button"
            class="rise shine-btn mt-5 w-full rounded-2xl bg-gradient-to-r from-[#124a22] to-[#25803a] py-3.5 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/25 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl active:translate-y-0 active:scale-[0.98] dark:from-emerald-700 dark:to-emerald-600"
            style="--d: 0.98s"
            @click="$emit('continue-shopping')"
          >
            Lanjut Belanja
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
/* ============ Buka / tutup ============ */
.fade-enter-active .overlay,
.fade-leave-active .overlay {
  transition: opacity 0.3s ease;
}
.fade-enter-active .modal {
  transition:
    opacity 0.35s ease,
    transform 0.6s cubic-bezier(0.22, 1.3, 0.36, 1);
}
.fade-leave-active .modal {
  transition:
    opacity 0.25s ease,
    transform 0.3s cubic-bezier(0.4, 0, 1, 1);
}
.fade-enter-from .overlay,
.fade-leave-to .overlay {
  opacity: 0;
}
.fade-enter-from .modal {
  opacity: 0;
  transform: translateY(40px) scale(0.9);
}
.fade-leave-to .modal {
  opacity: 0;
  transform: translateY(20px) scale(0.97);
}

/* ============ Hero ============ */
.hero {
  background: linear-gradient(160deg, #e3f3e5 0%, #ffffff 55%, #f1f6e6 100%);
}
:global(.dark) .hero {
  background: linear-gradient(160deg, #122d1e 0%, #0b1b12 60%, #0f2418 100%);
}
.blob {
  position: absolute;
  border-radius: 9999px;
  filter: blur(30px);
  pointer-events: none;
}
.blob-a {
  width: 10rem;
  height: 10rem;
  left: -3rem;
  top: -3rem;
  background: rgba(110, 231, 183, 0.38);
  animation: drift 10s ease-in-out infinite;
}
.blob-b {
  width: 11rem;
  height: 11rem;
  right: -3.5rem;
  bottom: -4rem;
  background: rgba(190, 242, 100, 0.28);
  animation: drift 13s ease-in-out infinite reverse;
}
:global(.dark) .blob-a {
  background: rgba(16, 185, 129, 0.14);
}
:global(.dark) .blob-b {
  background: rgba(110, 231, 183, 0.1);
}

/* ============ Centang & cincin ============ */
.check-pop {
  animation: check-pop 0.8s cubic-bezier(0.2, 1.5, 0.4, 1) 0.2s both;
}
.check-draw {
  stroke-dasharray: 28;
  stroke-dashoffset: 28;
  animation: draw 0.55s ease-out 0.7s forwards;
}
.ring {
  position: absolute;
  inset: 0;
  border-radius: 9999px;
  border: 2px solid rgba(29, 90, 42, 0.45);
  opacity: 0;
  animation: ring 2.6s ease-out infinite;
}
.ring-1 {
  animation-delay: 1s;
}
.ring-2 {
  animation-delay: 1.9s;
}

/* ============ Confetti ============ */
.burst {
  position: absolute;
  inset: 0;
  pointer-events: none;
}
.piece {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 8px;
  height: 12px;
  margin: -6px 0 0 -4px;
  border-radius: 2px;
  background: var(--c);
  opacity: 0;
  animation: confetti 1.5s cubic-bezier(0.15, 0.7, 0.3, 1) var(--delay) forwards;
}
.piece.round {
  width: 8px;
  height: 8px;
  margin: -4px 0 0 -4px;
  border-radius: 9999px;
}

/* ============ Konten ============ */
.rise {
  opacity: 0;
  transform: translateY(14px);
  animation: rise 0.6s cubic-bezier(0.22, 1, 0.36, 1) var(--d, 0s) forwards;
}

.summary {
  background: linear-gradient(135deg, #eef6ea, #f8fbf4);
  border: 1px solid #d3e8d6;
}
:global(.dark) .summary {
  background: #10251a;
  border-color: #244632;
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
.shine-btn:hover::after {
  transform: translateX(120%);
  transition: transform 0.8s ease;
}

.pop {
  animation: pop 0.4s cubic-bezier(0.2, 1.6, 0.4, 1);
}

/* ============ Keyframes ============ */
@keyframes drift {
  0%,
  100% {
    transform: translate(0, 0) scale(1);
  }
  50% {
    transform: translate(-14px, 12px) scale(1.08);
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
@keyframes confetti {
  0% {
    opacity: 1;
    transform: translate(0, 0) rotate(0) scale(1);
  }
  70% {
    opacity: 1;
  }
  100% {
    opacity: 0;
    transform: translate(var(--x), calc(var(--y) + 60px)) rotate(var(--r))
      scale(0.6);
  }
}
@keyframes rise {
  to {
    opacity: 1;
    transform: translateY(0);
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
  .rise {
    opacity: 1;
    transform: none;
  }
  .check-draw {
    stroke-dashoffset: 0;
  }
  .piece {
    display: none;
  }
}
</style>
