<script setup>
import { vReveal } from "../shared/reveal.js";

const props = defineProps({
  categories: { type: Array, default: () => [] },
  selectedCategory: { type: String, default: "" },
});

defineEmits(["update:selectedCategory", "select-category"]);

const isSelected = (name) => props.selectedCategory === name;

/* Semua warna light + dark memakai utility `dark:` di sini. */
const cardClass = (name) => [
  "group relative flex flex-col items-center rounded-3xl border p-3 pb-4 text-center outline-none transition duration-500 ease-out hover:-translate-y-1.5 hover:shadow-xl hover:shadow-[#123d28]/10 focus-visible:ring-2 focus-visible:ring-[#b8912f] dark:hover:shadow-black/30",
  isSelected(name)
    ? "border-[#123d28] bg-gradient-to-b from-[#f1f7ea] to-[#e6f0da] ring-2 ring-[#e3bf63]/70 dark:border-[#E7C66D]/70 dark:from-[#153322] dark:to-[#10251A] dark:ring-[#E7C66D]/30"
    : "border-[#efe8d0] bg-white hover:border-[#cfe0bd] dark:border-[#244632] dark:bg-[#10251A] dark:hover:border-[#3f7a58] dark:hover:bg-[#153322]",
];

const ringClass = (name) => [
  "rounded-full bg-gradient-to-br p-[3px] transition duration-500 ease-out group-hover:scale-110",
  isSelected(name)
    ? "from-[#e3bf63] to-[#1f6b44] scale-105"
    : "from-[#e8e1c6] to-[#e8e1c6] group-hover:from-[#e3bf63] group-hover:to-[#1f6b44] dark:from-[#244632] dark:to-[#244632] dark:group-hover:from-[#E7C66D] dark:group-hover:to-[#3f9a64]",
];
</script>

<template>
  <section
    id="kategori"
    class="relative mt-10 scroll-mt-32 overflow-hidden rounded-[28px] border border-[#eee6cc] bg-[#fffdf7] p-5 shadow-[0_14px_40px_rgba(14,48,34,.06)] dark:border-[#244632] dark:bg-[#0A1A11] dark:shadow-none md:p-8"
  >
    <!-- dekorasi lembut -->
    <div
      class="blob pointer-events-none absolute -left-16 -top-16 h-56 w-56 rounded-full bg-[#e3bf63]/15 blur-3xl dark:bg-[#E7C66D]/[0.06]"
    ></div>
    <div
      class="blob pointer-events-none absolute -bottom-20 -right-10 h-60 w-60 rounded-full bg-[#cfe3b8]/50 blur-3xl dark:bg-emerald-400/[0.07]"
      style="animation-delay: -4s"
    ></div>

    <div
      v-reveal
      class="relative mb-7 flex flex-wrap items-end justify-between gap-3"
    >
      <div>
        <span
          class="text-[10px] font-bold uppercase tracking-[0.25em] text-[#b8912f] dark:text-[#E7C66D]"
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

      <Transition name="chip">
        <button
          v-if="selectedCategory"
          type="button"
          class="rounded-full bg-[#eef4e6] px-4 py-2 text-[11px] font-bold text-[#123d28] transition duration-200 hover:bg-[#e0ecd2] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#b8912f] active:scale-95 dark:bg-[#153322] dark:text-[#F0F7F1] dark:hover:bg-[#1E4A32]"
          @click="$emit('update:selectedCategory', '')"
        >
          Tampilkan semua ✕
        </button>
      </Transition>
    </div>

    <div class="relative grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
      <button
        v-for="(category, index) in categories"
        :key="category.name"
        v-reveal="index * 60"
        type="button"
        :aria-pressed="isSelected(category.name)"
        :class="cardClass(category.name)"
        @click="$emit('select-category', category.name)"
      >
        <Transition name="pop">
          <span
            v-if="isSelected(category.name)"
            class="absolute right-2 top-2 z-10 flex h-5 w-5 items-center justify-center rounded-full bg-[#123d28] text-[10px] font-bold text-white shadow dark:bg-[#E7C66D] dark:text-[#123d28]"
          >
            ✓
          </span>
        </Transition>

        <span :class="ringClass(category.name)">
          <span
            class="flex h-[68px] w-[68px] items-center justify-center overflow-hidden rounded-full bg-[#eaf2e5] text-3xl ring-2 ring-white dark:bg-[#1B402B] dark:ring-[#10251A]"
          >
            <img
              v-if="category.image_url"
              :src="category.image_url"
              :alt="category.name"
              class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-110"
              loading="lazy"
            />
            <span v-else class="transition duration-500 group-hover:-rotate-12"
              >🛒</span
            >
          </span>
        </span>

        <p
          class="mt-3 text-[11px] font-bold leading-4 transition-colors duration-300"
          :class="
            isSelected(category.name)
              ? 'text-[#123d28] dark:text-[#E7C66D]'
              : 'text-[#2b3d30] dark:text-[#E0EEE3]'
          "
        >
          {{ category.name }}
        </p>
      </button>
    </div>
  </section>
</template>

<style scoped>
.blob {
  animation: dm-drift 12s ease-in-out infinite;
}

/* Tombol "Tampilkan semua" */
.chip-enter-active,
.chip-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.chip-enter-from,
.chip-leave-to {
  opacity: 0;
  transform: translateX(10px) scale(0.9);
}

/* Centang kategori terpilih */
.pop-enter-active {
  transition:
    transform 0.4s cubic-bezier(0.2, 1.8, 0.4, 1),
    opacity 0.2s ease;
}
.pop-leave-active {
  transition:
    transform 0.2s ease,
    opacity 0.2s ease;
}
.pop-enter-from,
.pop-leave-to {
  opacity: 0;
  transform: scale(0.2) rotate(-40deg);
}

@keyframes dm-drift {
  0%,
  100% {
    transform: translate(0, 0) scale(1);
  }
  50% {
    transform: translate(18px, 14px) scale(1.08);
  }
}

@media (prefers-reduced-motion: reduce) {
  .blob {
    animation: none;
  }
  .chip-enter-active,
  .chip-leave-active,
  .pop-enter-active,
  .pop-leave-active {
    transition: none;
  }
}
</style>
