<script setup>
import { computed, reactive, ref } from "vue";
import { useRouter, RouterLink } from "vue-router";
import { useCustomerAuth } from "../../../store/customerAuth";
import {
  customerDark,
  toggleCustomerTheme,
} from "../../../composables/useDailyMartTheme";

const auth = useCustomerAuth();
const router = useRouter();

const form = reactive({
  name: "",
  email: "",
  phone: "",
  password: "",
  password_confirmation: "",
});

const errorMessage = ref("");
const validationErrors = ref({});
const loading = ref(false);
const showPassword = ref(false);

const progress = computed(() => Math.min(form.password.length / 8, 1));
const matched = computed(
  () => form.password && form.password === form.password_confirmation,
);

const fields = [
  {
    key: "name",
    label: "Nama lengkap",
    type: "text",
    auto: "name",
    hint: "Nama lengkap",
    max: 100,
  },
  {
    key: "email",
    label: "Email",
    type: "email",
    auto: "email",
    hint: "nama@email.com",
  },
  {
    key: "phone",
    label: "Nomor HP",
    type: "tel",
    auto: "tel",
    hint: "Contoh: 081234567890",
    max: 20,
  },
  {
    key: "password",
    label: "Password",
    type: "password",
    auto: "new-password",
    hint: "Minimal 8 karakter",
    min: 8,
  },
  {
    key: "password_confirmation",
    label: "Konfirmasi password",
    type: "password",
    auto: "new-password",
    hint: "Ulangi password",
    min: 8,
  },
];

async function submit() {
  errorMessage.value = "";
  validationErrors.value = {};
  loading.value = true;

  try {
    await auth.register(form);
    router.replace("/");
  } catch (error) {
    if (error.response?.status === 422) {
      validationErrors.value = error.response.data.errors ?? {};
      errorMessage.value = Object.values(validationErrors.value)
        .flat()
        .join(" ");
    } else {
      errorMessage.value =
        error.response?.data?.message ||
        "Pendaftaran gagal. Silakan coba lagi.";
    }
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <main
    :class="[
      'scene relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-20',
      customerDark ? 'dark' : '',
    ]"
  >
    <button
      type="button"
      class="absolute right-5 top-5 h-11 w-11 rounded-full border border-white/20 bg-white/10 text-xl text-white transition hover:rotate-[25deg]"
      :aria-label="customerDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
      @click="toggleCustomerTheme"
    >
      {{ customerDark ? "☀" : "☾" }}
    </button>
    <span
      v-for="(icon, i) in ['🥬', '🍊', '🥛', '🍞']"
      :key="icon"
      class="floaty"
      :class="'f' + i"
      aria-hidden="true"
      >{{ icon }}</span
    >

    <section
      class="card relative w-full max-w-xl rounded-[28px] bg-[#fffdf7] p-7 text-[#183b2b] shadow-2xl dark:bg-[#10251A] dark:text-[#F0F7F1] sm:p-10"
    >
      <RouterLink
        to="/"
        class="text-sm font-semibold text-[#45634f] hover:underline dark:text-[#A9C0AE]"
        >← Kembali ke beranda</RouterLink
      >

      <div class="mt-6 flex items-center gap-3">
        <img
          src="/images/logoDailyMart.jpeg"
          alt="DailyMart"
          class="h-12 w-12 rounded-full object-cover"
        />
        <p class="text-xl font-black">
          Daily<span class="text-[#c49a45]">Mart</span>
        </p>
      </div>

      <h1 class="mt-6 text-3xl font-black">Daftar Akun</h1>
      <p class="mt-2 text-sm text-[#718075] dark:text-[#A9C0AE]">
        Buat akun untuk mulai berbelanja kebutuhan harian.
      </p>

      <form class="mt-7 space-y-4" @submit.prevent="submit">
        <div
          v-for="(f, i) in fields"
          :key="f.key"
          class="row"
          :style="{ animationDelay: 0.15 + i * 0.08 + 's' }"
        >
          <label :for="f.key" class="mb-2 block text-sm font-semibold">{{
            f.label
          }}</label>
          <input
            :id="f.key"
            v-model="form[f.key]"
            :type="f.type === 'password' && showPassword ? 'text' : f.type"
            required
            :minlength="f.min"
            :maxlength="f.max"
            :autocomplete="f.auto"
            :placeholder="f.hint"
            class="field"
            @blur="
              (f.key === 'name' || f.key === 'email' || f.key === 'phone') &&
              (form[f.key] = form[f.key].trim())
            "
          />
          <div
            v-if="f.key === 'password'"
            class="mt-2 h-1.5 overflow-hidden rounded-full bg-[#e5eee2] dark:bg-[#244632]"
            aria-hidden="true"
          >
            <div
              class="bar"
              :style="{
                transform: `scaleX(${progress})`,
                background: progress === 1 ? '#27734a' : '#d9a441',
              }"
            ></div>
          </div>
          <p
            v-if="
              f.key === 'password_confirmation' && form.password_confirmation
            "
            class="mt-1.5 text-xs font-semibold"
            :class="
              matched
                ? 'text-[#27734a] dark:text-emerald-300'
                : 'text-amber-600'
            "
          >
            {{ matched ? "✓ Password sama" : "Password belum sama" }}
          </p>
        </div>

        <label class="flex items-center gap-2 text-sm">
          <input
            v-model="showPassword"
            type="checkbox"
            class="accent-[#27734a]"
          />
          Tampilkan password
        </label>

        <p
          v-if="errorMessage"
          role="alert"
          class="error rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200"
        >
          {{ errorMessage }}
        </p>

        <button
          type="submit"
          :disabled="loading"
          class="submit flex w-full items-center justify-center gap-3 rounded-xl px-5 py-4 font-bold text-white disabled:opacity-60"
        >
          <span
            v-if="loading"
            class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
            aria-hidden="true"
          ></span>
          {{ loading ? "Membuat akun..." : "Buat Akun" }}
        </button>
      </form>

      <p class="mt-6 text-center text-sm text-[#718075] dark:text-[#A9C0AE]">
        Sudah punya akun?
        <RouterLink
          to="/akun/login"
          class="font-bold text-[#17613b] hover:underline dark:text-emerald-300"
          >Masuk di sini</RouterLink
        >
      </p>
    </section>
  </main>
</template>

<style scoped>
.scene {
  background: linear-gradient(135deg, #0f3b29, #1f6444, #123f2d);
  background-size: 200% 200%;
  animation: flow 12s ease infinite;
}
.scene.dark {
  background-image: linear-gradient(135deg, #04100a, #0d2a1b, #06130d);
}
.card {
  animation: rise 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) backwards;
}
.row {
  animation: rise 0.5s ease backwards;
}
.floaty {
  position: absolute;
  font-size: 3.5rem;
  opacity: 0.55;
  animation: float 6s ease-in-out infinite alternate;
  pointer-events: none;
}
.f0 {
  left: 8%;
  top: 18%;
}
.f1 {
  right: 10%;
  top: 24%;
  animation-delay: -2s;
}
.f2 {
  left: 12%;
  bottom: 14%;
  animation-delay: -4s;
}
.f3 {
  right: 8%;
  bottom: 10%;
  animation-delay: -1s;
}
.field {
  width: 100%;
  border: 1px solid #dce6d9;
  border-radius: 0.75rem;
  background: #fff;
  color: #183b2b;
  padding: 0.85rem 1rem;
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
.bar {
  height: 100%;
  transform-origin: left;
  transition:
    transform 0.3s,
    background 0.3s;
}
.submit {
  background: linear-gradient(90deg, #123d28, #2a7a50);
  transition:
    transform 0.2s,
    box-shadow 0.2s;
}
.submit:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 24px -10px #123d28;
}
.error {
  animation: shake 0.45s;
}
@keyframes flow {
  50% {
    background-position: 100% 100%;
  }
}
@keyframes rise {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
}
@keyframes float {
  to {
    transform: translateY(-28px) rotate(12deg);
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
}
</style>
