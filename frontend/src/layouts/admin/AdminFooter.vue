<template>
  <footer
    class="admin-footer relative flex h-12 min-h-12 max-h-12 w-full shrink-0 items-center justify-between gap-3 overflow-hidden border-t border-gray-200 dark:border-[#244632] bg-white dark:bg-[#0B1B12] px-4 sm:px-6"
  >
    <p class="copyright truncate text-[11px] text-gray-400 dark:text-[#789381]">
      © {{ new Date().getFullYear() }}
      <span class="brand font-bold">DailyMart</span>. All rights reserved.
    </p>

    <p
      class="tagline hidden truncate text-[11px] text-gray-400 dark:text-[#789381] sm:flex sm:items-center sm:gap-1.5"
    >
      <span class="heart" aria-hidden="true">♥</span>
      Made with care for better shopping experience.
    </p>
  </footer>
</template>

<style scoped>
/* Garis cahaya zamrud-emas di tepi atas */
.admin-footer::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 40%;
  height: 2px;
  background: linear-gradient(
    90deg,
    transparent,
    #10b981,
    #d9b45b,
    transparent
  );
  animation: glide 6s ease-in-out infinite alternate;
}

/* Kilau lembut yang sesekali melintas */
.admin-footer::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(
    110deg,
    transparent 42%,
    rgb(217 180 91 / 12%) 50%,
    transparent 58%
  );
  transform: translateX(-100%);
  animation: sweep 9s ease-in-out infinite;
  pointer-events: none;
}

.copyright {
  animation: from-left 0.8s cubic-bezier(0.22, 1, 0.36, 1) backwards;
}
.tagline {
  animation: from-right 0.8s 0.15s cubic-bezier(0.22, 1, 0.36, 1) backwards;
}

/* Nama merek berkilau */
.brand {
  background: linear-gradient(100deg, #059669 35%, #e3bf63 50%, #059669 65%);
  background-size: 250% 100%;
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  animation: shine 5s ease-in-out infinite;
}

.heart {
  color: #d9b45b;
  animation: beat 2.4s ease-in-out infinite;
}

@keyframes glide {
  from {
    transform: translateX(-20%);
  }
  to {
    transform: translateX(170%);
  }
}
@keyframes sweep {
  55%,
  100% {
    transform: translateX(100%);
  }
}
@keyframes from-left {
  from {
    opacity: 0;
    transform: translateX(-16px);
  }
}
@keyframes from-right {
  from {
    opacity: 0;
    transform: translateX(16px);
  }
}
@keyframes shine {
  0%,
  50% {
    background-position: 100% 0;
  }
  100% {
    background-position: 0 0;
  }
}
@keyframes beat {
  0%,
  40%,
  100% {
    transform: scale(1);
  }
  10%,
  30% {
    transform: scale(1.3);
  }
  20% {
    transform: scale(1);
  }
}

@media (prefers-reduced-motion: reduce) {
  .admin-footer::before,
  .admin-footer::after,
  .copyright,
  .tagline,
  .brand,
  .heart {
    animation: none;
  }
}
</style>
