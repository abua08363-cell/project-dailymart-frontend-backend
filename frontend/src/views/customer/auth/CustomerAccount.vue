<script setup>
import { computed, onMounted, onBeforeUnmount, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import { useCustomerAuth } from "../../../store/customerAuth";
import customerClient from "../../../api/customerClient";
import CustomerTransactions from "../transactions/CustomerTransactions.vue";
import {
  customerDark,
} from "../../../composables/useDailyMartTheme";

const auth = useCustomerAuth();
const router = useRouter();

const loading = ref(true);
const ordersLoading = ref(false);
const loggingOut = ref(false);
const errorMessage = ref("");
const orders = ref([]);
const summary = ref({
  total: 0,
  pending: 0,
  processing: 0,
  shipped: 0,
  completed: 0,
  cancelled: 0,
});
const currentPage = ref(1);
const lastPage = ref(1);
const selectedOrderId = ref(null);

const addresses = ref([]);
const addressesLoading = ref(false);
const addressSaving = ref(false);
const addressError = ref("");
const addressMessage = ref("");
const showAddressEditor = ref(false);
const editingAddressId = ref(null);

const addressForm = reactive({
  label: "Rumah",
  recipient_name: "",
  phone: "",
  address: "",
  postal_code: "",
  notes: "",
  is_default: false,
});


const showProfileEditor = ref(false);
const savingProfile = ref(false);
const profileMessage = ref("");
const profileError = ref("");
const profilePhoto = ref(null);
const photoPreview = ref("");
const photoInput = ref(null);

const profileForm = reactive({
  name: "",
  phone: "",
  current_password: "",
  password: "",
  password_confirmation: "",
});

const user = computed(() => auth.user || {});

const stats = computed(() => [
  {
    label: "Total Pesanan",
    value: summary.value.total,
    icon: "🛍️",
  },
  {
    label: "Menunggu",
    value: summary.value.pending,
    icon: "⏳",
  },
  {
    label: "Diproses",
    value: summary.value.processing + summary.value.shipped,
    icon: "📦",
  },
  {
    label: "Selesai",
    value: summary.value.completed,
    icon: "✓",
  },
]);

const initial = computed(() =>
  (user.value.name || "P").trim().charAt(0).toUpperCase()
);

const formatter = new Intl.NumberFormat("id-ID", {
  style: "currency",
  currency: "IDR",
  maximumFractionDigits: 0,
});

function formatPrice(value) {
  return formatter.format(Number(value || 0));
}

function formatDate(value) {
  if (!value) return "-";

  return new Date(value).toLocaleString("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
  });
}

const statusLabels = {
  pending: "Menunggu",
  processing: "Diproses",
  shipped: "Dikirim",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};

const paymentLabels = {
  unpaid: "Belum dibayar",
  pending_verification: "Menunggu verifikasi",
  paid: "Lunas",
  rejected: "Ditolak",
  cod_due: "Bayar saat diterima",
  refunded: "Dikembalikan",
};

function statusClass(status) {
  const classes = {
    pending: "bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300",
    processing: "bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300",
    shipped: "bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300",
    completed: "bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300",
    cancelled: "bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300",
  };

  return classes[status] || "bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300";
}

async function loadAddresses() {
  addressesLoading.value = true;
  addressError.value = "";

  try {
    const response = await customerClient.get("/customer/addresses");
    addresses.value = response.data.data || [];
  } catch (error) {
    if (error.response?.status === 401) {
      auth.clearSession();
      router.replace("/akun/login");
      return;
    }
    addressError.value =
      error.response?.data?.message || "Alamat gagal dimuat.";
  } finally {
    addressesLoading.value = false;
  }
}

function resetAddressForm() {
  Object.assign(addressForm, {
    label: "Rumah",
    recipient_name: user.value.name || "",
    phone: user.value.phone || "",
    address: "",
    postal_code: "",
    notes: "",
    is_default: addresses.value.length === 0,
  });
}

function openAddressCreate() {
  editingAddressId.value = null;
  addressError.value = "";
  addressMessage.value = "";
  resetAddressForm();
  showAddressEditor.value = true;
}

function openAddressEdit(item) {
  editingAddressId.value = item.id;
  addressError.value = "";
  addressMessage.value = "";
  Object.assign(addressForm, {
    label: item.label || "Rumah",
    recipient_name: item.recipient_name || "",
    phone: item.phone || "",
    address: item.address || "",
    postal_code: item.postal_code || "",
    notes: item.notes || "",
    is_default: Boolean(item.is_default),
  });
  showAddressEditor.value = true;
}

async function saveAddress() {
  addressError.value = "";
  addressMessage.value = "";

  if (!addressForm.recipient_name.trim() || !addressForm.phone.trim() || !addressForm.address.trim()) {
    addressError.value = "Nama penerima, nomor telepon, dan alamat wajib diisi.";
    return;
  }

  addressSaving.value = true;
  try {
    const payload = {
      ...addressForm,
      recipient_name: addressForm.recipient_name.trim(),
      phone: addressForm.phone.trim(),
      address: addressForm.address.trim(),
      postal_code: addressForm.postal_code.trim() || null,
      notes: addressForm.notes.trim() || null,
    };

    if (editingAddressId.value) {
      await customerClient.put(`/customer/addresses/${editingAddressId.value}`, payload);
    } else {
      await customerClient.post("/customer/addresses", payload);
    }

    showAddressEditor.value = false;
    addressMessage.value = "Alamat berhasil disimpan.";
    await loadAddresses();
  } catch (error) {
    const errors = error.response?.data?.errors || {};
    addressError.value =
      errors.recipient_name?.[0] ||
      errors.phone?.[0] ||
      errors.address?.[0] ||
      errors.label?.[0] ||
      error.response?.data?.message ||
      "Alamat gagal disimpan.";
  } finally {
    addressSaving.value = false;
  }
}

async function setDefaultAddress(item) {
  try {
    await customerClient.patch(`/customer/addresses/${item.id}/default`);
    await loadAddresses();
  } catch (error) {
    addressError.value = error.response?.data?.message || "Alamat utama gagal diubah.";
  }
}

async function deleteAddress(item) {
  if (!window.confirm(`Hapus alamat "${item.label}"?`)) return;

  try {
    await customerClient.delete(`/customer/addresses/${item.id}`);
    await loadAddresses();
  } catch (error) {
    addressError.value = error.response?.data?.message || "Alamat gagal dihapus.";
  }
}

async function loadOrders(page = 1) {
  ordersLoading.value = true;
  errorMessage.value = "";

  try {
    const response = await customerClient.get("/customer/orders", {
      params: { page },
    });

    const data = response.data;

    orders.value = data.data || [];
    summary.value = {
      ...summary.value,
      ...(data.summary || {}),
    };
    currentPage.value = Number(data.meta?.current_page || 1);
    lastPage.value = Number(data.meta?.last_page || 1);
  } catch (error) {
    if (error.response?.status === 401) {
      auth.clearSession();
      router.replace("/akun/login");
      return;
    }

    errorMessage.value =
      error.response?.data?.message ||
      "Riwayat pesanan gagal dimuat. Silakan coba lagi.";
  } finally {
    ordersLoading.value = false;
  }
}

async function loadAccount() {
  loading.value = true;

  try {
    await auth.fetchUser();
    profileForm.name = auth.user?.name || "";
    profileForm.phone = auth.user?.phone || "";
    await loadOrders();
  } catch (error) {
    auth.clearSession();
    router.replace("/akun/login");
  } finally {
    loading.value = false;
  }
}

function openProfileEditor() {
  profileForm.name = user.value.name || "";
  profileForm.phone = user.value.phone || "";
  profileForm.current_password = "";
  profileForm.password = "";
  profileForm.password_confirmation = "";
  profilePhoto.value = null;
  photoPreview.value = "";
  profileMessage.value = "";
  profileError.value = "";
  showProfileEditor.value = true;
}

function closeProfileEditor() {
  showProfileEditor.value = false;
  profilePhoto.value = null;

  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value);
    photoPreview.value = "";
  }
}

function selectProfilePhoto(event) {
  const file = event.target.files?.[0];
  if (!file) return;

  const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

  if (!allowedTypes.includes(file.type)) {
    profileError.value = "Foto harus berformat JPG, PNG, atau WEBP.";
    event.target.value = "";
    return;
  }

  if (file.size > 2 * 1024 * 1024) {
    profileError.value = "Ukuran foto maksimal 2 MB.";
    event.target.value = "";
    return;
  }

  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value);
  }

  profilePhoto.value = file;
  photoPreview.value = URL.createObjectURL(file);
  profileError.value = "";
}

async function saveProfile() {
  profileError.value = "";
  profileMessage.value = "";

  if (!profileForm.name.trim()) {
    profileError.value = "Nama tidak boleh kosong.";
    return;
  }

  savingProfile.value = true;

  try {
    const formData = new FormData();
    formData.append("name", profileForm.name.trim());
    formData.append("phone", profileForm.phone.trim());

    if (profilePhoto.value) {
      formData.append("photo", profilePhoto.value);
    }

    if (profileForm.password) {
      formData.append("current_password", profileForm.current_password);
      formData.append("password", profileForm.password);
      formData.append(
        "password_confirmation",
        profileForm.password_confirmation
      );
    }

    const response = await customerClient.post(
      "/customer/profile",
      formData
    );

    await auth.fetchUser();

    profileMessage.value =
      response.data.message || "Profil berhasil diperbarui.";

    profileForm.current_password = "";
    profileForm.password = "";
    profileForm.password_confirmation = "";
    profilePhoto.value = null;

    if (photoPreview.value) {
      URL.revokeObjectURL(photoPreview.value);
      photoPreview.value = "";
    }

    setTimeout(() => {
      closeProfileEditor();
    }, 900);
  } catch (error) {
    const errors = error.response?.data?.errors || {};
    profileError.value =
      errors.name?.[0] ||
      errors.phone?.[0] ||
      errors.photo?.[0] ||
      errors.current_password?.[0] ||
      errors.password?.[0] ||
      error.response?.data?.message ||
      "Profil gagal diperbarui.";
  } finally {
    savingProfile.value = false;
  }
}

async function logout() {
  if (!window.confirm("Apakah kamu yakin ingin keluar dari akun?")) return;

  loggingOut.value = true;

  try {
    await auth.logout();
  } finally {
    loggingOut.value = false;
    router.replace("/");
  }
}

function openOrderDetail(order) {
  selectedOrderId.value = order.id;
}

function closeOrderDetail() {
  selectedOrderId.value = null;
}

onMounted(loadAccount);

onBeforeUnmount(() => {
  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value);
  }
});
</script>

<template>
  <main
    :class="[
      'min-h-screen px-4 py-8 text-[#183b2b] transition-colors duration-300 sm:px-6 lg:px-8',
      customerDark ? 'dark bg-[#06170e] text-[#e4eee5]' : 'bg-[#f5f8f2]',
    ]"
  >
    <div class="account-shell mx-auto max-w-7xl">
      <!-- HEADER -->
      <header class="account-header mb-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#dce8d8] bg-white/85 p-4 shadow-lg backdrop-blur-xl dark:border-[#315840] dark:bg-[#0d2116]/90 sm:px-6">
        <div class="flex items-center gap-3">
          <img
            src="/images/logoDailyMart.jpeg"
            alt="DailyMart"
            class="h-13 w-13 rounded-full border border-[#dce8d8] object-cover"
          />
          <div>
            <h1 class="text-xl font-black tracking-tight">
              Daily<span class="text-[#c99d3c]">Mart</span>
            </h1>
            <p class="text-xs text-gray-500 dark:text-[#91aa98]">
              Akun pelanggan
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="rounded-xl border border-[#315840] px-4 py-3 text-sm font-bold transition hover:bg-[#e8f1e7] dark:hover:bg-[#153322]"
            @click="router.push('/')"
          >
            ← Beranda
          </button>
          <button
            type="button"
            class="rounded-xl bg-[#123d28] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#1b5b3b] disabled:opacity-60"
            :disabled="loggingOut"
            @click="logout"
          >
            {{ loggingOut ? "Keluar..." : "Keluar" }}
          </button>
        </div>
      </header>

      <!-- LOADING -->
      <div
        v-if="loading"
        class="rounded-3xl border border-[#dce8d8] bg-white p-12 text-center dark:border-[#244632] dark:bg-[#10251a]"
      >
        <div class="mx-auto mb-4 h-10 w-10 animate-spin rounded-full border-4 border-[#dce8d8] border-t-[#17613b]"></div>
        <p class="text-sm text-gray-500 dark:text-gray-300">
          Memuat akun pelanggan...
        </p>
      </div>

      <template v-else>
        <div class="account-layout">
          <aside class="account-sidebar">
        <!-- PROFILE HERO -->
        <section
          class="profile-hero relative mb-9 min-h-[245px] overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#105437] via-[#176b43] to-[#24764c] p-7 text-white shadow-xl shadow-emerald-950/10 sm:p-10"
        >
          <div class="pointer-events-none absolute -right-10 -top-24 h-72 w-72 rounded-full border-[35px] border-white/5"></div>
          <div class="pointer-events-none absolute -bottom-32 right-1/4 h-64 w-64 rounded-full bg-emerald-300/10 blur-3xl"></div>

          <div class="relative flex flex-col items-start justify-between gap-7 sm:flex-row sm:items-center">
            <div class="flex items-center gap-5">
              <div class="relative shrink-0">
                <img
                  v-if="user.photo_url"
                  :src="user.photo_url"
                  alt="Foto profil"
                  class="h-24 w-24 profile-avatar rounded-[1.4rem] border-[3px] border-[#e3bf63] object-cover shadow-xl sm:h-32 sm:w-32"
                />
                <div
                  v-else
                  class="flex h-24 w-24 items-center justify-center rounded-2xl border-2 border-white/40 bg-white/15 text-4xl font-black sm:h-28 sm:w-28"
                >
                  {{ initial }}
                </div>
                <span class="absolute -bottom-2 -right-2 flex h-9 w-9 items-center justify-center rounded-full border-2 border-[#176b43] bg-[#e3bf63] text-lg text-[#183b2b]">
                  ✦
                </span>
              </div>

              <div>
                <p class="mb-2 text-[11px] font-bold uppercase tracking-[0.25em] text-emerald-100">
                  Selamat datang kembali
                </p>
                <h2 class="text-3xl font-black sm:text-4xl">
                  {{ user.name || "Pelanggan DailyMart" }}
                </h2>
                <p class="mt-1 text-sm text-emerald-100 sm:text-base">
                  {{ user.email }}
                </p>
                <p class="mt-3 text-xs text-emerald-100/80 sm:text-sm">
                  Member DailyMart · Belanja lebih mudah setiap hari
                </p>
              </div>
            </div>

            <button
              type="button"
              class="shrink-0 rounded-xl border border-white/20 bg-[#071b11]/80 px-5 py-3.5 text-sm font-bold text-white shadow-lg transition hover:-translate-y-1 hover:bg-[#092819]"
              @click="openProfileEditor"
            >
              ✎ Edit Profil
            </button>
          </div>
        </section>

        <!-- ADDRESS BOOK -->
        <section class="address-section mb-9 overflow-hidden rounded-[1.8rem] border border-[#dce8d8] bg-white shadow-sm dark:border-[#244632] dark:bg-[#10251a]">
          <header class="address-header flex flex-wrap items-center justify-between gap-4 border-b border-[#e6eee3] px-6 py-6 dark:border-[#244632] sm:px-8">
            <div>
              <p class="text-xs font-black uppercase tracking-[.16em] text-[#a17d2d]">Pengiriman</p>
              <h2 class="mt-1 text-xl font-black text-[#183b2b] dark:text-white">Alamat Saya</h2>
              <p class="mt-1 text-xs text-gray-500 dark:text-[#91aa98]">Simpan alamat agar checkout lebih cepat.</p>
            </div>
            <button type="button" class="rounded-xl bg-[#123d28] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#1b5b3b]" @click="openAddressCreate">
              + Tambah Alamat
            </button>
          </header>

          <div class="address-body p-6 sm:p-8">
            <p v-if="addressError" class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">{{ addressError }}</p>
            <p v-if="addressMessage" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300">{{ addressMessage }}</p>

            <div v-if="addressesLoading" class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">Memuat alamat...</div>
            <div v-else-if="!addresses.length" class="rounded-2xl border border-dashed border-[#cbdcc8] px-5 py-10 text-center dark:border-[#315840]">
              <div class="mb-3 text-3xl">📍</div>
              <p class="font-bold text-[#183b2b] dark:text-white">Belum ada alamat tersimpan</p>
              <p class="mt-1 text-sm text-gray-500 dark:text-[#91aa98]">Tambahkan alamat rumah atau alamat tujuan pengiriman.</p>
            </div>

            <div v-else class="grid gap-4 lg:grid-cols-2">
              <article v-for="item in addresses" :key="item.id" class="rounded-2xl border p-5 transition" :class="item.is_default ? 'border-[#c5a34e] bg-[#fffaf0] dark:border-[#8b7135] dark:bg-[#302916]' : 'border-[#dce8d8] bg-[#fbfdf9] dark:border-[#315840] dark:bg-[#0b1b12]'">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-[#eaf3e6] px-3 py-1 text-xs font-black text-[#24583a] dark:bg-[#173a27] dark:text-emerald-300">{{ item.label }}</span>
                    <span v-if="item.is_default" class="rounded-lg bg-[#e3bf63]/25 px-3 py-1 text-[10px] font-black uppercase tracking-wide text-[#85651d] dark:text-[#f3d98d]">Alamat utama</span>
                  </div>
                  <span class="text-lg">📍</span>
                </div>
                <h3 class="mt-4 font-extrabold text-[#183b2b] dark:text-white">{{ item.recipient_name }}</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-[#b7cabb]">{{ item.phone }}</p>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-600 dark:text-[#b7cabb]">{{ item.address }}</p>
                <p v-if="item.postal_code" class="mt-1 text-xs text-gray-500 dark:text-[#91aa98]">Kode Pos: {{ item.postal_code }}</p>
                <p v-if="item.notes" class="mt-2 text-xs text-gray-500 dark:text-[#91aa98]">Catatan: {{ item.notes }}</p>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-[#e5ece2] pt-4 dark:border-[#315840]">
                  <button v-if="!item.is_default" type="button" class="rounded-lg border border-[#cbdcc8] px-3 py-2 text-xs font-bold text-[#24583a] hover:bg-[#edf6ed] dark:border-[#315840] dark:text-emerald-300 dark:hover:bg-[#173a27]" @click="setDefaultAddress(item)">Jadikan Utama</button>
                  <button type="button" class="rounded-lg border border-[#cbdcc8] px-3 py-2 text-xs font-bold text-[#24583a] hover:bg-[#edf6ed] dark:border-[#315840] dark:text-emerald-300 dark:hover:bg-[#173a27]" @click="openAddressEdit(item)">Edit</button>
                  <button type="button" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950/30" @click="deleteAddress(item)">Hapus</button>
                </div>
              </article>
            </div>
          </div>
        </section>
          </aside>

          <div class="account-main">
        <!-- STATISTICS -->
        <section class="mb-9 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
          <article
            v-for="(item, index) in stats"
            :key="item.label"
            class="stat-card rounded-[1.5rem] border border-[#dce8d8] bg-gradient-to-br from-white to-[#edf6e9] p-6 shadow-lg dark:from-[#10251a] dark:to-[#153322] dark:border-[#244632] dark:bg-[#10251a]"
            :style="{ animationDelay: `${index * 100}ms` }"
          >
            <div class="mb-5 flex items-center justify-between">
              <p class="text-sm font-bold text-gray-500 dark:text-[#9bb3a1]">
                {{ item.label }}
              </p>
              <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#edf6ed] text-xl dark:bg-[#173a27]">
                {{ item.icon }}
              </span>
            </div>
            <p class="text-3xl font-black text-[#174a34] dark:text-[#e4eee5]">
              {{ item.value }}
            </p>
          </article>
        </section>

        <!-- ORDER HISTORY -->
        <section class="order-history overflow-hidden rounded-[1.8rem] border border-[#dce8d8] bg-white shadow-sm dark:border-[#244632] dark:bg-[#10251a]">
          <header class="flex flex-wrap items-center justify-between gap-4 border-b border-[#e6eee3] px-6 py-6 dark:border-[#244632] sm:px-8">
            <div>
              <h2 class="text-xl font-black">Riwayat Pesanan</h2>
              <p class="mt-1 text-sm text-gray-500 dark:text-[#91aa98]">
                Pantau pesanan yang pernah kamu buat.
              </p>
            </div>
            <button
              type="button"
              class="rounded-xl bg-[#124b30] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#1b6842]"
              @click="router.push('/')"
            >
              + Belanja Lagi
            </button>
          </header>

          <div v-if="errorMessage" class="m-6 rounded-xl bg-red-50 p-4 text-sm text-red-700 dark:bg-red-950/30 dark:text-red-300">
            {{ errorMessage }}
            <button class="ml-2 font-bold underline" @click="loadOrders(currentPage)">
              Coba lagi
            </button>
          </div>

          <div v-if="ordersLoading" class="p-12 text-center text-sm text-gray-500 dark:text-gray-300">
            Memuat riwayat pesanan...
          </div>

          <div v-else-if="!orders.length && !errorMessage" class="px-6 py-16 text-center">
            <div class="mx-auto mb-5 flex h-24 w-24 items-center justify-center rounded-full bg-[#edf6ed] text-4xl dark:bg-[#173a27]">
              🛒
            </div>
            <h3 class="text-lg font-extrabold">Belum Ada Pesanan</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-[#91aa98]">
              Yuk, mulai belanja kebutuhan harianmu di DailyMart.
            </p>
            <button
              type="button"
              class="mt-6 rounded-xl bg-[#123d28] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#1b6842]"
              @click="router.push('/')"
            >
              Mulai Belanja
            </button>
          </div>

          <div v-else class="divide-y divide-[#e8eee5] dark:divide-[#244632]">
            <article
              v-for="(order, index) in orders"
              :key="order.id"
              class="order-card p-6 transition sm:px-8"
              :style="{ animationDelay: `${index * 70}ms` }"
            >
              <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div class="min-w-0">
                  <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-black text-[#174a34] dark:text-[#e4eee5]">
                      {{ order.order_number }}
                    </span>
                    <span
                      class="rounded-full px-3 py-1 text-[11px] font-bold"
                      :class="statusClass(order.order_status)"
                    >
                      {{ statusLabels[order.order_status] || order.order_status }}
                    </span>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-[#91aa98]">
                    {{ formatDate(order.created_at) }}
                  </p>
                  <p class="mt-2 text-sm text-gray-600 dark:text-[#c1d2c4]">
                    {{ order.items?.length || 0 }} jenis produk
                    <span class="mx-1">·</span>
                    Pembayaran:
                    {{ paymentLabels[order.payment_status] || order.payment_status }}
                  </p>
                </div>

                <div class="flex items-center justify-between gap-5 sm:justify-end">
                  <div class="sm:text-right">
                    <p class="text-xs text-gray-500 dark:text-[#91aa98]">Total pembayaran</p>
                    <p class="mt-1 text-lg font-black text-[#174a34] dark:text-[#e3bf63]">
                      {{ formatPrice(order.total) }}
                    </p>
                  </div>
                  <button
                    type="button"
                    class="shrink-0 rounded-xl border border-[#cbdccb] px-4 py-3 text-sm font-bold text-[#174a34] transition hover:border-[#17613b] hover:bg-[#edf6ed] dark:border-[#315840] dark:text-[#d9e9dc] dark:hover:bg-[#173a27]"
                    @click="openOrderDetail(order)"
                  >
                    Detail <span class="ml-1">→</span>
                  </button>
                </div>
              </div>
            </article>
          </div>

          <!-- PAGINATION -->
          <footer
            v-if="lastPage > 1"
            class="flex flex-wrap items-center justify-between gap-3 border-t border-[#e6eee3] px-6 py-5 dark:border-[#244632] sm:px-8"
          >
            <p class="text-xs text-gray-500 dark:text-[#91aa98]">
              Halaman {{ currentPage }} dari {{ lastPage }}
            </p>
            <div class="flex gap-2">
              <button
                type="button"
                class="rounded-lg border border-[#cbdccb] px-4 py-2 text-sm font-bold disabled:opacity-40 dark:border-[#315840]"
                :disabled="currentPage <= 1 || ordersLoading"
                @click="loadOrders(currentPage - 1)"
              >
                Sebelumnya
              </button>
              <button
                type="button"
                class="rounded-lg bg-[#123d28] px-4 py-2 text-sm font-bold text-white disabled:opacity-40"
                :disabled="currentPage >= lastPage || ordersLoading"
                @click="loadOrders(currentPage + 1)"
              >
                Berikutnya
              </button>
            </div>
          </footer>
        </section>
          </div>
        </div>
      </template>
    </div>

    <!-- ADDRESS EDITOR MODAL -->
    <Transition name="modal">
      <div v-if="showAddressEditor" class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-[#06170e]/75 p-3 backdrop-blur-md sm:p-6" @click.self="showAddressEditor = false">
        <section class="my-auto w-full max-w-2xl overflow-hidden rounded-3xl border border-[#dce8d8] bg-[#fffdf7] shadow-2xl dark:border-[#315840] dark:bg-[#0d2116]">
          <header class="flex items-center justify-between gap-4 bg-gradient-to-r from-[#123d28] to-[#247044] px-6 py-5 text-white">
            <div>
              <p class="text-[10px] font-black uppercase tracking-[.18em] text-[#f3d98d]">Buku alamat</p>
              <h2 class="mt-1 text-xl font-black">{{ editingAddressId ? "Edit Alamat" : "Tambah Alamat" }}</h2>
            </div>
            <button type="button" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-2xl" @click="showAddressEditor = false">×</button>
          </header>

          <form class="space-y-4 p-6" @submit.prevent="saveAddress">
            <div>
              <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Label Alamat</label>
              <select v-model="addressForm.label" class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white">
                <option>Rumah</option>
                <option>Kantor</option>
                <option>Lainnya</option>
              </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Nama Penerima</label>
                <input v-model="addressForm.recipient_name" maxlength="100" required class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white" placeholder="Nama lengkap" />
              </div>
              <div>
                <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Nomor Telepon</label>
                <input v-model="addressForm.phone" type="tel" maxlength="20" required class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white" placeholder="08xxxxxxxxxx" />
              </div>
            </div>
            <div>
              <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Alamat Lengkap</label>
              <textarea v-model="addressForm.address" rows="3" maxlength="1000" required class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota..."></textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Kode Pos (Opsional)</label>
                <input v-model="addressForm.postal_code" maxlength="10" class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white" placeholder="Kode pos" />
              </div>
              <div>
                <label class="mb-2 block text-xs font-bold text-[#34523d] dark:text-[#c5d9c8]">Catatan (Opsional)</label>
                <input v-model="addressForm.notes" maxlength="500" class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white" placeholder="Contoh: pagar warna hitam" />
              </div>
            </div>
            <label class="flex items-center gap-3 rounded-xl border border-[#dce8d8] p-3 text-sm font-semibold text-[#34523d] dark:border-[#315840] dark:text-[#c5d9c8]">
              <input v-model="addressForm.is_default" type="checkbox" class="h-4 w-4 accent-[#17613b]" />
              Jadikan alamat utama
            </label>
            <p v-if="addressError" class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">{{ addressError }}</p>
            <div class="flex flex-col-reverse gap-3 border-t border-[#e5ece2] pt-4 dark:border-[#315840] sm:flex-row sm:justify-end">
              <button type="button" class="rounded-xl border border-[#d5e1d2] px-5 py-3 text-sm font-bold text-[#45604b] dark:border-[#315840] dark:text-[#c5d9c8]" :disabled="addressSaving" @click="showAddressEditor = false">Batal</button>
              <button type="submit" class="rounded-xl bg-[#123d28] px-6 py-3 text-sm font-bold text-white hover:bg-[#1b5b3b] disabled:opacity-60" :disabled="addressSaving">{{ addressSaving ? "Menyimpan..." : "Simpan Alamat" }}</button>
            </div>
          </form>
        </section>
      </div>
    </Transition>

    <!-- EDIT PROFILE MODAL -->
    <Transition name="modal">
      <div
        v-if="showProfileEditor"
        class="profile-overlay fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-[#06170e]/75 p-3 backdrop-blur-md sm:p-6"
        @click.self="closeProfileEditor"
      >
        <section class="profile-modal my-auto w-full max-w-4xl overflow-hidden rounded-[28px] border border-white/60 bg-[#fffdf7] shadow-[0_30px_100px_rgba(0,0,0,.35)] dark:border-[#315840] dark:bg-[#0d2116]">
          <!-- HEADER -->
          <header class="relative overflow-hidden bg-gradient-to-br from-[#123d28] via-[#185337] to-[#247044] px-6 py-6 text-white sm:px-8">
            <div class="absolute -right-12 -top-20 h-52 w-52 rounded-full border-[28px] border-white/5"></div>
            <div class="absolute -bottom-20 right-28 h-40 w-40 rounded-full bg-[#e3bf63]/10 blur-2xl"></div>

            <div class="relative flex items-center justify-between gap-4">
              <div>
                <div class="mb-2 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[.18em] text-[#f3d98d]">
                  <span class="h-1.5 w-1.5 rounded-full bg-[#e3bf63]"></span>
                  Pengaturan akun
                </div>
                <h2 class="text-2xl font-black tracking-tight sm:text-3xl">Edit Profil</h2>
                <p class="mt-1 text-sm text-emerald-100">Perbarui informasi akun DailyMart kamu.</p>
              </div>

              <button
                type="button"
                aria-label="Tutup"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/20 bg-white/10 text-2xl transition hover:rotate-90 hover:bg-white/20"
                @click="closeProfileEditor"
              >
                ×
              </button>
            </div>
          </header>

          <form class="profile-form grid grid-cols-1 lg:grid-cols-[.78fr_1.35fr]" @submit.prevent="saveProfile">
            <!-- PROFILE PREVIEW -->
            <aside class="border-b border-[#e5ece2] bg-[#f2f7ef] p-6 dark:border-[#315840] dark:bg-[#10291b] sm:p-8 lg:border-b-0 lg:border-r">
              <div class="mb-5">
                <p class="text-xs font-black uppercase tracking-[.16em] text-[#78917c] dark:text-[#91aa98]">Foto profil</p>
                <h3 class="mt-1 text-lg font-extrabold text-[#183b2b] dark:text-white">Identitas akun</h3>
              </div>

              <div class="flex flex-col items-center rounded-2xl border border-[#dce8d8] bg-white p-6 text-center shadow-sm dark:border-[#315840] dark:bg-[#0b1b12]">
                <div class="relative">
                  <img
                    v-if="photoPreview || user.photo_url"
                    :src="photoPreview || user.photo_url"
                    alt="Pratinjau foto profil"
                    class="h-28 w-28 rounded-[26px] border-4 border-white object-cover shadow-lg dark:border-[#315840]"
                  />
                  <div
                    v-else
                    class="flex h-28 w-28 items-center justify-center rounded-[26px] border-4 border-white bg-gradient-to-br from-[#dcebd9] to-[#b8d2b4] text-5xl font-black text-[#174a34] shadow-lg dark:border-[#315840] dark:from-[#173a27] dark:to-[#24583a] dark:text-white"
                  >
                    {{ initial }}
                  </div>

                  <button
                    type="button"
                    aria-label="Pilih foto profil"
                    class="absolute -bottom-2 -right-2 flex h-10 w-10 items-center justify-center rounded-2xl border-4 border-white bg-[#e3bf63] text-lg text-[#183b2b] shadow-md transition hover:scale-110 dark:border-[#0b1b12]"
                    @click="photoInput?.click()"
                  >
                    ✎
                  </button>
                </div>

                <input
                  ref="photoInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="hidden"
                  @change="selectProfilePhoto"
                />

                <h4 class="mt-5 max-w-full break-words text-lg font-black text-[#183b2b] dark:text-white">
                  {{ user.name || "Pelanggan DailyMart" }}
                </h4>
                <p class="mt-1 max-w-full break-all text-xs text-gray-500 dark:text-[#91aa98]">
                  {{ user.email }}
                </p>

                <button
                  type="button"
                  class="mt-5 w-full rounded-xl border border-[#cbdcc8] px-4 py-3 text-xs font-extrabold text-[#24583a] transition hover:border-[#24583a] hover:bg-[#edf6ed] dark:border-[#315840] dark:text-emerald-300 dark:hover:bg-[#173a27]"
                  @click="photoInput?.click()"
                >
                  Pilih Foto Baru
                </button>
                <p class="mt-3 text-[11px] leading-relaxed text-gray-400">
                  JPG, PNG, atau WEBP<br />Ukuran maksimal 2 MB
                </p>
              </div>

              <div class="mt-5 rounded-2xl border border-[#e6d9ae] bg-[#fff9e9] p-4 dark:border-[#66552c] dark:bg-[#342b17]">
                <div class="flex items-start gap-3">
                  <span class="text-xl">🔒</span>
                  <div>
                    <p class="text-xs font-extrabold text-[#72551b] dark:text-[#f3d98d]">Keamanan akun</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-[#927b4c] dark:text-[#d5c18d]">
                      Jangan bagikan password kepada siapa pun. Gunakan password yang kuat untuk menjaga akunmu.
                    </p>
                  </div>
                </div>
              </div>
            </aside>

            <!-- FORM FIELDS -->
            <div class="min-w-0 p-6 sm:p-8">
              <div class="mb-6">
                <p class="text-xs font-black uppercase tracking-[.16em] text-[#a17d2d]">Informasi pribadi</p>
                <h3 class="mt-1 text-xl font-black text-[#183b2b] dark:text-white">Detail akun</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-[#91aa98]">Pastikan informasi akunmu sudah benar.</p>
              </div>

              <div class="space-y-4">
                <div>
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Nama lengkap</label>
                  <input
                    v-model="profileForm.name"
                    type="text"
                    maxlength="100"
                    required
                    placeholder="Masukkan nama lengkap"
                    class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3.5 text-sm text-[#183b2b] outline-none transition placeholder:text-gray-400 focus:border-[#17613b] focus:ring-4 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white dark:focus:ring-emerald-950"
                  />
                </div>

                <div>
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Nomor HP</label>
                  <input
                    v-model="profileForm.phone"
                    type="tel"
                    maxlength="20"
                    required
                    placeholder="Contoh: 081234567890"
                    class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3.5 text-sm text-[#183b2b] outline-none transition placeholder:text-gray-400 focus:border-[#17613b] focus:ring-4 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white dark:focus:ring-emerald-950"
                  />
                </div>

                <div>
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Email</label>
                  <input
                    :value="user.email"
                    type="email"
                    disabled
                    class="w-full cursor-not-allowed rounded-xl border border-[#e0e8dd] bg-[#f0f2ee] px-4 py-3.5 text-sm text-gray-500 dark:border-[#315840] dark:bg-[#14251a] dark:text-gray-400"
                  />
                  <p class="mt-1.5 text-[11px] text-gray-400">Email tidak dapat diubah.</p>
                </div>
              </div>

              <div class="my-6 border-t border-[#e5ece2] dark:border-[#315840]"></div>

              <div class="mb-4 flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#edf5e9] text-lg dark:bg-[#173a27]">🔐</div>
                <div>
                  <h3 class="text-sm font-black text-[#183b2b] dark:text-white">Ganti Password</h3>
                  <p class="mt-0.5 text-[11px] text-gray-500 dark:text-[#91aa98]">Kosongkan jika tidak ingin mengganti password.</p>
                </div>
              </div>

              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Password saat ini</label>
                  <input
                    v-model="profileForm.current_password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Masukkan password saat ini"
                    class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none transition focus:border-[#17613b] focus:ring-4 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white dark:focus:ring-emerald-950"
                  />
                </div>

                <div>
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Password baru</label>
                  <input
                    v-model="profileForm.password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                    class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none transition focus:border-[#17613b] focus:ring-4 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white dark:focus:ring-emerald-950"
                  />
                </div>

                <div>
                  <label class="mb-2 block text-xs font-extrabold text-[#34523d] dark:text-[#c5d9c8]">Konfirmasi password</label>
                  <input
                    v-model="profileForm.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                    class="w-full rounded-xl border border-[#d5e1d2] bg-white px-4 py-3 text-sm text-[#183b2b] outline-none transition focus:border-[#17613b] focus:ring-4 focus:ring-emerald-100 dark:border-[#315840] dark:bg-[#0b1b12] dark:text-white dark:focus:ring-emerald-950"
                  />
                </div>
              </div>

              <p v-if="profileError" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-xs font-semibold text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">
                {{ profileError }}
              </p>
              <p v-if="profileMessage" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300">
                {{ profileMessage }}
              </p>

              <div class="mt-7 flex flex-col-reverse gap-3 border-t border-[#e5ece2] pt-5 dark:border-[#315840] sm:flex-row sm:justify-end">
                <button
                  type="button"
                  class="rounded-xl border border-[#d5e1d2] px-6 py-3 text-sm font-bold text-[#45604b] transition hover:bg-[#f1f5ef] disabled:opacity-50 dark:border-[#315840] dark:text-[#c5d9c8] dark:hover:bg-[#173a27]"
                  :disabled="savingProfile"
                  @click="closeProfileEditor"
                >
                  Batal
                </button>
                <button
                  type="submit"
                  class="rounded-xl bg-gradient-to-r from-[#123d28] to-[#247044] px-7 py-3 text-sm font-extrabold text-white shadow-lg shadow-emerald-950/15 transition hover:-translate-y-0.5 hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="savingProfile"
                >
                  {{ savingProfile ? "Menyimpan..." : "Simpan Perubahan" }}
                </button>
              </div>
            </div>
          </form>
        </section>
      </div>
    </Transition>

    <!-- DETAIL TRANSAKSI -->
    <CustomerTransactions
      v-if="selectedOrderId"
      :order-id="selectedOrderId"
      @close="closeOrderDetail"
    />
  </main>
</template>

<style scoped>
.profile-hero {
  animation: hero-enter 0.65s cubic-bezier(.2,.8,.2,1) both;
}

.stat-card,
.order-card {
  animation: rise-in 0.5s ease both;
}

.profile-modal {
  animation: modal-enter 0.3s cubic-bezier(.2,.8,.2,1) both;
}

.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

@keyframes hero-enter {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes rise-in {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes modal-enter {
  from {
    opacity: 0;
    transform: translateY(18px) scale(.98);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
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

/* DAILY MART PREMIUM ACCOUNT MOTION */
main {
  position: relative;
  isolation: isolate;
}

main::before,
main::after {
  content: "";
  position: fixed;
  z-index: -1;
  pointer-events: none;
  border-radius: 9999px;
  filter: blur(2px);
}

main::before {
  width: 440px;
  height: 440px;
  top: 170px;
  right: -210px;
  background: radial-gradient(circle, rgba(38, 125, 75, .13), transparent 70%);
  animation: ambient-float 11s ease-in-out infinite alternate;
}

main::after {
  width: 360px;
  height: 360px;
  top: auto;
  bottom: -190px;
  left: -190px;
  background: radial-gradient(circle, rgba(227, 191, 99, .10), transparent 70%);
  animation: ambient-float 13s ease-in-out infinite alternate-reverse;
}

.profile-hero {
  isolation: isolate;
  box-shadow: 0 24px 60px -28px rgba(10, 65, 37, .55);
  transition: box-shadow .4s ease, transform .4s ease;
}

.profile-hero::before {
  content: "";
  position: absolute;
  inset: 0;
  z-index: -1;
  opacity: .35;
  background:
    radial-gradient(circle at 80% 15%, rgba(255,255,255,.22), transparent 25%),
    linear-gradient(115deg, transparent 35%, rgba(255,255,255,.09), transparent 70%);
  background-size: 200% 100%;
  animation: hero-shimmer 9s ease-in-out infinite;
}

.profile-hero::after {
  content: "";
  position: absolute;
  width: 230px;
  height: 230px;
  right: 7%;
  top: -105px;
  border: 1px solid rgba(255,255,255,.13);
  border-radius: 50%;
  box-shadow:
    0 0 0 22px rgba(255,255,255,.035),
    0 0 0 48px rgba(255,255,255,.025);
  pointer-events: none;
  animation: ring-drift 12s ease-in-out infinite alternate;
}

.profile-hero:hover {
  box-shadow: 0 30px 70px -25px rgba(10, 65, 37, .65);
}

.stat-card {
  position: relative;
  overflow: hidden;
  border-radius: 1.35rem;
  box-shadow: 0 8px 25px -20px rgba(18, 61, 40, .5);
  transition:
    transform .35s cubic-bezier(.2,.8,.2,1),
    border-color .3s ease,
    box-shadow .35s ease;
}

.stat-card::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 3px;
  background: linear-gradient(90deg, #17613b, #e3bf63, #17613b);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform .4s ease;
}

.stat-card:hover {
  transform: translateY(-7px);
  border-color: rgba(38, 125, 75, .45);
  box-shadow: 0 18px 35px -22px rgba(18, 61, 40, .55);
}

.stat-card:hover::before {
  transform: scaleX(1);
}

.stat-card > div > span {
  transition: transform .35s cubic-bezier(.2,.8,.2,1);
}

.stat-card:hover > div > span {
  transform: rotate(-9deg) scale(1.13);
}

.order-card {
  position: relative;
  border-left: 3px solid transparent;
  transition:
    background-color .3s ease,
    border-color .3s ease,
    padding-left .3s ease;
}

.order-card:hover {
  border-left-color: #e3bf63;
  padding-left: 2rem;
}

.order-card button,
.profile-hero button,
header button {
  transition:
    transform .25s ease,
    box-shadow .25s ease,
    background-color .25s ease;
}

.order-card button:hover,
.profile-hero button:hover,
header button:hover {
  box-shadow: 0 8px 20px -12px rgba(0,0,0,.4);
}

button:active {
  transform: scale(.96);
}

.profile-modal {
  box-shadow: 0 30px 100px -25px rgba(0,0,0,.55);
}

@keyframes ambient-float {
  from { transform: translate3d(0, 0, 0) scale(.95); }
  to { transform: translate3d(25px, -35px, 0) scale(1.12); }
}

@keyframes hero-shimmer {
  0%, 100% { background-position: 100% 0; }
  50% { background-position: 0 0; }
}

@keyframes ring-drift {
  from { transform: translate3d(0, 0, 0) rotate(0deg); }
  to { transform: translate3d(-18px, 20px, 0) rotate(18deg); }
}

@media (max-width: 640px) {
  .profile-hero {
    border-radius: 1.5rem;
    padding: 1.5rem;
  }

  .profile-hero::after {
    right: -100px;
  }

  .order-card:hover {
    padding-left: 1.5rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  main::before,
  main::after,
  .profile-hero::before,
  .profile-hero::after {
    animation: none !important;
  }
}


/* ACCOUNT ANIMATION PREMIUM V3 */
.account-shell {
  animation: account-enter .7s ease both;
}
.account-header {
  box-shadow: 0 12px 35px -25px rgba(18,61,40,.55);
  transition: box-shadow .3s ease, transform .3s ease;
}
.account-header:hover {
  box-shadow: 0 18px 38px -22px rgba(18,61,40,.4);
}
.profile-hero {
  box-shadow: 0 25px 65px -25px rgba(10,75,42,.65);
  transition: transform .4s ease, box-shadow .4s ease;
  animation: hero-enter .8s ease both;
}
.profile-hero:hover {
  transform: translateY(-4px);
  box-shadow: 0 32px 75px -25px rgba(10,75,42,.7);
}
.profile-hero::before {
  content: "";
  position: absolute;
  inset: 0;
  pointer-events: none;
  background: linear-gradient(110deg, transparent 20%, rgba(255,255,255,.16), transparent 75%);
  transform: translateX(-110%);
  animation: hero-shine 7s ease-in-out 1s infinite;
}
.profile-avatar {
  border-radius: 1.4rem;
  transition: transform .4s ease, box-shadow .4s ease;
}
.profile-avatar:hover {
  transform: translateY(-6px) rotate(-3deg) scale(1.05);
  box-shadow: 0 18px 38px rgba(0,0,0,.3);
}
.stat-card {
  position: relative;
  overflow: hidden;
  transition: transform .35s ease, box-shadow .35s ease, border-color .35s ease;
  animation: stat-enter .65s ease both;
}
.stat-card:nth-child(1) { animation-delay: .1s; }
.stat-card:nth-child(2) { animation-delay: .2s; }
.stat-card:nth-child(3) { animation-delay: .3s; }
.stat-card:nth-child(4) { animation-delay: .4s; }
.stat-card::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: linear-gradient(90deg, #17613b, #e3bf63, #56a66d);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform .4s ease;
}
.stat-card:hover {
  transform: translateY(-9px);
  border-color: #70a982;
  box-shadow: 0 20px 35px -18px rgba(18,61,40,.5);
}
.stat-card:hover::before { transform: scaleX(1); }
.stat-card > div > span {
  transition: transform .35s ease;
}
.stat-card:hover > div > span {
  transform: rotate(-12deg) scale(1.15);
}
.order-history {
  box-shadow: 0 20px 55px -35px rgba(18,61,40,.5);
  animation: section-enter .7s ease .3s both;
}
.order-card {
  border-left: 3px solid transparent;
  transition: background .3s ease, border-color .3s ease, padding .3s ease;
  animation: order-enter .5s ease both;
}
.order-card:hover {
  border-left-color: #e3bf63;
  padding-left: 2rem;
  background: #f1f8ef;
}
.dark .order-card:hover { background: #153322; }
.account-header button,
.profile-hero button,
.order-card button {
  transition: transform .25s ease, box-shadow .25s ease;
}
.account-header button:hover,
.profile-hero button:hover,
.order-card button:hover {
  transform: translateY(-3px);
  box-shadow: 0 9px 20px -12px rgba(0,0,0,.5);
}
@keyframes account-enter {
  from { opacity: 0; transform: translateY(18px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes hero-enter {
  from { opacity: 0; transform: translateY(25px) scale(.98); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
@keyframes stat-enter {
  from { opacity: 0; transform: translateY(22px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes section-enter {
  from { opacity: 0; transform: translateY(25px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes order-enter {
  from { opacity: 0; transform: translateX(15px); }
  to { opacity: 1; transform: translateX(0); }
}
@keyframes hero-shine {
  0%, 65%, 100% { transform: translateX(-110%); }
  82% { transform: translateX(110%); }
}
@media (prefers-reduced-motion: reduce) {
  .account-shell, .profile-hero, .stat-card,
  .order-history, .order-card { animation: none !important; }
  .profile-hero::before { animation: none !important; }
  * { scroll-behavior: auto !important; transition-duration: .01ms !important; }
}


/* ACCOUNT TWO COLUMN LAYOUT */
@media (min-width: 1024px) {
  .account-shell {
    display: grid;
    grid-template-columns: minmax(270px, .78fr) minmax(0, 1.65fr);
    grid-template-areas:
      "header header"
      "profile stats"
      "profile orders";
    align-items: start;
    column-gap: 26px;
    row-gap: 22px;
  }

  .account-header {
    grid-area: header;
    margin-bottom: 0 !important;
  }

  .profile-hero {
    grid-area: profile;
    margin-bottom: 0 !important;
    min-height: 430px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 30px;
    position: sticky;
    top: 24px;
  }

  .profile-hero > div.relative.flex {
    flex-direction: column;
    align-items: flex-start;
    gap: 28px;
  }

  .profile-hero > div.relative.flex > div:first-child {
    flex-direction: column;
    align-items: flex-start;
    gap: 22px;
  }

  .profile-hero h2 {
    overflow-wrap: anywhere;
    font-size: 1.8rem;
  }

  .profile-hero button {
    width: 100%;
    text-align: center;
  }

  .account-shell > section:nth-of-type(2) {
    grid-area: stats;
    margin-bottom: 0 !important;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
  }

  .order-history {
    grid-area: orders;
    min-width: 0;
    margin-bottom: 0 !important;
  }

  .order-card {
    padding-top: 20px;
    padding-bottom: 20px;
  }
}

@media (min-width: 1280px) {
  .account-shell {
    grid-template-columns: minmax(290px, .72fr) minmax(0, 1.8fr);
    column-gap: 30px;
  }

  .account-shell > section:nth-of-type(2) {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}

@media (max-width: 1023px) {
  .account-shell {
    display: block;
  }

  .profile-hero {
    position: relative;
    min-height: 0;
  }
}


/* ACCOUNT COMPACT LAYOUT FIX */
.account-shell {
  min-height: calc(100vh - 4rem);
}
@media (min-width: 1024px) {
  .account-shell {
    display: block;
  }
  .account-layout {
    display: grid;
    grid-template-columns: 318px minmax(0, 1fr);
    align-items: start;
    column-gap: 24px;
  }
  .account-sidebar,
  .account-main {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 24px;
  }
  .profile-hero,
  .account-sidebar > section,
  .account-main > section {
    margin-bottom: 0 !important;
  }
  .profile-hero {
    min-height: 390px !important;
    padding: 28px !important;
  }
  .profile-hero > div.relative.flex {
    height: 100%;
    flex-direction: column;
    align-items: flex-start;
  }
  .profile-hero > div.relative.flex > div:first-child {
    flex-direction: column;
    align-items: flex-start;
  }
  .profile-hero button {
    width: 100%;
  }
  .address-section .address-header {
    align-items: flex-start;
    flex-direction: column;
    gap: 16px;
    padding: 22px;
  }
  .address-section .address-header button {
    width: 100%;
    justify-content: center;
  }
  .address-section .address-body {
    padding: 20px 22px 22px;
  }
  .address-section .address-body > div:not(.text-center) {
    width: 100%;
  }
  .address-section article {
    padding: 16px;
  }
  .account-main > section:first-child {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
  .stat-card {
    min-height: 128px;
  }
}

@media (min-width: 1280px) {
  .account-layout {
    grid-template-columns: 318px minmax(0, 1fr);
    column-gap: 28px;
  }
}

@media (max-width: 1023px) {
  .account-sidebar,
  .account-main {
    display: flex;
    flex-direction: column;
  }
  .account-layout {
    display: block;
  }
  .account-main {
    margin-top: 24px;
  }
}


/* DAILY MART CUSTOMER ACCOUNT - LAYOUT REWORK */
.account-layout {
  margin-top: 30px;
  display: grid !important;
  grid-template-columns: minmax(0, 1fr);
  grid-template-areas:
    "profile"
    "stats"
    "orders"
    "address";
  gap: 22px;
  align-items: start;
}

.account-sidebar,
.account-main {
  display: contents !important;
}

.profile-hero {
  grid-area: profile;
  min-height: 0 !important;
  position: relative !important;
  top: auto !important;
  margin: 0 !important;
  padding: 28px !important;
}

.profile-hero > div.relative.flex {
  flex-direction: row !important;
  align-items: center !important;
  justify-content: space-between;
  gap: 24px !important;
}

.profile-hero > div.relative.flex > div:first-child {
  flex-direction: row !important;
  align-items: center !important;
  gap: 20px !important;
  min-width: 0;
}

.profile-hero h2 {
  overflow-wrap: anywhere;
}

.profile-hero button {
  width: auto !important;
}

.account-main > section:first-child {
  grid-area: stats;
  margin: 0 !important;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.order-history {
  grid-area: orders;
  min-width: 0;
  margin: 0 !important;
}

.address-section {
  grid-area: address;
  min-width: 0;
  margin: 0 !important;
}

.address-section .address-header {
  padding: 22px !important;
  flex-direction: row !important;
  align-items: center !important;
}

.address-section .address-header button {
  width: auto !important;
}

.address-section .address-body {
  padding: 22px !important;
}

.address-section article {
  min-width: 0;
}

@media (min-width: 640px) {
  .account-main > section:first-child {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}

@media (min-width: 1024px) {
  .account-layout {
    grid-template-columns: minmax(0, 1.55fr) minmax(320px, .85fr);
    grid-template-areas:
      "profile profile"
      "stats stats"
      "orders address";
    gap: 24px;
  }

  .profile-hero {
    padding: 32px 38px !important;
  }

  .profile-hero > div.relative.flex > div:first-child {
    gap: 26px !important;
  }

  .profile-hero h2 {
    font-size: 2.25rem;
  }

  .address-section .address-header {
    align-items: flex-start !important;
    flex-direction: column !important;
  }

  .address-section .address-header button {
    width: 100% !important;
  }

  .address-section .address-body {
    padding: 20px !important;
  }

  .address-section .address-body > div.grid {
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 639px) {
  .profile-hero {
    padding: 22px !important;
    border-radius: 24px !important;
  }

  .profile-hero > div.relative.flex,
  .profile-hero > div.relative.flex > div:first-child {
    align-items: flex-start !important;
    flex-direction: column !important;
  }

  .profile-hero button {
    width: 100% !important;
  }

  .account-main > section:first-child {
    gap: 12px;
  }

  .stat-card {
    min-height: 112px;
    padding: 17px !important;
  }

  .stat-card > p:last-child {
    font-size: 1.5rem;
  }

  .address-section .address-header {
    align-items: stretch !important;
    flex-direction: column !important;
  }

  .address-section .address-header button {
    width: 100% !important;
  }

  .order-card:hover {
    padding-left: 1.5rem;
  }
}

</style>

