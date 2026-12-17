<template>
  <section
    id="kategori"
    class="relative mt-10 scroll-mt-32 rounded-[28px] border border-[#eee6cc] dark:border-[#244632] bg-[#fffdf7] dark:bg-[#10251A] p-5 shadow-[0_14px_40px_rgba(14,48,34,.06)] md:p-8"
  >
    <div v-reveal class="mb-7 flex flex-wrap items-end justify-between gap-3">
      <div>
        <span
          class="text-[10px] font-bold uppercase tracking-[0.25em] text-[#b8912f]"
        >
          Kategori
        </span>
        <h2
          class="font-display mt-1 text-2xl font-bold tracking-tight text-[#123d28] dark:text-[#F0F7F1] md:text-3xl"
        >
          Belanja per Kategori
        </h2>
        <p class="mt-1 text-xs text-[#8a917f] dark:text-[#9BB4A2]">
          Pilih kategori untuk menyaring produk
        </p>
      </div>
      <button
        v-if="selectedCategory"
        type="button"
        class="rounded-full bg-[#eef4e6] dark:bg-[#153322] px-4 py-2 text-[11px] font-bold text-[#123d28] dark:text-[#F0F7F1] transition hover:bg-[#e0ecd2]"
        @click="$emit('update:selectedCategory', '')"
      >
        Tampilkan semua ✕
      </button>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
      <button
        v-for="(category, index) in categories"
        :key="category.name"
        v-reveal="index * 60"
        type="button"
        :class="[
          'group relative rounded-3xl border p-3 pb-4 text-center transition duration-500 ease-out hover:-translate-y-1.5 hover:shadow-xl hover:shadow-[#123d28]/10',
          selectedCategory === category.name
            ? 'border-[#123d28] bg-[#f1f7ea] dark:bg-[#153322] ring-2 ring-[#e3bf63]/60'
            : 'border-[#efe8d0] dark:border-[#244632] bg-white dark:bg-[#10251A] hover:border-[#cfe0bd]',
        ]"
        @click="$emit('select-category', category.name)"
      >
        <span
          v-if="selectedCategory === category.name"
          class="absolute right-2 top-2 flex h-5 w-5 items-center justify-center rounded-full bg-[#123d28] text-[10px] text-white"
        >
          ✓
        </span>
        <div
          class="mx-auto flex h-[68px] w-[68px] items-center justify-center overflow-hidden rounded-full bg-[#eaf2e5] dark:bg-[#153322] text-3xl shadow-inner transition duration-500 ease-out group-hover:scale-110"
        >
          <img
            v-if="category.image_url"
            :src="category.image_url"
            :alt="category.name"
            class="h-full w-full object-cover"
            loading="lazy"
          />
          <span v-else>🛒</span>
        </div>
        <p class="mt-3 text-[11px] font-bold leading-4 text-[#2b3d30] dark:text-[#E0EEE3]">
          {{ category.name }}
        </p>
      </button>
    </div>
  </section>
</template>

<script setup>
import { vReveal } from "../shared/reveal.js";

defineProps({
  categories: { type: Array, default: () => [] },
  selectedCategory: { type: String, default: "" },
});

defineEmits(["update:selectedCategory", "select-category"]);
</script>
