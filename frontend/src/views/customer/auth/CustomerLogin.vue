<script setup>
import { reactive, ref } from "vue";
import { useRoute, useRouter, RouterLink } from "vue-router";
import { useCustomerAuth } from "../../../store/customerAuth";
import {
  customerDark,
  toggleCustomerTheme,
} from "../../../composables/useDailyMartTheme";

const auth = useCustomerAuth();
const route = useRoute();
const router = useRouter();

const form = reactive({ email: "", password: "" });
const errorMessage = ref("");
const loading = ref(false);
const showPassword = ref(false);

async function submit() {
  errorMessage.value = "";
  loading.value = true;

  try {
    await auth.login(form);

    const redirect =
      typeof route.query.redirect === "string" &&
      route.query.redirect.startsWith("/") &&
      !route.query.redirect.startsWith("//")
        ? route.query.redirect
        : "/";

    router.replace(redirect);
  } catch (error) {
    errorMessage.value =
      error.response?.data?.message ||
      "Email atau password tidak sesuai. Silakan coba lagi.";
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <main
    :class="[
      'login-scene relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-20 sm:px-8',
      customerDark ? 'dark' : '',
    ]"
  >
    <button
      type="button"
      class="absolute right-5 top-5 z-20 flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-white/10 text-xl text-white backdrop-blur transition hover:rotate-[25deg] hover:bg-white/20"
      :aria-label="customerDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
      @click="toggleCustomerTheme"
    >
      {{ customerDark ? "☀" : "☾" }}
    </button>
    <div class="glow glow-a" aria-hidden="true"></div>
    <div class="glow glow-b" aria-hidden="true"></div>

    <section
      class="login-card relative grid w-full max-w-[1040px] overflow-hidden rounded-[30px] bg-white text-[#183b2b] shadow-2xl shadow-black/30 dark:bg-[#10251A] dark:text-[#F0F7F1] lg:min-h-[640px] lg:grid-cols-2"
    >
      <div
        class="relative hidden flex-col justify-between bg-[#edf5ee] p-10 dark:bg-[#0B1B12] lg:flex"
      >
        <RouterLink to="/" class="flex items-center gap-3 self-start">
          <img
            src="/images/logoDailyMart.jpeg"
            class="h-14 w-14 rounded-full object-cover"
            alt="DailyMart"
          />
          <span class="text-2xl font-black"
            >Daily<span class="text-[#c99d3c]">Mart</span></span
          >
        </RouterLink>

        <!-- Belanjaan jatuh ke keranjang -->
        <div class="basket-scene" aria-hidden="true">
          <span class="halo"></span>
          <span class="drop" style="--x: -48px; --d: 0s">🥬</span>
          <span class="drop" style="--x: 4px; --d: 1s">🍊</span>
          <span class="drop" style="--x: 44px; --d: 2s">🥛</span>
          <span class="cart">🛒</span>
        </div>

        <div>
          <h1
            class="text-4xl font-black leading-tight text-[#174a34] dark:text-white"
          >
            Belanja kebutuhan harian jadi lebih mudah.
          </h1>
          <p class="mt-4 leading-7 text-[#5f7064] dark:text-[#91AA98]">
            Masuk ke akun DailyMart untuk melanjutkan belanja dan mengelola
            pesananmu.
          </p>
          <p class="mt-8 text-xs text-[#718075]">© DailyMart Indonesia</p>
        </div>
      </div>

      <div class="panel flex flex-col justify-center p-7 sm:p-10 lg:p-12">
        <RouterLink
          to="/"
          class="back mb-8 inline-flex items-center gap-2 self-start text-sm font-semibold text-[#45634f] dark:text-[#A9C0AE]"
        >
          <span class="arrow" aria-hidden="true">←</span> Kembali ke beranda
        </RouterLink>
        <img
          src="/images/logoDailyMart.jpeg"
          class="mb-4 h-14 w-14 rounded-full object-cover lg:hidden"
          alt="DailyMart"
        />

        <div>
          <h2 class="text-3xl font-black text-[#123d28] dark:text-white">
            Masuk Akun
          </h2>
          <p class="mt-2 text-sm leading-6 text-[#718075] dark:text-[#A9C0AE]">
            Selamat datang kembali. Masuk untuk melanjutkan belanja.
          </p>
        </div>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
          <div>
            <label for="email" class="mb-2 block text-sm font-semibold"
              >Email</label
            >
            <input
              id="email"
              v-model.trim="form.email"
              type="email"
              autocomplete="email"
              required
              placeholder="nama@email.com"
              class="field"
            />
          </div>

          <div>
            <label for="password" class="mb-2 block text-sm font-semibold"
              >Password</label
            >
            <div class="relative">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                required
                placeholder="Masukkan password"
                class="field !pr-24"
              />
              <button
                type="button"
                class="absolute inset-y-0 right-3 text-xs font-bold text-[#27734a] dark:text-emerald-300"
                :aria-pressed="showPassword"
                @click="showPassword = !showPassword"
              >
                {{ showPassword ? "Sembunyikan" : "Lihat" }}
              </button>
            </div>
          </div>

          <Transition name="shake">
            <p
              v-if="errorMessage"
              role="alert"
              class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950/60 dark:text-red-200"
            >
              {{ errorMessage }}
            </p>
          </Transition>

          <button
            type="submit"
            :disabled="loading"
            class="submit relative flex w-full items-center justify-center gap-3 overflow-hidden rounded-xl px-5 py-4 font-extrabold text-white"
          >
            <span v-if="loading" class="spinner" aria-hidden="true"></span>
            {{ loading ? "Memproses..." : "Masuk ke Akun" }}
          </button>
        </form>

        <p class="mt-7 text-center text-sm text-[#718075] dark:text-[#A9C0AE]">
          Belum punya akun?
          <RouterLink
            to="/akun/daftar"
            class="font-bold text-[#17613b] hover:underline dark:text-emerald-300"
            >Daftar sekarang</RouterLink
          >
        </p>
      </div>
    </section>
  </main>
</template>

<style scoped>
.login-scene {
  background: linear-gradient(135deg, #0f3b29, #1f6444, #123f2d);
  background-size: 200% 200%;
  animation: flow 12s ease infinite;
}
.login-scene.dark {
  background-image: linear-gradient(135deg, #04100a, #0d2a1b, #06130d);
}
.glow {
  position: absolute;
  width: 22rem;
  height: 22rem;
  border-radius: 50%;
  filter: blur(70px);
  pointer-events: none;
  animation: drift 9s ease-in-out infinite alternate;
}
.glow-a {
  top: -6rem;
  left: -6rem;
  background: rgba(227, 191, 99, 0.28);
}
.glow-b {
  bottom: -7rem;
  right: -5rem;
  background: rgba(110, 231, 183, 0.22);
  animation-delay: -4s;
}

.login-card {
  animation: card-in 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) both;
}
.panel > * {
  animation: rise 0.6s ease both;
}
.panel > :nth-child(2) {
  animation-delay: 0.1s;
}
.panel > :nth-child(3) {
  animation-delay: 0.2s;
}
.panel > :nth-child(4) {
  animation-delay: 0.3s;
}
.panel > :nth-child(5) {
  animation-delay: 0.4s;
}

.basket-scene {
  position: relative;
  height: 14rem;
}
.basket-scene span {
  position: absolute;
  left: 50%;
  line-height: 1;
}
.halo {
  bottom: 0;
  width: 13rem;
  height: 13rem;
  margin-left: -6.5rem;
  border-radius: 50%;
  background: #d7eadc;
  animation: pulse 5s ease-in-out infinite;
}
.dark .halo {
  background: #173d29;
}
.cart {
  bottom: 1.5rem;
  margin-left: -3.5rem;
  font-size: 7rem;
  animation: bump 1s ease-in-out infinite;
}
.drop {
  top: 0;
  margin-left: calc(var(--x) - 1.5rem);
  font-size: 3rem;
  opacity: 0;
  animation: drop 3s cubic-bezier(0.5, 0, 0.8, 0.6) var(--d) infinite;
}

.field {
  width: 100%;
  border: 1px solid #dce6d9;
  border-radius: 0.75rem;
  background: #fff;
  color: #183b2b;
  padding: 0.9rem 1rem;
  font-size: 0.875rem;
  outline: none;
  transition:
    border-color 0.25s,
    box-shadow 0.25s;
}
.field:focus {
  border-color: #27734a;
  box-shadow: 0 0 0 4px rgba(39, 115, 74, 0.16);
}
.dark .field {
  border-color: #315840;
  background: #0b1b12;
  color: #fff;
}

.submit {
  background: linear-gradient(90deg, #123d28, #2a7a50);
  box-shadow: 0 12px 24px -10px rgba(18, 61, 40, 0.6);
  transition: transform 0.2s;
}
.submit:hover:not(:disabled) {
  transform: translateY(-2px);
}
.submit:active:not(:disabled) {
  transform: scale(0.98);
}
.submit:disabled {
  cursor: wait;
  opacity: 0.75;
}
.submit::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    110deg,
    transparent 30%,
    rgba(255, 255, 255, 0.25) 50%,
    transparent 70%
  );
  transition: transform 0.7s;
}
.submit:hover:not(:disabled)::after {
  transform: translateX(100%);
}
.spinner {
  width: 1rem;
  height: 1rem;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

.arrow {
  transition: transform 0.25s;
}
.back:hover .arrow {
  transform: translateX(-4px);
}
a:focus-visible,
button:focus-visible {
  outline: 3px solid #e3bf63;
  outline-offset: 2px;
}
.shake-enter-active {
  animation: shake 0.45s;
}

@keyframes flow {
  50% {
    background-position: 100% 100%;
  }
}
@keyframes drift {
  to {
    transform: translate(50px, 35px) scale(1.15);
  }
}
@keyframes card-in {
  from {
    opacity: 0;
    transform: translateY(32px) scale(0.97);
  }
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
}
@keyframes pulse {
  50% {
    transform: scale(1.07);
  }
}
@keyframes drop {
  0% {
    opacity: 0;
    transform: translateY(-10px) rotate(-20deg);
  }
  15% {
    opacity: 1;
  }
  45% {
    opacity: 1;
    transform: translateY(105px) rotate(12deg) scale(0.8);
  }
  55%,
  100% {
    opacity: 0;
    transform: translateY(130px) scale(0.4);
  }
}
@keyframes bump {
  50% {
    transform: translateY(5px) rotate(-3deg);
  }
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
@keyframes shake {
  20%,
  60% {
    transform: translateX(-8px);
  }
  40%,
  80% {
    transform: translateX(8px);
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation: none !important;
    transition: none !important;
  }
  .drop {
    opacity: 1;
    transform: translateY(40px);
  }
}
</style>
