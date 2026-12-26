```vue
<template>
  <footer
    id="footer"
    class="relative mt-6"
    :style="{
      '--footer-bg': customerDark ? '#031A10' : '#0e3022',
      '--footer-muted': customerDark ? '#A9C0AE' : 'rgba(220,252,231,.8)',
      '--footer-subtle': customerDark ? '#91AA98' : 'rgba(187,247,208,.7)',
      '--footer-divider': customerDark ? '#244632' : 'rgba(255,255,255,.1)',
    }"
  >
    <svg
      class="block w-full"
      viewBox="0 0 1440 70"
      preserveAspectRatio="none"
      aria-hidden="true"
      style="height: 40px"
    >
      <path
        d="M0,34 C240,78 480,0 720,32 C960,64 1200,8 1440,34 L1440,70 L0,70 Z"
        :style="{ fill: 'var(--footer-bg)' }"
      />
    </svg>

    <div class="text-white" :style="{ backgroundColor: customerDark ? '#031A10' : '#0e3022' }">
      <div
        class="customer-footer-grid mx-auto grid max-w-[1400px] grid-cols-2 gap-x-6 gap-y-10 px-5 pb-10 pt-4 sm:px-6 md:grid-cols-4 lg:grid-cols-[1.6fr_1fr_1fr_1fr_1.3fr] lg:gap-x-10 lg:px-8"
      >
        <div class="col-span-2 md:col-span-4 lg:col-span-1">
          <div class="flex items-center gap-3">
            <img
              src="/images/logoDailyMart.jpeg"
              alt="DailyMart"
              class="h-16 w-auto max-w-full rounded-full object-cover transition duration-300 hover:scale-105"
            />
            <span class="flex flex-col leading-none">
          <span class="text-[25px] font-black tracking-[-0.8px] text-[#123d28] dark:text-white">
            Daily<span class="text-[#c49a45]">Mart</span>
          </span>
          <span class="mt-1.5 text-[9px] font-bold uppercase tracking-[3px] text-[#789080] dark:text-emerald-300">
            Fresh Everyday
          </span>
        </span>
          </div>

          <p
            class="mt-4 max-w-sm text-sm leading-7" style="color: var(--footer-muted)"
          >
            Toko serba ada untuk kebutuhan harian dan perlengkapan rumah,
            dipercaya banyak keluarga.
          </p>

          <div class="mt-5 flex gap-2.5">
            <a
              v-for="s in socials"
              :key="s.label"
              href="#"
              :aria-label="s.label"
              class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-sm font-bold transition hover:-translate-y-0.5 hover:bg-[#e3bf63] hover:text-[#2a1f00]"
              >{{ s.icon }}</a
            >
          </div>
        </div>

        <div>
          <h3 class="footer-title">Tautan Cepat</h3>
          <ul
            class="mt-4 grid gap-3 text-sm" style="color: var(--footer-muted)"
          >
            <li v-for="link in quickLinks" :key="link.href">
              <a :href="link.href" class="footer-link">{{ link.label }}</a>
            </li>
          </ul>
        </div>

        <div>
          <h3 class="footer-title">Layanan Pelanggan</h3>
          <ul
            class="mt-4 grid gap-3 text-sm" style="color: var(--footer-muted)"
          >
            <li v-for="item in services" :key="item.label">
              <button
                v-if="item.action === 'transactions'"
                type="button"
                class="footer-link text-left"
                @click="$emit('open-transactions')"
              >
                {{ item.label }}
              </button>

              <RouterLink
                v-else
                :to="item.href"
                class="footer-link"
              >
                {{ item.label }}
              </RouterLink>
            </li>
          </ul>
        </div>

        <div>
          <h3 class="footer-title">Kategori</h3>
          <ul
            class="mt-4 grid gap-3 text-sm" style="color: var(--footer-muted)"
          >
            <li v-for="category in categories.slice(0, 6)" :key="category.id">
              <button
                type="button"
                class="footer-link text-left"
                @click="$emit('select-category', category.name)"
              >
                {{ category.name }}
              </button>
            </li>
          </ul>
        </div>

        <div class="col-span-2 md:col-span-1">
          <h3 class="footer-title">Hubungi Kami</h3>
          <ul
            class="mt-4 grid gap-3 text-sm leading-6" style="color: var(--footer-muted)"
          >
            <li class="flex items-start gap-3">
              <span class="contact-icon">📍</span>
              <span>Daily Mart Indonesia</span>
            </li>

            <li class="flex items-start gap-3">
              <span class="contact-icon">📞</span>
              <span>Informasi Kontak</span>
            </li>

            <li class="flex items-start gap-3">
              <span class="contact-icon">✉</span>
              <a
                href="mailto:support@dailymart.com"
                class="break-all transition hover:text-[#e3bf63]"
              >
                support@dailymart.com
              </a>
            </li>
          </ul>
        </div>
      </div>

      <div class="border-t" :style="{ borderColor: 'var(--footer-divider)' }">
        <div
          class="mx-auto flex max-w-[1400px] flex-col items-center gap-4 px-5 py-5 sm:px-6 md:flex-row md:justify-between lg:px-8"
        >
          <div class="flex flex-wrap items-center justify-center gap-2">
            <span class="mr-1 text-xs" style="color: var(--footer-subtle)">
              Pembayaran:
            </span>
            <span class="pay text-[#1a3a8f]">VISA</span>
            <span class="pay text-[#e8531f]">Mastercard</span>
            <span class="pay text-[#1a3a8f]">Transfer</span>
            <span class="pay text-[#1d5a2a]">E-Wallet</span>
          </div>

          <p class="text-center text-xs" style="color: var(--footer-subtle)">
            © {{ new Date().getFullYear() }} Daily Mart. All Rights Reserved.
          </p>
        </div>
      </div>
    </div>

    <Transition name="pop">
      <button
        v-if="showTop"
        type="button"
        aria-label="Kembali ke atas"
        class="fixed bottom-4 right-4 z-30 flex h-11 w-11 items-center justify-center rounded-full text-lg text-[#e3bf63] shadow-xl ring-2 ring-[#e3bf63]/60 transition hover:-translate-y-1 hover:bg-[#1f6b44] sm:bottom-5 sm:right-5 sm:h-12 sm:w-12"
        @click="toTop"
        :style="{ backgroundColor: customerDark ? '#031A10' : '#0e3022' }"
      >
        ↑
      </button>
    </Transition>
  </footer>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { customerDark } from "../../composables/useDailyMartTheme";

defineProps({
  categories: { type: Array, default: () => [] },
});

defineEmits(["select-category", "open-transactions"]);

const socials = [
  { icon: "f", label: "Facebook" },
  { icon: "◎", label: "Instagram" },
  { icon: "𝕏", label: "X" },
  { icon: "℗", label: "Pinterest" },
];

const quickLinks = [
  { label: "Beranda", href: "#top" },
  { label: "Tentang Kami", href: "#tentang" },
  { label: "Belanja", href: "#produk" },
  { label: "Promo", href: "#promo" },
  { label: "Kontak", href: "#footer" },
];

const services = [
  { label: "Lacak Pesanan", action: "transactions" },
  { label: "Cara Pemesanan", href: "/bantuan/cara-pemesanan" },
  { label: "Pengiriman", href: "/bantuan/pengiriman" },
  { label: "Pengembalian", href: "/bantuan/pengembalian" },
  { label: "Kebijakan Privasi", href: "/bantuan/kebijakan-privasi" },
];

const showTop = ref(false);

function onScroll() {
  showTop.value = (window.scrollY || 0) > 600;
}

function toTop() {
  window.scrollTo({ top: 0, behavior: "smooth" });
}

onMounted(() => {
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });
});

onBeforeUnmount(() => {
  window.removeEventListener("scroll", onScroll);
});
</script>

<style scoped>

:global(html) {
  scroll-behavior: smooth;
  scroll-padding-top: 90px;
}

.footer-title {
  position: relative;
  padding-bottom: 0.6rem;
  font-family: inherit;
  font-size: 1rem;
  font-weight: 700;
  color: #e3bf63;
}

.footer-title::after {
  content: "";
  position: absolute;
  left: 0;
  bottom: 0;
  width: 28px;
  height: 2px;
  border-radius: 999px;
  background: rgba(227, 191, 99, 0.55);
}

.footer-link {
  display: inline-block;
  transition:
    transform 0.35s cubic-bezier(0.22, 1, 0.36, 1),
    color 0.35s ease;
}

.footer-link:hover {
  transform: translateX(4px);
  color: #e3bf63;
}

.contact-icon {
  display: inline-flex;
  height: 2rem;
  width: 2rem;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  border-radius: 0.65rem;
  background: rgba(255, 255, 255, 0.08);
  font-size: 0.85rem;
}

.pay {
  border-radius: 0.5rem;
  background: #fff;
  padding: 0.35rem 0.7rem;
  font-size: 0.7rem;
  font-weight: 700;
}

.pop-enter-active,
.pop-leave-active {
  transition:
    opacity 0.35s ease,
    transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

.pop-enter-from,
.pop-leave-to {
  opacity: 0;
  transform: translateY(14px) scale(0.8);
}

@media (prefers-reduced-motion: reduce) {
  .footer-link,
  .pop-enter-active,
  .pop-leave-active {
    transition: none;
  }
}

/* CUSTOMER FOOTER INTERACTIONS */
.customer-footer-grid > div:nth-child(1) > div:first-child span {
  transition: transform .4s cubic-bezier(.22, 1, .36, 1);
}

.customer-footer-grid > div:nth-child(1) > div:first-child span:hover {
  transform: rotate(-8deg) scale(1.08);
}

.customer-footer-grid a[aria-label] {
  transition:
    transform .3s cubic-bezier(.22, 1, .36, 1),
    background-color .3s ease,
    color .3s ease;
}

.customer-footer-grid a[aria-label]:hover {
  transform: translateY(-5px) rotate(5deg);
}

.customer-footer-grid .contact-icon {
  transition:
    transform .3s ease,
    background-color .3s ease;
}

.customer-footer-grid li:hover .contact-icon {
  transform: translateY(-2px);
  background: rgba(227, 191, 99, .2);
}

.pay {
  display: inline-block;
  transition:
    transform .3s ease,
    box-shadow .3s ease;
}

.pay:hover {
  transform: translateY(-3px);
  box-shadow: 0 5px 12px rgba(0, 0, 0, .18);
}

@media (prefers-reduced-motion: reduce) {
  :global(html) {
    scroll-behavior: auto;
  }

  .footer-link,
  .pop-enter-active,
  .pop-leave-active,
  .customer-footer-grid *,
  .pay {
    transition: none !important;
  }
}
</style>
```
