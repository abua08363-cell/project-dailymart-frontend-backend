<script setup>
import { vReveal } from "../shared/reveal.js";

defineProps({
  benefits: { type: Array, default: () => [] },
});
</script>

<template>
  <section
    id="tentang"
    class="relative mt-12 scroll-mt-32 overflow-hidden rounded-[28px] border border-[#eee6cc] bg-[#fffdf7] px-5 py-10 shadow-[0_14px_40px_rgba(14,48,34,.06)] dark:border-[#244632] dark:bg-[#0A1A11] dark:shadow-none md:px-8"
  >
    <!-- dekorasi lembut -->
    <div
      class="blob pointer-events-none absolute -right-20 -top-20 h-60 w-60 rounded-full bg-[#e6efd9]/70 blur-2xl dark:bg-emerald-400/[0.08]"
    ></div>
    <div
      class="blob pointer-events-none absolute -bottom-24 -left-16 h-60 w-60 rounded-full bg-[#f4e7b4]/50 blur-3xl dark:bg-[#E7C66D]/[0.05]"
      style="animation-delay: -5s"
    ></div>

    <div v-reveal class="relative text-center">
      <span
        class="text-[10px] font-bold uppercase tracking-[0.25em] text-[#b8912f] dark:text-[#E7C66D]"
      >
        Keunggulan Kami
      </span>
      <h2
        class="font-display mt-1 text-2xl font-bold tracking-tight text-[#123d28] dark:text-[#F0F7F1] md:text-3xl"
      >
        Kenapa Memilih Daily Mart?
      </h2>
      <p class="mt-1 text-xs text-[#8a917f] dark:text-[#9BB4A2]">
        Alasan ribuan keluarga belanja bersama kami
      </p>
    </div>

    <div class="relative mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
      <div
        v-for="(item, index) in benefits"
        :key="item.title"
        v-reveal="index * 80"
        class="group relative overflow-hidden rounded-3xl border border-[#efe8d0] bg-gradient-to-b from-white to-[#faf7ea] p-5 transition duration-500 ease-out hover:-translate-y-2 hover:border-[#e3bf63]/70 hover:shadow-xl hover:shadow-[#123d28]/10 dark:border-[#244632] dark:from-[#10251A] dark:to-[#0F2418] dark:hover:border-[#E7C66D]/50 dark:hover:shadow-black/30"
      >
        <!-- garis aksen yang memanjang saat hover -->
        <span
          class="absolute inset-x-0 top-0 h-1 origin-left scale-x-0 bg-gradient-to-r from-[#e3bf63] to-[#1f6b44] transition-transform duration-500 ease-out group-hover:scale-x-100 dark:from-[#E7C66D] dark:to-[#3f9a64]"
        ></span>

        <!-- cahaya lembut di pojok -->
        <span
          class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-[#e3bf63]/0 blur-2xl transition duration-500 group-hover:bg-[#e3bf63]/25 dark:group-hover:bg-[#E7C66D]/15"
        ></span>

        <div
          class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#eaf3de] to-[#d6e8c3] text-2xl shadow-inner transition duration-500 ease-out group-hover:scale-110 dark:from-[#1B402B] dark:to-[#173A27]"
        >
          <span class="icon inline-block">{{ item.icon }}</span>
        </div>

        <h3
          class="relative mt-4 text-sm font-extrabold text-[#123d28] dark:text-[#F0F7F1]"
        >
          {{ item.title }}
        </h3>
        <p
          class="relative mt-1.5 text-[11px] leading-5 text-[#7b8577] dark:text-[#A9C0AE]"
        >
          {{ item.desc }}
        </p>
      </div>
    </div>
  </section>
</template>

<style scoped>
.blob {
  animation: dm-drift 12s ease-in-out infinite;
}

/* ikon bergoyang sekali saat kartu di-hover */
.group:hover .icon {
  animation: dm-wiggle 0.7s ease-in-out;
}

@keyframes dm-drift {
  0%,
  100% {
    transform: translate(0, 0) scale(1);
  }
  50% {
    transform: translate(-18px, 14px) scale(1.08);
  }
}
@keyframes dm-wiggle {
  0%,
  100% {
    transform: rotate(0) scale(1);
  }
  25% {
    transform: rotate(-14deg) scale(1.1);
  }
  50% {
    transform: rotate(10deg) scale(1.1);
  }
  75% {
    transform: rotate(-6deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .blob,
  .group:hover .icon {
    animation: none;
  }
}
</style>
