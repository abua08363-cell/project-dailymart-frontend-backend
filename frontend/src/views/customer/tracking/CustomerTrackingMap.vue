<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const props = defineProps({
  address: { type: String, required: true },
});

const DURATION = 72000; // lama simulasi (ms)
const FALLBACK = "Leuwidamar, Lebak, Banten, Indonesia";

const mapElement = ref(null);
const progress = ref(0);
const secondsLeft = ref(null);
const loading = ref(true);
const paused = ref(false);
const approximate = ref(false);
const mapError = ref("");

const arrived = computed(() => progress.value >= 100);

const trackingStatus = computed(() => {
  if (mapError.value) return "Simulasi tidak tersedia";
  if (loading.value) return "Menyiapkan simulasi kurir...";
  if (arrived.value) return "Kurir telah sampai";
  if (paused.value) return "Simulasi dijeda";
  if (progress.value <= 25) return "Kurir menuju lokasi";
  if (progress.value <= 75) return "Kurir dalam perjalanan";
  return "Kurir hampir sampai";
});

const eta = computed(() => {
  if (mapError.value) return "-";
  if (arrived.value) return "Sudah sampai";
  if (secondsLeft.value === null) return "Menghitung...";
  const m = Math.floor(secondsLeft.value / 60);
  const s = String(secondsLeft.value % 60).padStart(2, "0");
  return `${m}:${s}`;
});

const milestones = computed(() => [
  { icon: "📦", label: "Berangkat", done: !loading.value && !mapError.value },
  { icon: "🛵", label: "Di jalan", done: progress.value > 25 },
  { icon: "📍", label: "Hampir sampai", done: progress.value > 75 },
  { icon: "🎉", label: "Sampai", done: arrived.value },
]);

// Objek Leaflet sengaja tidak dibuat reaktif
let map = null;
let courier = null;
let traveled = null;
let route = null;
let points = [];
let frame = null;
let lastTime = null;
let elapsed = 0;
let runId = 0;
let controller = null;
let resizer = null;

function makeRoute([lat, lng]) {
  const start = [lat - 0.012, lng - 0.014];
  return Array.from({ length: 121 }, (_, i) => {
    const t = i / 120;
    const curve = Math.sin(t * Math.PI) * 0.002;
    return [
      start[0] + (lat - start[0]) * t + curve,
      start[1] + (lng - start[1]) * t - curve,
    ];
  });
}

function stopAnimation() {
  if (frame !== null) cancelAnimationFrame(frame);
  frame = null;
  lastTime = null;
}

function destroyMap() {
  stopAnimation();
  if (map) {
    map.stop();
    map.remove();
  }
  map = courier = traveled = route = null;
}

function draw() {
  const ratio = Math.min(elapsed / DURATION, 1);
  const exact = ratio * (points.length - 1);
  const i = Math.floor(exact);
  const a = points[i];
  const b = points[Math.min(i + 1, points.length - 1)];
  const t = exact - i;
  const current = [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];

  courier.setLatLng(current);
  traveled.setLatLngs([...points.slice(0, i + 1), current]);
  progress.value = Math.floor(ratio * 100);
  secondsLeft.value = Math.ceil(
    (DURATION - Math.min(elapsed, DURATION)) / 1000,
  );
}

function tick(now) {
  if (!map) return;
  if (lastTime !== null) elapsed += Math.min(now - lastTime, 100);
  lastTime = now;
  draw();

  if (elapsed < DURATION) {
    frame = requestAnimationFrame(tick);
  } else {
    frame = null;
    courier.getElement()?.classList.add("dm-arrived");
  }
}

function play() {
  stopAnimation();
  paused.value = false;
  frame = requestAnimationFrame(tick);
}

function togglePause() {
  if (paused.value) return play();
  stopAnimation();
  paused.value = true;
}

function replay() {
  if (!map) return;
  elapsed = 0;
  courier.getElement()?.classList.remove("dm-arrived");
  draw();
  recenter();
  play();
}

function recenter() {
  if (map && route) map.fitBounds(route.getBounds(), { padding: [45, 45] });
}

function pinIcon(className, emoji) {
  return L.divIcon({
    className,
    html: `<span class="dm-ring"></span><span class="dm-ring dm-ring-late"></span><span class="dm-pin">${emoji}</span>`,
    iconSize: [46, 46],
    iconAnchor: [23, 23],
  });
}

function buildMap(destination) {
  points = makeRoute(destination);
  map = L.map(mapElement.value, { scrollWheelZoom: true });

  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  route = L.polyline(points, {
    color: "#6f8a75",
    weight: 5,
    opacity: 0.75,
    dashArray: "8 10",
    className: "dm-route",
  }).addTo(map);

  map.fitBounds(route.getBounds(), { padding: [45, 45], animate: false });

  traveled = L.polyline([points[0]], {
    color: "#16a35a",
    weight: 7,
    className: "dm-traveled",
  }).addTo(map);

  L.marker(destination, { icon: pinIcon("dm-destination", "🏠") })
    .addTo(map)
    .bindPopup("Lokasi tujuan pengiriman");

  courier = L.marker(points[0], {
    icon: pinIcon("dm-courier", "🛵"),
    zIndexOffset: 1000,
  }).addTo(map);
}

async function findDestination(signal) {
  const clean = props.address
    .replace(/kode\s*pos\s*:?\s*\d+/gi, "")
    .replace(/\s+/g, " ")
    .trim();
  const area = clean
    .split(/\b(?:gang|gg\.|jalan|jl\.)/i)[0]
    .replace(/[,\s]+$/, "");
  const queries = [clean, area].filter(Boolean).map((q) => `${q}, Indonesia`);
  queries.push(FALLBACK);

  for (const [index, q] of [...new Set(queries)].entries()) {
    // Nominatim membatasi maksimal 1 permintaan per detik
    if (index) await new Promise((done) => setTimeout(done, 1100));
    if (signal.aborted) break;

    try {
      const response = await fetch(
        `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(q)}`,
        { signal, headers: { Accept: "application/json" } },
      );
      if (!response.ok) continue;

      const [result] = await response.json();
      if (!result) continue;

      const coords = [Number(result.lat), Number(result.lon)];
      if (coords.every(Number.isFinite)) {
        return { coords, approximate: q !== `${clean}, Indonesia` };
      }
    } catch {
      // Coba variasi alamat berikutnya
    }
  }
  return null;
}

async function load() {
  const id = ++runId;
  controller?.abort();
  controller = new AbortController();
  const currentController = controller;
  const timeout = setTimeout(() => currentController.abort(), 12000);

  destroyMap();
  loading.value = true;
  paused.value = false;
  approximate.value = false;
  mapError.value = "";
  progress.value = 0;
  secondsLeft.value = null;
  elapsed = 0;

  try {
    const found = await findDestination(currentController.signal);
    // Komponen sudah ditutup atau alamat sudah berganti
    if (id !== runId || !mapElement.value) return;
    if (!found) {
      throw new Error(
        "Lokasi belum ditemukan. Periksa alamat atau koneksi, lalu coba lagi.",
      );
    }

    approximate.value = found.approximate;
    buildMap(found.coords);
    loading.value = false;
    draw();
    play();
  } catch (error) {
    if (id !== runId) return;
    destroyMap();
    loading.value = false;
    mapError.value = error?.message || "Peta simulasi gagal dimuat.";
  } finally {
    clearTimeout(timeout);
  }
}

watch(() => props.address, load);

onMounted(() => {
  if (window.ResizeObserver) {
    resizer = new ResizeObserver(() => map?.invalidateSize());
    resizer.observe(mapElement.value);
  }
  load();
});

onBeforeUnmount(() => {
  runId++;
  controller?.abort();
  resizer?.disconnect();
  destroyMap();
});
</script>

<template>
  <div
    class="mx-auto w-full max-w-[640px] overflow-hidden rounded-2xl border border-[#d3e8d6] bg-white shadow-lg shadow-green-900/10 dark:border-[#315840] dark:bg-[#10251A]"
  >
    <div
      class="dm-header flex items-center justify-between gap-3 px-4 py-3 text-white"
    >
      <div>
        <p class="text-sm font-extrabold">Perjalanan kurir</p>
        <p class="mt-0.5 text-[11px] text-green-100" aria-live="polite">
          {{ trackingStatus }}
        </p>
      </div>
      <div class="text-right">
        <p class="text-xl font-black tabular-nums text-[#ffd979]">{{ eta }}</p>
        <p class="text-[11px] text-green-100">estimasi tiba (demo)</p>
      </div>
    </div>

    <div class="relative isolate">
      <div ref="mapElement" class="h-[280px] w-full sm:h-[340px]"></div>

      <div
        v-if="loading"
        class="absolute inset-0 z-[1100] flex flex-col items-center justify-center gap-3 bg-[#eef7ee] dark:bg-[#10251A]"
      >
        <span class="dm-loader text-4xl" aria-hidden="true">🛵</span>
        <p class="text-sm font-bold text-[#17613b] dark:text-[#a8e5b9]">
          Mencari alamat tujuan...
        </p>
      </div>

      <div
        v-if="mapError"
        role="alert"
        class="absolute inset-0 z-[1100] flex flex-col items-center justify-center gap-4 bg-[#f2f7ef] p-6 text-center dark:bg-[#10251A]"
      >
        <p class="text-sm font-semibold text-red-700 dark:text-red-300">
          {{ mapError }}
        </p>
        <button type="button" class="dm-button" @click="load">Coba lagi</button>
      </div>

      <div v-if="arrived" class="dm-confetti" aria-hidden="true">
        <i v-for="n in 24" :key="n" :style="{ '--n': n }"></i>
      </div>
    </div>

    <div class="p-3 sm:px-4">
      <div
        class="relative h-2.5 rounded-full bg-[#e7eee5] dark:bg-[#244632]"
        role="progressbar"
        aria-label="Progres pengiriman"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-valuenow="progress"
      >
        <div
          class="dm-bar h-full rounded-full"
          :style="{ width: `${progress}%` }"
        ></div>
      </div>
      <p
        class="mt-2 text-right text-xs font-bold tabular-nums text-[#17613b] dark:text-[#a8e5b9]"
      >
        {{ progress }}%
      </p>

      <ol class="mt-1 grid grid-cols-4 gap-1 text-center">
        <li
          v-for="step in milestones"
          :key="step.label"
          class="dm-step"
          :class="{ 'dm-step-done': step.done }"
        >
          <span aria-hidden="true">{{ step.icon }}</span>
          <p
            class="mt-1 text-[11px] font-semibold text-gray-600 dark:text-[#a9c2b0]"
          >
            {{ step.label }}
          </p>
        </li>
      </ol>

      <div
        v-if="!loading && !mapError"
        class="mt-2.5 flex flex-wrap justify-center gap-2"
      >
        <button
          v-if="!arrived"
          type="button"
          class="dm-button"
          @click="togglePause"
        >
          {{ paused ? "Lanjutkan" : "Jeda" }}
        </button>
        <button type="button" class="dm-button" @click="replay">Ulangi</button>
        <button type="button" class="dm-button" @click="recenter">
          Lihat seluruh rute
        </button>
      </div>

      <p
        class="mt-2 rounded-lg bg-[#fff8e7] px-3 py-2 text-[10px] leading-relaxed text-[#806222] dark:bg-[#302816] dark:text-[#e3bf63]"
      >
        Catatan: posisi motor, jalur, dan estimasi waktu hanya simulasi, bukan
        lokasi GPS kurir sebenarnya.
        <span v-if="approximate"
          >Titik tujuan juga hanya perkiraan wilayah, bukan alamat persis.</span
        >
      </p>
    </div>
  </div>
</template>

<!-- Sengaja tidak scoped: elemen marker dibuat oleh Leaflet -->
<style>
.dm-header {
  background: linear-gradient(120deg, #0f3a24, #17804a, #0f3a24);
  background-size: 220% 100%;
  animation: dm-shift 7s ease-in-out infinite alternate;
}
.dm-pin {
  position: relative;
  display: flex;
  width: 46px;
  height: 46px;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  background: #123d28;
  border: 3px solid #fff;
  border-radius: 50%;
  box-shadow: 0 5px 16px #0006;
}
.dm-destination .dm-pin {
  background: #f4b93f;
}
.dm-courier .dm-pin {
  animation: dm-bounce 0.6s ease-in-out infinite alternate;
}
.dm-courier.dm-arrived .dm-pin {
  animation: dm-pop 0.7s ease-out;
}
.dm-ring {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: #22c56e;
  opacity: 0;
  animation: dm-pulse 2s ease-out infinite;
}
.dm-destination .dm-ring {
  background: #f4a51c;
}
.dm-ring-late {
  animation-delay: 1s;
}
.dm-route {
  animation: dm-march 1s linear infinite;
}
.dm-traveled {
  filter: drop-shadow(0 0 5px #22c56e);
}
.dm-bar {
  background: repeating-linear-gradient(
    45deg,
    #16834a 0 10px,
    #25a862 10px 20px
  );
  background-size: 28.28px 28.28px;
  animation: dm-stripes 0.8s linear infinite;
}
.dm-step > span {
  display: inline-flex;
  width: 40px;
  height: 40px;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: #8a9a8d26;
  filter: grayscale(1);
  opacity: 0.55;
  transition: all 0.4s;
}
.dm-step-done > span {
  background: #22c56e33;
  box-shadow: 0 0 0 2px #16a35a;
  filter: none;
  opacity: 1;
  animation: dm-pop 0.6s ease-out;
}
.dm-button {
  border-radius: 999px;
  border: 1px solid #16834a;
  padding: 0.45rem 1rem;
  font-size: 0.75rem;
  font-weight: 700;
  color: #fff;
  background: #17613b;
  cursor: pointer;
  transition:
    transform 0.15s,
    background 0.15s;
}
.dm-button:hover {
  background: #16834a;
  transform: translateY(-2px);
}
.dm-button:active {
  transform: scale(0.95);
}
.dm-button:focus-visible {
  outline: 3px solid #f4b93f;
  outline-offset: 2px;
}
.dm-loader {
  animation: dm-drive 1.4s ease-in-out infinite alternate;
}
.dm-confetti {
  position: absolute;
  inset: 0;
  z-index: 1050;
  overflow: hidden;
  pointer-events: none;
}
.dm-confetti i {
  position: absolute;
  top: -12px;
  left: calc(var(--n) * 4% - 2%);
  width: 8px;
  height: 14px;
  background: hsl(calc(var(--n) * 47) 85% 55%);
  opacity: 0;
  animation: dm-fall 2.2s ease-in 2;
  animation-delay: calc(var(--n) * 37ms);
}

@keyframes dm-shift {
  to {
    background-position: 100% 0;
  }
}
@keyframes dm-bounce {
  to {
    transform: translateY(-5px);
  }
}
@keyframes dm-pop {
  50% {
    transform: scale(1.3);
  }
}
@keyframes dm-pulse {
  from {
    transform: scale(0.8);
    opacity: 0.55;
  }
  to {
    transform: scale(2.2);
    opacity: 0;
  }
}
@keyframes dm-march {
  to {
    stroke-dashoffset: -18;
  }
}
@keyframes dm-stripes {
  to {
    background-position: 28.28px 0;
  }
}
@keyframes dm-drive {
  from {
    transform: translateX(50px);
  }
  to {
    transform: translateX(-50px);
  }
}
@keyframes dm-fall {
  0% {
    transform: translateY(0) rotate(0);
    opacity: 1;
  }
  100% {
    transform: translateY(430px) rotate(540deg);
    opacity: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .dm-header,
  .dm-pin,
  .dm-ring,
  .dm-route,
  .dm-bar,
  .dm-loader,
  .dm-step > span,
  .dm-confetti i {
    animation: none !important;
  }
}
</style>
