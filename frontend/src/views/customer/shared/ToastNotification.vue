<template>
  <Transition name="toast">
    <div
      v-if="toast.show"
      class="fixed bottom-[calc(10rem+env(safe-area-inset-bottom))] left-1/2 z-[70] flex max-w-[90vw] -translate-x-1/2 items-center gap-3 rounded-xl bg-[#0f2a18] px-4 py-3 text-xs text-white shadow-2xl md:bottom-5"
      role="status"
    >
      <span>✅</span>
      <span class="truncate">{{ toast.text }}</span>
      <button
        v-if="cartCount"
        type="button"
        class="shrink-0 rounded-md bg-white/15 px-2 py-1 text-[10px] font-bold hover:bg-white/25"
        @click="$emit('view-cart')"
      >
        Lihat
      </button>
    </div>
  </Transition>
</template>

<script setup>
defineProps({
  toast: {
    type: Object,
    required: true,
  },
  cartCount: {
    type: Number,
    default: 0,
  },
});

defineEmits(["view-cart"]);
</script>

<style scoped>
.toast-enter-active,
.toast-leave-active {
  transition:
    opacity 0.25s ease,
    transform 0.25s ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translate(-50%, 12px);
}

@media (prefers-reduced-motion: reduce) {
  .toast-enter-active,
  .toast-leave-active {
    transition: none;
  }
}
</style>

