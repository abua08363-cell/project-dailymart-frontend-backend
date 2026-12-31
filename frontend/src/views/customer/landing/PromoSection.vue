<template>
  <section
    id="promo"
    class="mt-6 grid scroll-mt-32 gap-5 lg:grid-cols-[1.9fr_1fr]"
  >
    <!-- BIG BANNER -->
    <div
      v-reveal
      class="group relative flex min-h-[220px] items-center overflow-hidden rounded-[28px] bg-gradient-to-br from-[#0e3022] via-[#123d28] to-[#1f6b44] p-7 text-white shadow-xl shadow-[#123d28]/20 md:p-10"
    >
      <!-- decoration -->
      <div
        class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/5"
      ></div>
      <div
        class="pointer-events-none absolute -bottom-24 right-24 h-64 w-64 rounded-full bg-[#e3bf63]/10"
      ></div>
      <div
        class="pointer-events-none absolute inset-0 opacity-20"
        style="
          background-image: radial-gradient(#ffffff 1px, transparent 1px);
          background-size: 20px 20px;
        "
      ></div>

      <div class="relative z-10 max-w-sm">
        <span
          class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.18em] text-[#f1e7c6] backdrop-blur"
        >
          <span class="h-1.5 w-1.5 rounded-full bg-[#e3bf63]"></span>
          Penawaran Terbatas
        </span>
        <h2
          class="font-display mt-4 text-4xl font-bold leading-[1.05] tracking-tight md:text-5xl"
        >
          Weekend<br /><span class="italic text-[#e3bf63]">Super Saver</span>
        </h2>
        <p class="mt-3 text-xs leading-6 text-green-100/90">
          Diskon hingga 30% untuk produk pilihan. Berlaku sampai Minggu.
        </p>
        <a
          href="#produk"
          class="shine relative mt-6 inline-flex items-center gap-2 overflow-hidden rounded-full bg-[#e3bf63] px-6 py-3 text-[11px] font-extrabold text-[#2a1f00] shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-[#f0cd75]"
        >
          BELANJA SEKARANG →
        </a>
      </div>

      <!-- coin -->
      <div class="absolute right-44 top-1/2 hidden -translate-y-1/2 sm:block">
        <div
          class="coin flex h-24 w-24 flex-col items-center justify-center rounded-full bg-gradient-to-br from-[#f3d77f] to-[#c8a24a] text-center text-[#2a1f00] shadow-2xl ring-4 ring-white/20"
        >
          <span class="text-[9px] font-extrabold">HINGGA</span>
          <span class="font-display text-3xl font-bold leading-none">30%</span>
          <span class="text-[9px] font-extrabold">OFF</span>
        </div>
      </div>

      <div class="absolute -bottom-3 right-6 hidden sm:block">
        <div class="bob text-[120px] leading-none drop-shadow-2xl">🥗</div>
      </div>
      <span
        class="bob absolute right-[34%] top-6 hidden text-3xl md:block"
        style="animation-delay: -1.5s"
        >🍅</span
      >
      <span
        class="bob absolute bottom-8 right-[40%] hidden text-3xl md:block"
        style="animation-delay: -3s"
        >🥕</span
      >
    </div>

    <!-- DELIVERY BANNER -->
    <div
      v-reveal="120"
      class="relative flex min-h-[220px] flex-col justify-between overflow-hidden rounded-[28px] border border-[#e6dcae] dark:border-[#315840] bg-gradient-to-br from-[#fbf3d6] to-[#f2e3a8] dark:from-[#10251A] dark:to-[#153322] p-7 shadow-lg shadow-[#b8912f]/10 transition duration-500 ease-out hover:-translate-y-1"
    >
      <div class="relative z-10">
        <span
          class="text-[10px] font-bold uppercase tracking-[0.22em] text-[#8a6a10] dark:text-[#E7C66D]"
        >
          Daily Mart Delivery
        </span>
        <h3
          class="font-display mt-2 text-3xl font-bold leading-tight tracking-tight text-[#123d28] dark:text-[#F0F7F1]"
        >
          Pengiriman<br /><span
            class="italic text-[#1f6b44] dark:text-[#80D6A0]"
            >30 Menit!</span
          >
        </h3>
        <p class="mt-2 text-[11px] text-[#6c6540] dark:text-[#B7CDBB]">
          Antar cepat sampai depan pintu.
        </p>
        <a
          href="#produk"
          class="mt-4 inline-flex rounded-full bg-[#123d28] px-5 py-2.5 text-[10px] font-bold text-white transition hover:bg-[#1f6b44]"
        >
          PESAN SEKARANG
        </a>
      </div>

      <!-- road + scooter -->
      <div class="pointer-events-none absolute inset-x-0 bottom-3 h-12">
        <div
          class="absolute inset-x-0 bottom-2 border-t-2 border-dashed border-[#c8a24a]/50 dark:border-[#547A5E]"
        ></div>
        <div class="ride absolute bottom-3 text-4xl">🛵</div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { vReveal } from "../shared/reveal.js";
</script>

<style scoped>
.bob {
  animation: dm-bob 6s ease-in-out infinite;
}
.coin {
  animation: dm-coin 7s ease-in-out infinite;
}
.ride {
  animation: dm-ride 7s linear infinite;
  transform: scaleX(-1);
}

.shine::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.5) 50%,
    transparent 70%
  );
  transform: translateX(-120%);
  transition: transform 0.8s ease;
}
.shine:hover::after {
  transform: translateX(120%);
}

@keyframes dm-bob {
  0%,
  100% {
    transform: translateY(0) rotate(0deg);
  }
  50% {
    transform: translateY(-12px) rotate(3deg);
  }
}
@keyframes dm-coin {
  0%,
  100% {
    transform: rotate(-6deg) scale(1);
  }
  50% {
    transform: rotate(6deg) scale(1.06);
  }
}
@keyframes dm-ride {
  0% {
    left: -10%;
  }
  100% {
    left: 100%;
  }
}

@media (prefers-reduced-motion: reduce) {
  .bob,
  .coin {
    animation: none;
  }
  .ride {
    animation: none;
    left: 55%;
  }
}
</style>
