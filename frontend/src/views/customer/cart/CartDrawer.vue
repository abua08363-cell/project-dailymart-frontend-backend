<template>
  <Transition name="cart" :duration="350">
    <div v-if="open" class="fixed inset-0 z-50">
      <button
        type="button"
        aria-label="Tutup keranjang"
        class="overlay absolute inset-0 h-full w-full cursor-default bg-black/45"
        @click="$emit('close')"
      ></button>

      <aside
        class="drawer absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-white shadow-2xl"
      >
        <div class="flex items-center justify-between border-b p-5">
          <div>
            <h2 class="text-lg font-extrabold text-[#1d5a2a]">
              Keranjang Belanja
            </h2>
            <p class="text-xs text-gray-500">{{ cartCount }} barang dipilih</p>
          </div>
          <button
            type="button"
            class="rounded-lg px-3 py-2 text-lg transition-colors duration-200 hover:bg-gray-100"
            aria-label="Tutup"
            @click="$emit('close')"
          >
            ✕
          </button>
        </div>

        <div
          v-if="cart.length === 0"
          class="fade-in flex flex-1 flex-col items-center justify-center p-8 text-center"
        >
          <span class="text-6xl">🛒</span>
          <h3 class="mt-4 font-bold">Keranjang masih kosong</h3>
          <p class="mt-2 text-sm text-gray-500">
            Yuk, pilih produk kebutuhanmu!
          </p>
          <button
            type="button"
            class="mt-5 rounded-lg bg-[#1d5a2a] px-5 py-3 text-sm font-bold text-white transition duration-200 hover:bg-[#256f34] active:scale-95"
            @click="$emit('close')"
          >
            Mulai Belanja
          </button>
        </div>

        <TransitionGroup
          v-else
          tag="div"
          name="item"
          class="relative flex-1 space-y-3 overflow-y-auto p-5"
        >
          <article
            v-for="item in cart"
            :key="item.id"
            class="flex items-center gap-3 rounded-xl border border-gray-100 p-3"
          >
            <div
              class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-[#f1f6ec] text-3xl"
            >
              <img
                v-if="getProductImage(item)"
                :src="getProductImage(item)"
                :alt="item.name || 'Produk'"
                loading="lazy"
                class="h-full w-full object-cover"
                @error="handleImageError(item)"
              />
              <span v-else>{{ productEmoji(item) }}</span>
            </div>

            <div class="min-w-0 flex-1">
              <h3 class="truncate text-sm font-bold">{{ item.name }}</h3>
              <p class="mt-0.5 text-xs font-semibold text-[#1d5a2a]">
                {{ formatPrice(item.price) }}
              </p>

              <div class="mt-2 flex items-center gap-2">
                <button
                  type="button"
                  class="h-7 w-7 rounded-md border text-sm transition duration-200 hover:bg-gray-100 active:scale-90"
                  aria-label="Kurangi"
                  @click="$emit('decrease', item)"
                >
                  −
                </button>
                <span class="w-6 text-center text-sm font-bold">
                  {{ item.quantity }}
                </span>
                <button
                  type="button"
                  class="h-7 w-7 rounded-md border text-sm transition duration-200 hover:bg-gray-100 active:scale-90"
                  aria-label="Tambah"
                  @click="$emit('increase', item)"
                >
                  +
                </button>
              </div>
            </div>

            <div class="flex flex-col items-end gap-2">
              <span class="text-xs font-bold">
                {{ formatPrice(item.price * item.quantity) }}
              </span>
              <button
                type="button"
                class="text-[11px] font-semibold text-red-500 transition-colors duration-200 hover:text-red-700"
                @click="$emit('remove', item)"
              >
                Hapus
              </button>
            </div>
          </article>
        </TransitionGroup>

        <div v-if="cart.length" class="border-t bg-white p-5">
          <div class="flex items-center justify-between text-sm">
            <span class="text-gray-500">Total belanja</span>
            <strong class="text-xl text-[#1d5a2a]">
              {{ formatPrice(cartTotal) }}
            </strong>
          </div>
          <p class="mt-2 text-[11px] text-gray-500">
            Ongkos kirim dan biaya lainnya dihitung saat checkout.
          </p>
          <button
            type="button"
            class="mt-4 w-full rounded-xl bg-[#1d5a2a] py-3 text-sm font-bold text-white shadow-lg shadow-[#1d5a2a]/20 transition duration-200 hover:bg-[#256f34] active:scale-[0.98]"
            @click="$emit('checkout')"
          >
            Checkout
          </button>
        </div>
      </aside>
    </div>
  </Transition>
</template>

<script setup>
import { ref } from "vue";

defineProps({
  open: Boolean,
  cart: { type: Array, required: true },
  cartCount: { type: Number, required: true },
  cartTotal: { type: Number, required: true },
  productEmoji: { type: Function, required: true },
  formatPrice: { type: Function, required: true },
});

defineEmits(["close", "increase", "decrease", "remove", "checkout"]);

const brokenImages = ref({});

function getProductImage(item) {
  const key = item?.id ?? item?.name;
  if (!item || brokenImages.value[key]) return "";

  const raw =
    item.image_url ||
    item.photo_url ||
    item.image ||
    item.thumbnail ||
    item.photo ||
    "";

  return typeof raw === "string" ? raw.trim() : "";
}

function handleImageError(item) {
  const key = item?.id ?? item?.name;
  if (key !== undefined) {
    brokenImages.value = { ...brokenImages.value, [key]: true };
  }
}
</script>

<style scoped>
/* Overlay memudar, drawer meluncur dari kanan (buka DAN tutup) */
.cart-enter-active .overlay,
.cart-leave-active .overlay {
  transition: opacity 0.3s ease;
}

.cart-enter-active .drawer,
.cart-leave-active .drawer {
  transition: transform 0.35s cubic-bezier(0.22, 0.8, 0.3, 1);
}

.cart-enter-from .overlay,
.cart-leave-to .overlay {
  opacity: 0;
}

.cart-enter-from .drawer,
.cart-leave-to .drawer {
  transform: translateX(100%);
}

/* Item keranjang masuk/keluar halus */
.item-enter-active,
.item-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.3s ease;
}

.item-leave-active {
  position: absolute;
  left: 1.25rem;
  right: 1.25rem;
}

.item-move {
  transition: transform 0.3s ease;
}

.item-enter-from,
.item-leave-to {
  opacity: 0;
  transform: translateX(24px);
}

.fade-in {
  animation: fade-in 0.35s ease both;
}

@keyframes fade-in {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .cart-enter-active .overlay,
  .cart-leave-active .overlay,
  .cart-enter-active .drawer,
  .cart-leave-active .drawer,
  .item-enter-active,
  .item-leave-active,
  .item-move {
    transition: none;
  }
  .fade-in {
    animation: none;
  }
}
</style>
