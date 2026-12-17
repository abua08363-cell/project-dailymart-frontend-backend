<template>
  <section
    id="tentang"
    class="relative mt-12 scroll-mt-32 overflow-hidden rounded-[28px] border border-[#eee6cc] dark:border-[#244632] bg-[#fffdf7] dark:bg-[#10251A] px-5 py-10 shadow-[0_14px_40px_rgba(14,48,34,.06)] md:px-8"
  >
    <div
      class="pointer-events-none absolute -right-20 -top-20 h-60 w-60 rounded-full bg-[#e6efd9]/70 blur-2xl"
    ></div>

    <div v-reveal class="relative text-center">
      <span
        class="text-[10px] font-bold uppercase tracking-[0.25em] text-[#b8912f]"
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
        class="group rounded-3xl border border-[#efe8d0] dark:border-[#244632] bg-gradient-to-b from-white dark:from-[#10251A] to-[#faf7ea] dark:to-[#153322] p-5 transition duration-500 ease-out hover:-translate-y-2 hover:border-[#e3bf63]/70 hover:shadow-xl hover:shadow-[#123d28]/10"
      >
        <div
          class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#eaf3de] to-[#d6e8c3] text-2xl shadow-inner transition duration-500 ease-out group-hover:rotate-6 group-hover:scale-110"
        >
          {{ item.icon }}
        </div>
        <h3 class="mt-4 text-sm font-extrabold text-[#123d28] dark:text-[#F0F7F1]">
          {{ item.title }}
        </h3>
        <p class="mt-1.5 text-[11px] leading-5 text-[#7b8577] dark:text-[#9BB4A2]">
          {{ item.desc }}
        </p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { vReveal } from "../shared/reveal.js";

defineProps({
  benefits: { type: Array, default: () => [] },
});
</script>
