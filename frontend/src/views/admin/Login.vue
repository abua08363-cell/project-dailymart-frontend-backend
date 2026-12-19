<script setup>
import { reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "../../store/auth";
import { adminDark } from "../../composables/useDailyMartTheme";

const auth = useAuth();
const route = useRoute();
const router = useRouter();

const form = reactive({ email: "", password: "" });
const errors = ref({});
const errorMessage = ref("");
const isSubmitting = ref(false);
const showPassword = ref(false);
const shake = ref(false);

function triggerShake() {
  shake.value = false;
  // paksa reflow supaya animasi bisa diulang
  requestAnimationFrame(() => {
    shake.value = true;
    setTimeout(() => (shake.value = false), 550);
  });
}

async function submit() {
  isSubmitting.value = true;
  errors.value = {};
  errorMessage.value = "";

  try {
    await auth.login(form);

    const redirect = route.query.redirect;
    router.push(
      typeof redirect === "string" && redirect.startsWith("/")
        ? redirect
        : "/admin/dashboard",
    );
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {};
    } else if (error.response?.status === 429) {
      errorMessage.value =
        "Terlalu banyak percobaan login. Coba lagi dalam 1 menit.";
    } else {
      errorMessage.value = `${error.message}. Pastikan backend berjalan di localhost:8000.`;
    }
    triggerShake();
  } finally {
    isSubmitting.value = false;
  }
}
</script>

<template>
  <main
    :class="['relative flex min-h-screen items-center justify-center overflow-hidden p-4 sm:p-8 transition-colors duration-300', adminDark ? 'dark bg-[#06130D]' : 'bg-[#164b35]']"
  >
    <!-- BACKGROUND DECORATION -->
    <div
      class="drift-a pointer-events-none absolute -left-24 -top-28 h-80 w-80 rounded-full bg-emerald-300/10 blur-3xl"
    ></div>
    <div
      class="drift-b pointer-events-none absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-lime-300/10 blur-3xl"
    ></div>
    <div
      class="spin-square pointer-events-none absolute right-[25%] top-0 h-72 w-72 rotate-45 bg-white/[0.025]"
    ></div>

    <!-- Partikel kecil melayang -->
    <span
      class="particle"
      style="left: 8%; --s: 10px; --t: 14s; --d: 0s"
    ></span>
    <span
      class="particle"
      style="left: 22%; --s: 6px; --t: 11s; --d: 3s"
    ></span>
    <span
      class="particle"
      style="left: 41%; --s: 8px; --t: 16s; --d: 6s"
    ></span>
    <span
      class="particle"
      style="left: 63%; --s: 5px; --t: 12s; --d: 1s"
    ></span>
    <span
      class="particle"
      style="left: 78%; --s: 9px; --t: 15s; --d: 4s"
    ></span>
    <span
      class="particle"
      style="left: 92%; --s: 6px; --t: 13s; --d: 8s"
    ></span>

    <!-- LOGIN CARD -->
    <section
      class="card-in relative grid w-full max-w-[1120px] overflow-hidden rounded-[30px] bg-[#f9fbf9] shadow-2xl shadow-black/25 transition-colors duration-300 dark:bg-[#10251A] lg:min-h-[610px] lg:grid-cols-[1.08fr_0.92fr]"
    >
      <!-- LEFT ILLUSTRATION PANEL -->
      <div
        class="relative hidden overflow-hidden bg-white transition-colors duration-300 dark:bg-[#0B1B12] lg:flex lg:items-center lg:justify-center"
      >
        <!-- Organic shapes -->
        <div
          class="blob-a absolute -left-24 -top-24 h-80 w-80 rounded-full bg-[#e6f2ed] dark:bg-[#173D29]"
        ></div>
        <div
          class="blob-b absolute bottom-10 left-12 h-72 w-72 rounded-full bg-[#edf5f1] dark:bg-[#123321]"
        ></div>
        <div
          class="blob-a absolute right-12 top-20 h-20 w-20 rounded-full bg-[#e5f0eb] dark:bg-[#173D29]"
        ></div>

        <div
          class="relative z-10 flex w-full flex-col items-center px-12 py-12"
        >
          <!-- BRAND -->
          <div
            class="rise mb-8 flex w-full items-center gap-3"
            style="--d: 350ms"
          >
            <div
              class="logo-wiggle flex h-14 w-14 items-center justify-center rounded-2xl border-2 border-[#c8ad68] bg-[#145238] text-white shadow-lg"
            >
              <svg
                viewBox="0 0 24 24"
                class="h-8 w-8"
                fill="none"
                stroke="currentColor"
                stroke-width="1.6"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <circle cx="9" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
                <path
                  d="M2 3h2l2.4 11.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6L22 7H5"
                />
                <path d="M8 11h11M9 8l1 6M17 8l-1 6" />
              </svg>
            </div>

            <div>
              <p class="text-2xl font-black tracking-tight text-[#174a34] dark:text-[#F0F7F1]">
                Daily<span class="text-[#b18b42]">Mart</span>
              </p>
              <p class="text-xs text-gray-500 dark:text-[#91AA98]">
                Segar, berkualitas, setiap hari
              </p>
            </div>
          </div>

          <!-- GROCERY ILLUSTRATION -->
          <div
            class="relative flex h-[340px] w-full items-center justify-center"
          >
            <div
              class="pulse-ring absolute h-[290px] w-[290px] rounded-full bg-[#dcece4] dark:bg-[#173D29]"
            ></div>
            <div
              class="pulse-ring absolute h-[230px] w-[230px] rounded-full border border-white/80 bg-[#cce2d7]/70 dark:border-[#315840] dark:bg-[#1C4931]/70"
              style="animation-delay: 1.2s"
            ></div>

            <svg
              viewBox="0 0 420 340"
              class="relative z-10 w-full max-w-[410px]"
              fill="none"
            >
              <!-- Ground -->
              <ellipse
                class="shadow-pulse"
                cx="210"
                cy="292"
                rx="145"
                ry="15"
                fill="#A8CDB9"
                opacity=".4"
                style="transform-origin: 210px 292px"
              />

              <!-- Decorative leaves -->
              <g class="sway" style="transform-origin: 90px 260px">
                <path
                  d="M90 260C54 213 70 178 112 161C119 205 113 234 90 260Z"
                  fill="#5B9874"
                />
                <path
                  d="M90 260C91 219 101 194 112 161"
                  stroke="#D7E9DC"
                  stroke-width="2"
                />
              </g>

              <g
                class="sway"
                style="transform-origin: 321px 270px; animation-delay: -2s"
              >
                <path
                  d="M321 270C298 225 319 198 357 192C354 229 344 253 321 270Z"
                  fill="#75A98A"
                />
                <path d="M321 270L357 192" stroke="#E2F1E7" stroke-width="2" />
              </g>

              <!-- Basket + isi (naik turun pelan) -->
              <g class="basket-bob">
                <!-- Shopping basket -->
                <path
                  d="M112 146L143 250Q147 261 160 261H276Q288 261 292 249L319 146H112Z"
                  fill="#145238"
                />
                <path
                  d="M153 147C158 89 271 89 278 147"
                  stroke="#145238"
                  stroke-width="13"
                  stroke-linecap="round"
                />
                <path
                  d="M129 169H301M139 202H291M149 235H282"
                  stroke="#6DAA82"
                  stroke-width="3"
                  opacity=".8"
                />
                <path
                  d="M165 154L179 253M207 151L211 257M251 151L243 255M286 154L268 253"
                  stroke="#6DAA82"
                  stroke-width="3"
                  opacity=".8"
                />

                <!-- Vegetables: tiap item punya gerak sendiri -->
                <g
                  class="pop"
                  style="transform-origin: 150px 145px; animation-delay: 0.9s"
                >
                  <path
                    d="M143 145C120 104 144 78 170 95C185 111 171 139 143 145Z"
                    fill="#69A66E"
                  />
                </g>
                <g
                  class="pop"
                  style="transform-origin: 175px 143px; animation-delay: 1s"
                >
                  <path
                    d="M167 143C155 102 179 72 203 95C210 119 193 139 167 143Z"
                    fill="#8DBE78"
                  />
                </g>
                <g
                  class="pop"
                  style="transform-origin: 218px 143px; animation-delay: 1.1s"
                >
                  <path
                    d="M196 143C194 105 221 85 242 108C245 128 222 143 196 143Z"
                    fill="#4F9564"
                  />
                </g>

                <g class="hop" style="transform-origin: 245px 122px">
                  <circle cx="245" cy="122" r="23" fill="#E9A34D" />
                  <path
                    d="M244 99C237 85 250 80 260 88"
                    stroke="#5B9864"
                    stroke-width="7"
                    stroke-linecap="round"
                  />
                </g>

                <g
                  class="hop"
                  style="transform-origin: 278px 142px; animation-delay: -1.1s"
                >
                  <circle cx="278" cy="142" r="18" fill="#D85C4D" />
                  <path
                    d="M276 123L281 115"
                    stroke="#5D9864"
                    stroke-width="5"
                    stroke-linecap="round"
                  />
                </g>

                <g
                  class="hop"
                  style="transform-origin: 192px 117px; animation-delay: -2.2s"
                >
                  <circle cx="192" cy="117" r="17" fill="#E4B34E" />
                  <path
                    d="M190 100L196 91"
                    stroke="#5D9864"
                    stroke-width="5"
                    stroke-linecap="round"
                  />
                </g>
              </g>

              <!-- Sparkle kecil -->
              <circle
                class="twinkle"
                cx="126"
                cy="133"
                r="5"
                fill="#F4CE85"
                style="transform-origin: 126px 133px"
              />
              <circle
                class="twinkle"
                cx="299"
                cy="116"
                r="5"
                fill="#F4CE85"
                style="transform-origin: 299px 116px; animation-delay: 0.7s"
              />
              <circle
                class="twinkle"
                cx="109"
                cy="183"
                r="4"
                fill="#F4CE85"
                style="transform-origin: 109px 183px; animation-delay: 1.4s"
              />
              <circle
                class="twinkle"
                cx="316"
                cy="188"
                r="4"
                fill="#F4CE85"
                style="transform-origin: 316px 188px; animation-delay: 2.1s"
              />
            </svg>

            <div
              class="float-a absolute right-5 top-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white dark:bg-[#0B1B12] text-2xl shadow-md"
            >
              🥬
            </div>
            <div
              class="float-b absolute bottom-6 left-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white dark:bg-[#0B1B12] text-2xl shadow-md"
            >
              🍊
            </div>
          </div>

          <!-- DESCRIPTION -->
          <div class="rise mt-2 text-center" style="--d: 700ms">
            <h2 class="text-2xl font-bold text-[#174a34] dark:text-[#F0F7F1]">
              Belanja Lebih Mudah
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-6 text-gray-500 dark:text-[#91AA98]">
              Kelola produk, pesanan, dan aktivitas toko DailyMart dalam satu
              tempat.
            </p>
          </div>
        </div>

        <div class="absolute bottom-5 left-10 text-[10px] text-gray-400 dark:text-[#91AA98]">
          © {{ new Date().getFullYear() }} DailyMart. All rights reserved.
        </div>
      </div>

      <!-- RIGHT LOGIN PANEL -->
      <div
        class="relative flex items-center justify-center overflow-hidden bg-[#174b35] px-6 py-12 transition-colors duration-300 dark:bg-[#081B11] sm:px-12 lg:px-14"
      >
        <div
          class="spin-slow pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full border-[35px] border-white/[0.035]"
        ></div>
        <div
          class="drift-b pointer-events-none absolute -bottom-28 -left-24 h-72 w-72 rounded-full bg-emerald-300/[0.06] blur-2xl"
        ></div>

        <div class="relative z-10 w-full max-w-[360px]" :class="{ shake }">
          <!-- MOBILE BRAND -->
          <div
            class="rise mb-10 flex items-center gap-3 lg:hidden"
            style="--d: 300ms"
          >
            <div
              class="logo-wiggle flex h-12 w-12 items-center justify-center rounded-xl border border-emerald-300/40 bg-emerald-700 text-white"
            >
              <svg
                viewBox="0 0 24 24"
                class="h-7 w-7"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
              >
                <circle cx="9" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
                <path
                  d="M2 3h2l2.4 11.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6L22 7H5"
                />
              </svg>
            </div>
            <div>
              <p class="text-xl font-black text-white">DailyMart</p>
              <p class="text-[10px] tracking-widest text-emerald-300">
                GROCERY ADMIN
              </p>
            </div>
          </div>

          <div class="mb-8">
            <div
              class="rise mb-5 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.08] px-3 py-1.5"
              style="--d: 400ms"
            >
              <span class="relative flex h-2 w-2">
                <span
                  class="ping absolute inline-flex h-full w-full rounded-full bg-emerald-300"
                ></span>
                <span
                  class="relative inline-flex h-2 w-2 rounded-full bg-emerald-300"
                ></span>
              </span>
              <span class="text-xs font-medium text-emerald-100"
                >Admin Panel</span
              >
            </div>

            <h1
              class="rise text-3xl font-bold tracking-tight text-white sm:text-4xl"
              style="--d: 500ms"
            >
              Selamat Datang
              <span class="wave inline-block" aria-hidden="true">👋</span>
            </h1>
            <p
              class="rise mt-2 text-sm leading-6 text-emerald-100/70"
              style="--d: 600ms"
            >
              Masuk untuk mengelola toko DailyMart.
            </p>
          </div>

          <!-- ERROR MESSAGE -->
          <Transition name="alert">
            <div
              v-if="errorMessage"
              class="mb-5 rounded-xl border border-red-300/20 bg-red-500/10 px-4 py-3 text-sm text-red-100"
              role="alert"
            >
              {{ errorMessage }}
            </div>
          </Transition>

          <!-- LOGIN FORM -->
          <form class="space-y-5" @submit.prevent="submit">
            <div class="rise" style="--d: 700ms">
              <label
                for="email"
                class="mb-2 block text-sm font-medium text-emerald-50"
              >
                Email
              </label>
              <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="username"
                placeholder="Masukkan email admin"
                required
                class="field w-full rounded-full border border-white/10 bg-[#103c2b] px-5 py-3.5 text-sm text-white outline-none transition duration-300 placeholder:text-emerald-100/40 focus:-translate-y-0.5 focus:border-emerald-300 focus:ring-4 focus:ring-emerald-300/20"
                :class="{ '!border-red-300': errors.email }"
              />
              <Transition name="alert">
                <p v-if="errors.email" class="mt-2 text-xs text-red-200">
                  {{ errors.email[0] }}
                </p>
              </Transition>
            </div>

            <div class="rise" style="--d: 800ms">
              <label
                for="password"
                class="mb-2 block text-sm font-medium text-emerald-50"
              >
                Password
              </label>
              <div class="relative">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="Masukkan password"
                  required
                  class="field w-full rounded-full border border-white/10 bg-[#103c2b] px-5 py-3.5 pr-14 text-sm text-white outline-none transition duration-300 placeholder:text-emerald-100/40 focus:-translate-y-0.5 focus:border-emerald-300 focus:ring-4 focus:ring-emerald-300/20"
                  :class="{ '!border-red-300': errors.password }"
                />
                <button
                  type="button"
                  class="absolute right-5 top-1/2 -translate-y-1/2 text-xs font-medium text-emerald-200/70 transition hover:text-white active:scale-90"
                  @click="showPassword = !showPassword"
                >
                  {{ showPassword ? "Sembunyi" : "Lihat" }}
                </button>
              </div>
              <Transition name="alert">
                <p v-if="errors.password" class="mt-2 text-xs text-red-200">
                  {{ errors.password[0] }}
                </p>
              </Transition>
            </div>

            <button
              type="submit"
              class="rise btn-shine relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-full bg-[#77c6b2] px-5 py-3.5 text-sm font-bold text-[#123f31] shadow-lg shadow-black/10 transition duration-300 hover:-translate-y-0.5 hover:bg-[#91d8c5] hover:shadow-xl hover:shadow-emerald-300/20 active:translate-y-0 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
              style="--d: 900ms"
              :disabled="isSubmitting"
            >
              <span
                v-if="isSubmitting"
                class="spinner h-4 w-4 rounded-full border-2 border-[#123f31]/30 border-t-[#123f31]"
              ></span>
              {{ isSubmitting ? "Memproses..." : "Masuk ke Dashboard" }}
            </button>
          </form>

          <div class="rise mt-10 text-center" style="--d: 1000ms">
            <p class="text-xs leading-6 text-emerald-100/60">
              Akses khusus administrator DailyMart.
              <br />
              Pastikan akun yang digunakan sudah terdaftar.
            </p>
          </div>
        </div>

        <div
          class="absolute bottom-5 right-7 text-[10px] text-emerald-100/40 lg:right-10"
        >
          DailyMart Management System
        </div>
      </div>
    </section>
  </main>
</template>

<style scoped>
/* ---------- Masuk halaman (satu urutan terorkestrasi) ---------- */
.card-in {
  animation: card-in 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
}
@keyframes card-in {
  from {
    opacity: 0;
    transform: translateY(32px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

.rise {
  animation: rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
  animation-delay: var(--d, 0ms);
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(18px);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

/* ---------- Latar belakang ---------- */
.drift-a {
  animation: drift-a 16s ease-in-out infinite;
}
.drift-b {
  animation: drift-b 20s ease-in-out infinite;
}
@keyframes drift-a {
  50% {
    transform: translate(60px, 40px) scale(1.12);
  }
}
@keyframes drift-b {
  50% {
    transform: translate(-50px, -45px) scale(1.1);
  }
}

.spin-slow {
  animation: spin-slow 60s linear infinite;
}
@keyframes spin-slow {
  to {
    transform: rotate(360deg);
  }
}
.spin-square {
  animation: spin-square 80s linear infinite;
}
@keyframes spin-square {
  from {
    transform: rotate(45deg);
  }
  to {
    transform: rotate(405deg);
  }
}

.blob-a {
  animation: blob 14s ease-in-out infinite;
}
.blob-b {
  animation: blob 18s ease-in-out infinite reverse;
}
@keyframes blob {
  50% {
    transform: translate(18px, 14px) scale(1.07);
  }
}

.particle {
  position: absolute;
  bottom: -20px;
  width: var(--s);
  height: var(--s);
  border-radius: 9999px;
  background: rgba(167, 243, 208, 0.35);
  pointer-events: none;
  animation: particle var(--t) linear infinite;
  animation-delay: var(--d);
}
@keyframes particle {
  0% {
    transform: translateY(0) translateX(0);
    opacity: 0;
  }
  10% {
    opacity: 1;
  }
  90% {
    opacity: 0.8;
  }
  100% {
    transform: translateY(-105vh) translateX(30px);
    opacity: 0;
  }
}

/* ---------- Ilustrasi ---------- */
.pulse-ring {
  animation: pulse-ring 5s ease-in-out infinite;
}
@keyframes pulse-ring {
  50% {
    transform: scale(1.06);
  }
}

.basket-bob {
  animation: basket-bob 4.5s ease-in-out infinite;
}
@keyframes basket-bob {
  50% {
    transform: translateY(-7px);
  }
}

.shadow-pulse {
  animation: shadow-pulse 4.5s ease-in-out infinite;
}
@keyframes shadow-pulse {
  50% {
    transform: scaleX(0.9);
    opacity: 0.25;
  }
}

.sway {
  animation: sway 5s ease-in-out infinite;
}
@keyframes sway {
  0%,
  100% {
    transform: rotate(-4deg);
  }
  50% {
    transform: rotate(5deg);
  }
}

/* sayur muncul memantul saat halaman dibuka */
.pop {
  animation: pop 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}
@keyframes pop {
  from {
    opacity: 0;
    transform: translateY(40px) scale(0.6);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

/* buah melompat kecil, bergantian */
.hop {
  animation: hop 3.6s ease-in-out infinite;
}
@keyframes hop {
  0%,
  60%,
  100% {
    transform: translateY(0) rotate(0);
  }
  72% {
    transform: translateY(-9px) rotate(-6deg);
  }
  84% {
    transform: translateY(0) rotate(3deg);
  }
}

.twinkle {
  animation: twinkle 3s ease-in-out infinite;
}
@keyframes twinkle {
  0%,
  100% {
    opacity: 0.25;
    transform: scale(0.6);
  }
  50% {
    opacity: 1;
    transform: scale(1.4);
  }
}

.float-a {
  animation: float 5s ease-in-out infinite;
}
.float-b {
  animation: float 6s ease-in-out infinite;
  animation-delay: -2s;
}
@keyframes float {
  50% {
    transform: translateY(-12px) rotate(6deg);
  }
}

.logo-wiggle {
  animation: wiggle 6s ease-in-out infinite 2s;
}
@keyframes wiggle {
  0%,
  90%,
  100% {
    transform: rotate(0);
  }
  93% {
    transform: rotate(-10deg);
  }
  96% {
    transform: rotate(8deg);
  }
}

/* ---------- Panel login ---------- */
.ping {
  animation: ping 1.8s cubic-bezier(0, 0, 0.2, 1) infinite;
}
@keyframes ping {
  75%,
  100% {
    transform: scale(2.6);
    opacity: 0;
  }
}

.wave {
  transform-origin: 70% 70%;
  animation: wave 2.4s ease-in-out 1.2s 2;
}
@keyframes wave {
  0%,
  60%,
  100% {
    transform: rotate(0);
  }
  10%,
  30% {
    transform: rotate(14deg);
  }
  20%,
  40% {
    transform: rotate(-8deg);
  }
  50% {
    transform: rotate(10deg);
  }
}

/* kilau di tombol saat hover */
.btn-shine::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.45) 50%,
    transparent 70%
  );
  transform: translateX(-120%);
}
.btn-shine:not(:disabled):hover::after {
  transition: transform 0.8s ease;
  transform: translateX(120%);
}

.spinner {
  animation: spin 0.7s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* ---------- Umpan balik error ---------- */
.shake {
  animation: shake 0.5s cubic-bezier(0.36, 0.07, 0.19, 0.97);
}
@keyframes shake {
  10%,
  90% {
    transform: translateX(-2px);
  }
  20%,
  80% {
    transform: translateX(4px);
  }
  30%,
  50%,
  70% {
    transform: translateX(-7px);
  }
  40%,
  60% {
    transform: translateX(7px);
  }
}

.alert-enter-active,
.alert-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.3s ease;
}
.alert-enter-from,
.alert-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

/* ---------- Hormati preferensi pengguna ---------- */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
  .particle {
    display: none;
  }
}
</style>
