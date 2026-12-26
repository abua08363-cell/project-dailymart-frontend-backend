<template>
  <main
    :class="[
      'bantuan min-h-screen px-4 py-8 sm:px-6 lg:py-12',
      customerDark
        ? 'dark bg-[#06130D] text-gray-100'
        : 'bg-[#fffdf7] text-[#183b2b]',
    ]"
  >
    <div class="mx-auto max-w-6xl">
      <RouterLink
        to="/"
        class="back inline-flex items-center gap-2 text-sm font-semibold text-[#477456] dark:text-emerald-300"
      >
        <span class="arrow">←</span> Kembali ke Beranda
      </RouterLink>

      <header
        :key="'h-' + route.params.slug"
        class="hero relative mt-5 overflow-hidden rounded-[2rem] px-6 pb-24 pt-9 text-white shadow-xl sm:px-10"
      >
        <div class="blob" aria-hidden="true"></div>
        <div class="rise relative">
          <p class="text-sm font-bold text-[#e3bf63]">
            Pusat Bantuan DailyMart
          </p>
          <h1
            class="mt-3 max-w-2xl text-3xl font-black leading-tight sm:text-5xl"
          >
            {{ page.title }}
          </h1>
          <p
            class="mt-4 max-w-2xl text-sm leading-7 text-emerald-100/85 sm:text-base"
          >
            {{ page.description }}
          </p>
        </div>
        <div class="road" aria-hidden="true">
          <span class="stop left-0">🏪</span>
          <span class="track"><span class="courier">🛵</span></span>
          <span class="stop right-0">🏠</span>
        </div>
      </header>

      <div
        class="mt-8 grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-8"
      >
        <!-- Menu: dua kolom di HP, menempel di samping pada layar lebar -->
        <nav
          class="grid grid-cols-2 gap-2 lg:sticky lg:top-6 lg:grid-cols-1"
          aria-label="Menu bantuan"
        >
          <RouterLink
            v-for="(item, slug) in pages"
            :key="slug"
            :to="linkTo(slug)"
            class="menu"
            :class="{ active: route.params.slug === slug }"
          >
            <span class="text-xl">{{ item.icon }}</span> {{ item.menu }}
          </RouterLink>
        </nav>

        <div :key="route.params.slug" class="min-w-0">
          <ol v-if="page.steps">
            <li
              v-for="(step, index) in page.steps"
              :key="step.title"
              v-reveal
              class="step reveal relative flex gap-4 pb-4"
            >
              <span
                v-if="index < page.steps.length - 1"
                class="line"
                aria-hidden="true"
              ></span>
              <span class="number">{{ index + 1 }}</span>
              <div class="card flex-1 p-5">
                <h2 class="font-bold">{{ step.title }}</h2>
                <p class="muted mt-1 text-sm leading-6">{{ step.text }}</p>
              </div>
            </li>
          </ol>

          <section
            v-if="page.sections?.length"
            class="space-y-4"
            :class="{ 'mt-4': page.steps }"
          >
            <article
              v-for="section in page.sections"
              :key="section.title"
              v-reveal
              class="reveal"
            >
              <div class="card accent p-5 sm:p-6">
                <h2
                  class="text-lg font-bold text-[#24563a] dark:text-[#e3bf63]"
                >
                  {{ section.title }}
                </h2>
                <p class="muted mt-2 text-sm leading-7">{{ section.text }}</p>
              </div>
            </article>
          </section>

          <section
            v-reveal
            class="reveal cta-box mt-8 flex flex-col gap-4 rounded-3xl p-6 sm:flex-row sm:items-center sm:justify-between"
          >
            <div>
              <h2 class="text-lg font-bold">Masih membutuhkan bantuan?</h2>
              <p class="muted mt-1 text-sm leading-6">
                Kembali ke beranda untuk menemukan produk dan informasi
                DailyMart.
              </p>
            </div>
            <RouterLink
              to="/"
              class="cta inline-flex shrink-0 justify-center gap-2 rounded-xl bg-[#123d28] px-6 py-3 text-sm font-bold text-white"
            >
              Kembali Belanja <span class="arrow">→</span>
            </RouterLink>
          </section>
        </div>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed } from "vue";
import { useRoute, RouterLink } from "vue-router";
import { customerDark } from "../../composables/useDailyMartTheme";

const route = useRoute();

// Ganti bagian terakhir alamat dengan slug halaman yang dipilih
const linkTo = (slug) => route.path.replace(/[^/]+\/?$/, slug);

// Memunculkan elemen saat masuk ke layar
const vReveal = {
  mounted(el) {
    if (!("IntersectionObserver" in window))
      return el.classList.add("is-visible");
    el._observer = new IntersectionObserver(
      ([entry]) => {
        if (!entry.isIntersecting) return;
        el.classList.add("is-visible");
        el._observer.disconnect();
      },
      { threshold: 0.2 },
    );
    el._observer.observe(el);
  },
  unmounted(el) {
    el._observer?.disconnect();
  },
};

const pages = {
  "cara-pemesanan": {
    menu: "Cara pemesanan",
    icon: "🛒",
    title: "Cara Mudah Berbelanja di DailyMart",
    description:
      "Ikuti beberapa langkah sederhana untuk memilih kebutuhan harian dan menyelesaikan pesanan.",
    steps: [
      {
        title: "Pilih produk",
        text: "Jelajahi kategori atau daftar produk, lalu pilih barang yang ingin dibeli.",
      },
      {
        title: "Masukkan ke keranjang",
        text: "Atur jumlah produk dan periksa kembali daftar belanja di keranjang.",
      },
      {
        title: "Isi informasi pesanan",
        text: "Lengkapi nama, nomor HP, alamat, dan informasi lain yang diminta saat checkout.",
      },
      {
        title: "Pilih pembayaran",
        text: "Pilih metode pembayaran yang tersedia, lalu ikuti petunjuk pada halaman checkout.",
      },
      {
        title: "Simpan nomor pesanan",
        text: "Setelah pesanan berhasil dibuat, simpan nomor pesanan untuk melihat detail transaksi.",
      },
    ],
  },
  pengiriman: {
    menu: "Pengiriman",
    icon: "🚚",
    title: "Informasi Pengiriman",
    description:
      "Kami ingin pesanan sampai dengan jelas dan nyaman. Periksa informasi pengiriman sebelum menyelesaikan checkout.",
    sections: [
      {
        title: "Alamat pengiriman",
        text: "Pastikan nama penerima, nomor HP, dan alamat ditulis dengan lengkap serta mudah ditemukan.",
      },
      {
        title: "Biaya dan estimasi",
        text: "Biaya dan informasi pengiriman mengikuti rincian yang ditampilkan saat checkout atau konfirmasi admin. Periksa kembali sebelum menyelesaikan pesanan.",
      },
      {
        title: "Perkembangan pesanan",
        text: "Status pesanan dapat diperiksa melalui menu Lacak Pesanan menggunakan nomor pesanan dan nomor HP yang digunakan saat checkout.",
      },
    ],
  },
  pengembalian: {
    menu: "Pengembalian",
    icon: "📦",
    title: "Pengembalian dan Kendala Pesanan",
    description:
      "Ada barang yang tidak sesuai atau pesanan mengalami kendala? Siapkan informasi pesanan agar admin dapat membantu memeriksanya.",
    steps: [
      {
        title: "Periksa pesanan",
        text: "Cocokkan barang yang diterima dengan rincian pesanan.",
      },
      {
        title: "Siapkan bukti",
        text: "Catat nomor pesanan dan siapkan foto barang atau kemasan jika ada barang rusak, kurang, atau tidak sesuai.",
      },
      {
        title: "Hubungi admin",
        text: "Sampaikan kendala beserta bukti yang tersedia melalui kontak resmi DailyMart.",
      },
      {
        title: "Tunggu pemeriksaan",
        text: "Admin akan memeriksa informasi dan menyampaikan tindak lanjut sesuai kondisi pesanan.",
      },
    ],
    sections: [
      {
        title: "Catatan",
        text: "Pengajuan akan lebih mudah diperiksa jika disertai nomor pesanan, nama penerima, dan penjelasan kendala yang jelas. Ketentuan penyelesaian dikonfirmasi oleh admin.",
      },
    ],
  },
  "kebijakan-privasi": {
    menu: "Kebijakan privasi",
    icon: "🔒",
    title: "Kebijakan Privasi",
    description:
      "DailyMart menghargai privasi pelanggan. Berikut penjelasan singkat mengenai informasi yang diminta ketika melakukan pemesanan.",
    sections: [
      {
        title: "Informasi yang diberikan",
        text: "Saat memesan, pelanggan dapat diminta mengisi informasi seperti nama, nomor HP, dan alamat pengiriman, serta informasi transaksi yang diperlukan untuk pesanan.",
      },
      {
        title: "Penggunaan informasi",
        text: "Informasi tersebut digunakan untuk membantu memproses pesanan, menghubungi pelanggan terkait pesanan, dan membantu pemeriksaan transaksi atau kendala.",
      },
      {
        title: "Jaga informasi pribadi",
        text: "Jangan membagikan nomor pesanan, bukti pembayaran, atau informasi pribadi kepada pihak yang tidak berkepentingan. Hubungi admin jika menemukan aktivitas yang mencurigakan.",
      },
      {
        title: "Pertanyaan privasi",
        text: "Jika memiliki pertanyaan mengenai informasi yang diberikan saat berbelanja, silakan hubungi admin melalui kontak resmi DailyMart.",
      },
    ],
  },
};

const page = computed(
  () =>
    pages[route.params.slug] || {
      title: "Halaman Tidak Ditemukan",
      description:
        "Maaf, halaman bantuan yang kamu cari tidak tersedia. Silakan kembali ke beranda DailyMart.",
    },
);
</script>

<style scoped>
.hero {
  background: linear-gradient(135deg, #0e3022, #1d6143, #0e3022);
  background-size: 200% 200%;
  animation: flow 10s ease infinite;
}
.blob {
  position: absolute;
  right: -3rem;
  top: -5rem;
  width: 18rem;
  height: 18rem;
  border-radius: 50%;
  background: rgba(227, 191, 99, 0.3);
  filter: blur(50px);
  animation: float 8s ease-in-out infinite alternate;
}
.rise {
  animation: rise 0.7s ease backwards;
}
.road {
  position: absolute;
  left: 1.5rem;
  right: 1.5rem;
  bottom: 1.5rem;
  height: 2.25rem;
}
.stop {
  position: absolute;
  bottom: 0;
  font-size: 1.5rem;
}
.track {
  position: absolute;
  left: 2.5rem;
  right: 2.5rem;
  bottom: 0.25rem;
  border-bottom: 2px dashed rgba(227, 191, 99, 0.6);
}
.courier {
  position: absolute;
  bottom: 0;
  left: 0;
  font-size: 1.6rem;
  transform: translateX(-50%) scaleX(-1);
  animation: ride 6s ease-in-out infinite;
}

.menu,
.card {
  border: 1px solid #e5eadf;
  background: #fff;
  transition:
    transform 0.25s,
    border-color 0.25s,
    box-shadow 0.25s;
}
.menu {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.75rem;
  border-radius: 1rem;
  padding: 0.8rem 1rem;
  font-size: 0.875rem;
  font-weight: 700;
}
.menu:hover {
  border-color: #bd9140;
}
.card {
  border-radius: 1.25rem;
}
.card:hover {
  transform: translateY(-3px);
  border-color: #bd9140;
  box-shadow: 0 14px 30px -16px rgba(18, 61, 40, 0.35);
}
.accent {
  border-left: 4px solid #bd9140;
}
.muted {
  color: #526356;
}
.cta-box {
  border: 1px solid #e8dfc5;
  background: #fbf6e9;
}
.dark .menu,
.dark .card {
  border-color: #1d4a32;
  background: #0d2418;
}
.dark .muted {
  color: #a7c4b1;
}
.dark .cta-box {
  border-color: #1d4a32;
  background: #10291c;
}
.menu.active,
.dark .menu.active {
  border-color: #123d28;
  background: #123d28;
  color: #f3d584;
}

.number {
  position: relative;
  z-index: 1;
  display: flex;
  width: 2.75rem;
  height: 2.75rem;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: #123d28;
  color: #e3bf63;
  font-weight: 900;
}
.line {
  position: absolute;
  left: calc(1.375rem - 1px);
  top: 2.75rem;
  bottom: 0;
  width: 2px;
  background: #bd9140;
  transform: scaleY(0);
  transform-origin: top;
  transition: transform 0.7s 0.35s;
}
.reveal {
  opacity: 0;
  transform: translateY(24px);
  transition:
    opacity 0.6s,
    transform 0.6s;
}
.reveal.is-visible {
  opacity: 1;
  transform: none;
}
.step.is-visible .line {
  transform: scaleY(1);
}
.step.is-visible .number {
  animation: pop 0.5s 0.15s;
}
.arrow {
  display: inline-block;
  transition: transform 0.25s;
}
.cta:hover .arrow {
  transform: translateX(4px);
}
.back:hover .arrow {
  transform: translateX(-4px);
}
a:focus-visible {
  outline: 3px solid #bd9140;
  outline-offset: 2px;
}

@keyframes flow {
  50% {
    background-position: 100% 50%;
  }
}
@keyframes float {
  to {
    transform: translate(-30px, 25px) scale(1.15);
  }
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
}
@keyframes ride {
  0% {
    left: 0;
    opacity: 0;
  }
  10%,
  90% {
    opacity: 1;
  }
  100% {
    left: 100%;
    opacity: 0;
  }
}
@keyframes pop {
  50% {
    transform: scale(1.2);
  }
}
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
  .courier {
    left: 50%;
  }
  .reveal {
    opacity: 1;
    transform: none;
  }
}
</style>
