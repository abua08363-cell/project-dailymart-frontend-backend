<template>
  <footer
    class="flex h-12 min-h-12 max-h-12 w-full shrink-0 items-center justify-between gap-3 overflow-hidden border-t border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] px-4 sm:px-6"
  >
    <p class="truncate text-[11px] text-gray-400 dark:text-[#789381]">
      © {{ new Date().getFullYear() }}
      <span class="font-semibold text-gray-700 dark:text-[#D1E3D5]">DailyMart</span>. All rights
      reserved.
    </p>

    <p class="hidden truncate text-[11px] text-gray-400 dark:text-[#789381] sm:block">
      Made with care for better shopping experience.
    </p>
  </footer>
</template>
