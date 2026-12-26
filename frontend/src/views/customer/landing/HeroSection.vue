<template>
  <section
    class="relative isolate min-h-0 overflow-hidden bg-[#f5f6ee] dark:bg-[#06130D] sm:min-h-[620px]"
  >
    <!-- Soft background -->
    <div
      class="pointer-events-none absolute -left-40 -top-40 -z-10 h-[420px] w-[420px] rounded-full bg-[#e4eed6]/70 dark:bg-[#153322]/50 blur-3xl"
    ></div>

    <!-- TEXT -->
    <div
      class="relative z-20 flex min-h-0 flex-col justify-start px-5 pb-8 pt-8 sm:min-h-[620px] sm:justify-center sm:px-8 sm:pb-10 sm:pt-12 lg:w-[52%] lg:pb-0 lg:pt-0 lg:pl-[max(4rem,calc((100vw_-_80rem)/2_+_2.5rem))] lg:pr-8"
    >
      <span
        class="rise text-[11px] font-extrabold uppercase tracking-[0.08em] text-[#2f7a2f] dark:text-[#80D6A0]"
        style="--d: 0ms"
      >
        Freshness You Can Trust
      </span>

      <h1
        class="rise mt-4 text-[44px] font-extrabold leading-[1.05] tracking-[-0.035em] text-[#111] dark:text-[#F0F7F1] sm:text-[56px] lg:text-[62px]"
        style="--d: 100ms"
      >
        Fresh Groceries,
        <span class="block text-[#2f7a2f] dark:text-[#80D6A0]"
          >Better Living</span
        >
      </h1>

      <p
        class="rise mt-5 max-w-md text-[15px] leading-7 text-[#3d453d] dark:text-[#C1D5C5]"
        style="--d: 220ms"
      >
        Dapatkan buah, sayuran, dan kebutuhan harian paling segar, diantar
        langsung ke depan pintu Anda.
      </p>

      <div
        class="rise mt-7 flex flex-wrap items-center gap-3"
        style="--d: 340ms"
      >
        <a
          href="#produk"
          class="group inline-flex items-center gap-3 rounded-[4px] bg-[#1d5a2a] px-7 py-3.5 text-xs font-bold uppercase tracking-wide text-white shadow-lg shadow-[#1d5a2a]/20 transition duration-500 ease-out hover:-translate-y-0.5 hover:bg-[#256f34]"
        >
          Belanja Sekarang
          <span
            class="transition-transform duration-500 ease-out group-hover:translate-x-1"
          >
            →
          </span>
        </a>

        <a
          href="#promo"
          class="inline-flex items-center rounded-[4px] border border-[#1d5a2a]/70 bg-white/60 dark:border-[#80D6A0]/40 dark:bg-[#10251A] px-7 py-3.5 text-xs font-bold uppercase tracking-wide text-[#1d5a2a] dark:text-[#A9DDB8] transition duration-500 ease-out hover:-translate-y-0.5 hover:bg-white dark:hover:bg-[#193D2A]"
        >
          Lihat Promo
        </a>
      </div>

      <!-- Perks -->
      <div
        class="rise mt-9 grid max-w-xl grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-4"
        style="--d: 460ms"
      >
        <div
          v-for="perk in heroPerks"
          :key="perk.title"
          class="flex items-start gap-2.5"
        >
          <span class="mt-0.5 text-2xl leading-none">
            {{ perk.icon }}
          </span>

          <div class="min-w-0">
            <b
              class="block text-[11px] font-extrabold leading-4 text-[#1c241c] dark:text-[#F0F7F1]"
            >
              {{ perk.title }}
            </b>

            <span
              class="mt-0.5 block text-[10px] leading-4 text-[#6b736a] dark:text-[#9BB4A2]"
            >
              {{ perk.desc }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- IMAGE: menempel ke tepi kanan layar, tanpa animasi -->
    <div
      class="relative h-[320px] sm:h-[400px] lg:absolute lg:inset-y-0 lg:right-0 lg:h-auto lg:w-[52%]"
    >
      <img
        :src="imageSrc"
        alt="Sayuran dan buah segar di supermarket"
        class="hero-img h-full w-full select-none object-cover object-[70%_bottom] dark:brightness-[0.92] dark:contrast-[1.03] dark:saturate-[1.1]"
        loading="eager"
        draggable="false"
        @error="onImageError"
      />

      <!-- Overlay khusus dark mode: menyatukan tepi foto dengan background -->
      <div
        class="hero-dark-overlay pointer-events-none absolute inset-0 hidden dark:block"
      ></div>
    </div>
  </section>
</template>

<script setup>
import { ref } from "vue";

defineProps({
  heroPerks: {
    type: Array,
    default: () => [],
  },
});

const FALLBACK =
  "https://images.unsplash.com/photo-1542838132-92c53300491e?w=1600&q=90";

const imageSrc = ref("/images/DailyMart.png");

function onImageError() {
  if (imageSrc.value !== FALLBACK) {
    imageSrc.value = FALLBACK;
  }
}
</script>

<style scoped>
.rise {
  opacity: 0;
  animation: dm-rise 1s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  animation-delay: var(--d, 0ms);
}

.float-soft {
  animation: dm-float 6s ease-in-out infinite;
}

/* Tepi foto memudar halus ke background, tanpa garis */
.hero-img {
  -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 30%);
  mask-image: linear-gradient(to bottom, transparent 0%, #000 30%);
}

@media (min-width: 1024px) {
  .hero-img {
    -webkit-mask-image: linear-gradient(
      to right,
      transparent 0%,
      rgba(0, 0, 0, 0.6) 12%,
      #000 30%
    );
    mask-image: linear-gradient(
      to right,
      transparent 0%,
      rgba(0, 0, 0, 0.6) 12%,
      #000 30%
    );
  }
}

/* DARK MODE: vignette lebih ringan supaya foto tetap cerah */
.hero-dark-overlay {
  background:
    /* tepi kiri */
    linear-gradient(
      to right,
      #06130d 0%,
      rgba(6, 19, 13, 0.5) 15%,
      rgba(6, 19, 13, 0.12) 35%,
      transparent 55%
    ),
    /* tepi atas */
    linear-gradient(
        to bottom,
        #06130d 0%,
        rgba(6, 19, 13, 0.4) 12%,
        transparent 32%
      ),
    /* tepi kanan */
    linear-gradient(to left, rgba(6, 19, 13, 0.4) 0%, transparent 20%),
    /* tint hijau gelap tipis */
    linear-gradient(rgba(10, 32, 21, 0.12), rgba(10, 32, 21, 0.12));
}

@keyframes dm-rise {
  from {
    opacity: 0;
    transform: translateY(26px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes dm-float {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-8px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .rise,
  .float-soft {
    opacity: 1;
    animation: none;
  }
}
</style>
