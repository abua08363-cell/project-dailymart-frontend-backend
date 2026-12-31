<template>
  <section class="mt-5 grid gap-5 md:grid-cols-3">
    <!-- TESTIMONIAL -->
    <div
      v-reveal
      class="relative overflow-hidden rounded-[28px] border border-[#eee6cc] dark:border-[#244632] bg-white dark:bg-transparent p-7 shadow-sm"
    >
      <span
        class="font-display absolute -top-2 right-5 text-8xl leading-none text-[#f1e7c6] dark:text-[#E7C66D]"
        >”</span
      >
      <h3
        class="relative text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#b8912f]"
      >
        Kata Pelanggan Kami
      </h3>
      <div class="relative mt-3 text-sm tracking-widest text-[#e3bf63]">
        ★★★★★
      </div>

      <div class="relative mt-3 min-h-[96px]">
        <Transition name="swap" mode="out-in">
          <p
            :key="current"
            class="font-display text-[15px] italic leading-7 text-[#2b3d30] dark:text-[#E0EEE3]"
          >
            "{{ testimonials[current] }}"
          </p>
        </Transition>
      </div>

      <div class="relative mt-4 flex items-center justify-between">
        <p class="text-[11px] font-bold text-[#123d28] dark:text-[#F0F7F1]">
          — Pelanggan Daily Mart
        </p>
        <div class="flex gap-1.5">
          <button
            v-for="(_, i) in testimonials"
            :key="i"
            type="button"
            :aria-label="`Testimoni ${i + 1}`"
            :class="[
              'h-2 rounded-full transition-all duration-500 ease-out',
              i === current
                ? 'w-6 bg-[#123d28]'
                : 'w-2 bg-[#d9d2b6] dark:bg-[#315840] hover:bg-[#b8b190] dark:hover:bg-[#4C795B]',
            ]"
            @click="goTo(i)"
          ></button>
        </div>
      </div>
    </div>

    <!-- TRUST -->
    <div
      v-reveal="100"
      class="relative flex flex-col items-center justify-center overflow-hidden rounded-[28px] border border-[#eadfb8] dark:border-[#315840] bg-gradient-to-br from-[#fbf3d6] to-[#f4e7b4] dark:from-[#10251A] dark:to-[#153322] p-7 text-center shadow-sm"
    >
      <div
        class="pointer-events-none absolute -bottom-10 -left-10 h-40 w-40 rounded-full bg-white/40 dark:bg-[#1B422D]/40"
      ></div>
      <h3
        class="relative text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#8a6a10] dark:text-[#E7C66D]"
      >
        Dipercaya Ribuan Pelanggan
      </h3>
      <div class="relative mt-4 flex items-center gap-4">
        <span
          class="shake flex h-16 w-16 items-center justify-center rounded-full bg-white dark:bg-[#10251A] text-3xl shadow-lg"
        >
          🤝
        </span>
        <div class="text-left">
          <p
            class="font-display text-3xl font-bold leading-none text-[#123d28] dark:text-[#F0F7F1]"
          >
            Daily Mart
          </p>
          <p class="mt-1 text-[11px] text-[#6c6540] dark:text-[#B7CDBB]">
            Your Daily Grocery Partner
          </p>
        </div>
      </div>
    </div>

    <!-- NEWSLETTER -->
    <div
      v-reveal="200"
      class="relative flex flex-col overflow-hidden rounded-[28px] bg-gradient-to-br from-[#0e3022] to-[#1f6b44] p-7 text-white shadow-xl shadow-[#123d28]/20"
    >
      <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-[#e3bf63]/15"></div>
      <h3 class="relative text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#e3bf63]">
        Penawaran Eksklusif
      </h3>
      <p class="font-display relative mt-2 text-xl font-semibold leading-7">
        Dapatkan promo terbaik langsung di inbox Anda.
      </p>

      <div class="relative mt-4">
        <div
          v-if="!subscribed"
          class="flex items-center gap-2 rounded-full border border-white/20 bg-white/10 p-1.5"
        >
          <input
            type="email"
            :value="isLoggedIn ? email : ''"
            readonly
            :placeholder="isLoggedIn ? 'Memuat email akun...' : 'Masukkan email Anda'"
            aria-label="Email newsletter"
            class="min-w-0 flex-1 bg-transparent px-3 py-2 text-xs text-white outline-none placeholder:text-white/60"
          />
          <button
            type="button"
            :disabled="loading || (isLoggedIn && !email)"
            class="shrink-0 rounded-full bg-[#e3bf63] px-4 py-3 text-[10px] font-extrabold text-[#2a1f00] transition hover:bg-[#f0cd75] disabled:opacity-60"
            @click="emit('subscribe')"
          >
            {{ loading ? 'MEMPROSES...' : 'BERLANGGANAN' }}
          </button>
        </div>

        <div v-else class="rounded-xl border border-white/20 bg-white/10 px-3 py-3">
          <p class="text-xs font-bold text-[#f3d77f]">✓ Anda sudah berlangganan</p>
          <p class="mt-1 break-all text-[11px] text-white/75">{{ email }}</p>
          <p class="mt-1 text-[10px] text-white/70">
            Informasi promo DailyMart akan dikirim ke email akun Anda.
          </p>
          <button
            type="button"
            :disabled="loading"
            class="mt-3 w-full rounded-full border border-white/30 bg-white/10 px-4 py-2.5 text-[10px] font-extrabold text-white hover:bg-white/20 disabled:opacity-60"
            @click="emit('unsubscribe')"
          >
            {{ loading ? 'MEMPROSES...' : 'BERHENTI BERLANGGANAN' }}
          </button>
        </div>
      </div>
      <p class="relative mt-auto pt-4 text-[9px] text-white/60">
        Kami menjaga privasi Anda. Anda dapat berhenti berlangganan kapan saja.
      </p>
    </div>
  </section>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { vReveal } from "../shared/reveal.js";

const props = defineProps({
  isLoggedIn: { type: Boolean, default: false },
  email: { type: String, default: "" },
  subscribed: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(["subscribe", "unsubscribe", "login"]);

const testimonials = [
  "Belanja kebutuhan sehari-hari jadi lebih praktis. Pilihan produk lengkap dan mudah ditemukan.",
  "Tampilan tokonya enak dilihat dan proses pesannya cepat. Cocok untuk belanja bulanan keluarga.",
  "Produknya mudah dicari dan keranjangnya simpel. Belanja jadi tidak ribet.",
];

const current = ref(0);
let timer = null;

function start() {
  stop();
  timer = setInterval(() => {
    current.value = (current.value + 1) % testimonials.length;
  }, 5500);
}
function stop() {
  if (timer) clearInterval(timer);
  timer = null;
}
function goTo(index) {
  current.value = index;
  start();
}

onMounted(start);
onBeforeUnmount(stop);
</script>

<style scoped>
.swap-enter-active,
.swap-leave-active {
  transition:
    opacity 0.4s ease,
    transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}
.swap-enter-from {
  opacity: 0;
  transform: translateY(10px);
}
.swap-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

.shake {
  animation: dm-shake 3.5s ease-in-out infinite;
}
@keyframes dm-shake {
  0%,
  70%,
  100% {
    transform: rotate(0);
  }
  75% {
    transform: rotate(-10deg);
  }
  80% {
    transform: rotate(10deg);
  }
  85% {
    transform: rotate(-6deg);
  }
  90% {
    transform: rotate(6deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .shake {
    animation: none;
  }
  .swap-enter-active,
  .swap-leave-active {
    transition: none;
  }
}
</style>
