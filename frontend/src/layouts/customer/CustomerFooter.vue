<template>
  <footer
    id="footer"
    class="relative mt-6"
    :style="{
      '--footer-bg': customerDark ? '#031A10' : '#0e3022',
      '--footer-glow': customerDark ? '#0b2e1d' : '#1a4a33',
      '--footer-muted': customerDark ? '#A9C0AE' : 'rgba(220,252,231,.82)',
      '--footer-subtle': customerDark ? '#91AA98' : 'rgba(187,247,208,.72)',
      '--footer-divider': customerDark ? '#244632' : 'rgba(255,255,255,.12)',
    }"
  >
    <!-- Gelombang berlapis dengan garis emas -->
    <svg
      class="footer-wave block w-full"
      viewBox="0 0 1440 70"
      preserveAspectRatio="none"
      aria-hidden="true"
    >
      <path
        d="M0,22 C260,62 500,-6 760,22 C1010,50 1230,0 1440,20 L1440,70 L0,70 Z"
        fill="#2f7a50"
        opacity=".28"
      />
      <path
        d="M0,34 C240,78 480,0 720,32 C960,64 1200,8 1440,34 L1440,70 L0,70 Z"
        style="fill: var(--footer-bg)"
      />
      <path
        d="M0,34 C240,78 480,0 720,32 C960,64 1200,8 1440,34"
        fill="none"
        stroke="#e3bf63"
        stroke-width="1.5"
        opacity=".7"
        vector-effect="non-scaling-stroke"
      />
    </svg>

    <div class="footer-body text-white">
      <div
        class="customer-footer-grid mx-auto grid max-w-[1400px] grid-cols-2 gap-x-6 gap-y-10 px-5 pb-12 pt-6 sm:px-6 md:grid-cols-4 lg:grid-cols-[1.6fr_1fr_1fr_1fr_1.3fr] lg:gap-x-10 lg:px-8"
      >
        <div class="col-span-2 md:col-span-4 lg:col-span-1">
          <div class="brand flex items-center gap-3">
            <img
              src="/images/logoDailyMart.jpeg"
              alt="DailyMart"
              class="brand-logo h-16 w-16 shrink-0 rounded-full object-cover"
            />
            <span class="flex flex-col leading-none">
              <span class="text-[26px] font-black tracking-[-0.8px] text-white">
                Daily<span class="text-[#e3bf63]">Mart</span>
              </span>
              <span
                class="mt-1.5 text-[9px] font-bold uppercase tracking-[3px] text-emerald-300"
              >
                Fresh Everyday
              </span>
            </span>
          </div>

          <p
            class="mt-4 max-w-sm text-sm leading-7"
            style="color: var(--footer-muted)"
          >
            Toko serba ada untuk kebutuhan harian dan perlengkapan rumah,
            dipercaya banyak keluarga.
          </p>

          <div class="mt-5 flex gap-2.5">
            <a
              v-for="s in socials"
              :key="s.label"
              :href="s.href"
              :aria-label="s.label"
              target="_blank"
              rel="noopener noreferrer"
              class="social-link"
              >{{ s.icon }}</a
            >
          </div>
        </div>

        <div>
          <h3 class="footer-title">Tautan Cepat</h3>
          <ul class="footer-list mt-4 grid gap-3 text-sm">
            <li v-for="link in quickLinks" :key="link.href">
              <a :href="link.href" class="footer-link">{{ link.label }}</a>
            </li>
          </ul>
        </div>

        <div>
          <h3 class="footer-title">Layanan Pelanggan</h3>
          <ul class="footer-list mt-4 grid gap-3 text-sm">
            <li v-for="item in services" :key="item.label">
              <button
                v-if="item.action === 'transactions'"
                type="button"
                class="footer-link text-left"
                @click="$emit('open-transactions')"
              >
                {{ item.label }}
              </button>

              <RouterLink v-else :to="item.href" class="footer-link">
                {{ item.label }}
              </RouterLink>
            </li>
          </ul>
        </div>

        <div>
          <h3 class="footer-title">Kategori</h3>
          <ul class="footer-list mt-4 grid gap-3 text-sm">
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

          <ul class="footer-list mt-4 grid gap-3 text-sm leading-6">
            <li v-for="c in contacts" :key="c.href">
              <a
                :href="c.href"
                :target="c.external ? '_blank' : undefined"
                :rel="c.external ? 'noopener noreferrer' : undefined"
                class="contact-link"
              >
                <span class="contact-icon">
                  <svg
                    viewBox="0 0 24 24"
                    width="16"
                    height="16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                  >
                    <path :d="c.path" />
                  </svg>
                </span>
                <span class="min-w-0 break-words">
                  {{ c.label }}
                  <span v-if="c.note" class="block text-xs opacity-70">
                    {{ c.note }}
                  </span>
                </span>
              </a>
            </li>
          </ul>
        </div>
      </div>

      <div class="border-t" style="border-color: var(--footer-divider)">
        <div
          class="mx-auto flex max-w-[1400px] flex-col items-center gap-4 px-5 py-5 sm:px-6 md:flex-row md:justify-between lg:px-8"
        >
          <div class="flex flex-wrap items-center justify-center gap-2">
            <span class="mr-1 text-xs" style="color: var(--footer-subtle)">
              Pembayaran:
            </span>
            <span class="pay text-[#1a3a8f]">VISA</span>
            <span class="pay text-[#c2410c]">Mastercard</span>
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
        class="to-top fixed bottom-4 right-4 z-30 flex h-11 w-11 items-center justify-center rounded-full text-lg sm:bottom-5 sm:right-5 sm:h-12 sm:w-12"
        @click="toTop"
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
  { icon: "f", label: "Facebook", href: "#" },
  {
    icon: "◎",
    label: "Instagram",
    href: "https://www.instagram.com/dailymart_nigeria/",
  },
  { icon: "𝕏", label: "X", href: "#" },
  { icon: "℗", label: "Pinterest", href: "#" },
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

const contacts = [
  {
    label: "Daily Mart Indonesia",
    note: "Universitas La Tansa Mashiro",
    href: "https://www.google.com/maps/search/?api=1&query=Universitas+La+Tansa+Mashiro",
    external: true,
    path: "M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z M9.5 10a2.5 2.5 0 1 0 5 0 2.5 2.5 0 1 0-5 0",
  },
  {
    label: "0857-1533-0893",
    href: "https://wa.me/6285715330893",
    external: true,
    path: "M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z",
  },
  {
    label: "support@dailymart.com",
    href: "mailto:support@dailymart.com",
    path: "M3 6h18v12H3z M3 7l9 7 9-7",
  },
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

.footer-wave {
  height: 52px;
  margin-bottom: -1px;
}

.footer-body {
  background:
    radial-gradient(
      ellipse 60% 70% at 8% 0%,
      var(--footer-glow),
      transparent 70%
    ),
    var(--footer-bg);
}

.brand-logo {
  box-shadow:
    0 0 0 2px #e3bf63,
    0 0 0 6px rgba(227, 191, 99, 0.15);
  transition: transform 0.35s ease;
}

.brand:hover .brand-logo {
  transform: scale(1.06);
}

.social-link {
  display: inline-flex;
  width: 2.5rem;
  height: 2.5rem;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(227, 191, 99, 0.35);
  border-radius: 999px;
  color: #e3bf63;
  font-weight: 700;
  transition:
    background-color 0.25s,
    color 0.25s,
    transform 0.25s;
}

.social-link:hover {
  background: #e3bf63;
  color: #0e3022;
  transform: translateY(-3px);
}

.footer-title {
  position: relative;
  padding-bottom: 0.7rem;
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
  width: 40px;
  height: 2px;
  border-radius: 999px;
  background: linear-gradient(90deg, #e3bf63, transparent);
}

.footer-list {
  color: var(--footer-muted);
}

.footer-link {
  position: relative;
  display: inline-block;
  transition:
    color 0.25s,
    transform 0.25s;
}

.footer-link::after {
  content: "";
  position: absolute;
  left: 0;
  right: 0;
  bottom: -2px;
  height: 1px;
  background: currentColor;
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.3s ease;
}

.footer-link:hover {
  color: #f1d585;
  transform: translateX(3px);
}

.footer-link:hover::after {
  transform: scaleX(1);
}

.contact-link {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  transition: color 0.25s;
}

.contact-link:hover {
  color: #f1d585;
}

.contact-icon {
  display: inline-flex;
  width: 2.25rem;
  height: 2.25rem;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--footer-divider);
  border-radius: 0.75rem;
  background: rgba(255, 255, 255, 0.06);
  color: #e3bf63;
  transition:
    background-color 0.25s,
    color 0.25s;
}

.contact-link:hover .contact-icon {
  background: #e3bf63;
  color: #0e3022;
}

.pay {
  display: inline-block;
  border-radius: 0.5rem;
  background: #fff;
  padding: 0.4rem 0.75rem;
  font-size: 0.7rem;
  font-weight: 800;
}

.to-top {
  background: var(--footer-bg);
  color: #e3bf63;
  box-shadow:
    0 0 0 2px rgba(227, 191, 99, 0.6),
    0 10px 24px rgba(0, 0, 0, 0.3);
  transition:
    background-color 0.25s,
    transform 0.25s;
}

.to-top:hover {
  background: #1f6b44;
  transform: translateY(-4px);
}

.social-link:focus-visible,
.footer-link:focus-visible,
.contact-link:focus-visible,
.to-top:focus-visible {
  outline: 2px solid #f1d585;
  outline-offset: 3px;
}

.pop-enter-active,
.pop-leave-active {
  transition:
    opacity 0.35s ease,
    transform 0.35s ease;
}

.pop-enter-from,
.pop-leave-to {
  opacity: 0;
  transform: translateY(14px) scale(0.8);
}

@media (prefers-reduced-motion: reduce) {
  :global(html) {
    scroll-behavior: auto;
  }

  .brand-logo,
  .social-link,
  .footer-link,
  .footer-link::after,
  .to-top,
  .pop-enter-active,
  .pop-leave-active {
    transition: none;
  }
}
</style>
