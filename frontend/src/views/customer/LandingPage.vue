<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { useCustomerAuth } from "../../store/customerAuth";
import { fetchProducts } from "../../api/products";
import { customerDark } from "../../composables/useDailyMartTheme";
import { fetchCategories } from "../../api/categories";
import { createOrder } from "../../api/orders";
import client from "../../api/client";
import customerClient from "../../api/customerClient";
import ToastNotification from "./shared/ToastNotification.vue";
import CartDrawer from "./cart/CartDrawer.vue";
import CheckoutModal from "./checkout/CheckoutModal.vue";
import CustomerTransactions from "./transactions/CustomerTransactions.vue";
import CustomerTrackingMap from "./tracking/CustomerTrackingMap.vue";
import CustomerNavbar from "../../layouts/customer/CustomerNavbar.vue";
import HeroSection from "./landing/HeroSection.vue";
import CategorySection from "./landing/CategorySection.vue";
import PromoSection from "./landing/PromoSection.vue";
import ProductSection from "./landing/ProductSection.vue";
import BenefitsSection from "./landing/BenefitsSection.vue";
import TrustNewsletterSection from "./landing/TrustNewsletterSection.vue";
import CustomerFooter from "../../layouts/customer/CustomerFooter.vue";

const customerAuth = useCustomerAuth();
const router = useRouter();

/* STATE */
const products = ref([]);
const loading = ref(true);
const loadError = ref("");
const search = ref("");
const selectedCategory = ref("");

const cartOpen = ref(false);
const checkoutOpen = ref(false);
const submittingOrder = ref(false);
const checkoutError = ref("");
const transactionDetails = ref(null);
const trackingOrder = ref(null);

const trackingMapQuery = computed(() => {
  const address = trackingOrder.value?.shipping_address?.trim();
  return address ? `${address}, Indonesia` : "";
});

const trackingMapEmbedUrl = computed(() =>
  trackingMapQuery.value
    ? `https://maps.google.com/maps?q=${encodeURIComponent(trackingMapQuery.value)}&output=embed`
    : ""
);

const trackingMapOpenUrl = computed(() =>
  trackingMapQuery.value
    ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(trackingMapQuery.value)}`
    : ""
);
const toast = ref({ show: false, text: "" });
let toastTimer = null;
const newsletter = ref({ subscribed: false, loading: false });

const brokenImages = ref({});
const favoriteIds = ref([]);

const checkoutForm = ref({
  customer_name: "",
  customer_phone: "",
  shipping_address: "",
  notes: "",
  payment_method: "",
  payment_bank: "",
});

const customerAddresses = ref([]);
const addressesLoading = ref(false);

const paymentSettings = ref(null);
const paymentSettingsError = ref("");

const websiteSettings = ref(null);

const storeIsOpen = computed(() => {
  const status = websiteSettings.value?.is_open;
  return ![false, 0, "0", "false"].includes(status);
});

async function loadWebsiteSettings() {
  try {
    const response = await client.get("/website-settings");
    websiteSettings.value = response.data?.data ?? response.data;
    return true;
  } catch (error) {
    console.error("Gagal memuat status toko:", error);
    return false;
  }
}

const availablePaymentMethods = computed(() => {
  const settings = paymentSettings.value;
  if (!settings) return [];

  const methods = [];

  if (settings.qris_enabled && settings.qris_image_url) {
    methods.push("qris");
  }

  const accounts = (settings.bank_accounts || []).filter(
    (account) => account.account_name && account.account_number,
  );

  if (settings.bank_transfer_enabled && accounts.length) {
    methods.push("bank_transfer");
  }

  if (settings.cod_enabled) {
    methods.push("cod");
  }

  return methods;
});

async function loadPaymentSettings() {
  paymentSettingsError.value = "";

  try {
    const response = await client.get("/payment-settings");
    paymentSettings.value = response.data.data;

    if (
      !availablePaymentMethods.value.includes(checkoutForm.value.payment_method)
    ) {
      checkoutForm.value.payment_method =
        availablePaymentMethods.value[0] || "";
    }

    const accounts = (paymentSettings.value.bank_accounts || []).filter(
      (account) => account.account_name && account.account_number,
    );

    if (
      !accounts.some(
        (account) => account.bank === checkoutForm.value.payment_bank,
      )
    ) {
      checkoutForm.value.payment_bank = accounts[0]?.bank || "";
    }
  } catch (error) {
    paymentSettings.value = null;
    paymentSettingsError.value =
      error.response?.data?.message || "Pengaturan pembayaran gagal dimuat.";
  }
}

const CART_KEY = "daily-mart-cart";

function readCart() {
  try {
    const raw = JSON.parse(localStorage.getItem(CART_KEY) || "[]");
    if (!Array.isArray(raw)) return [];

    return raw
      .filter((item) => item && item.id != null)
      .map((item) => ({
        id: item.id,
        name: String(item.name ?? "Produk"),
        price: Number(item.price) || 0,
        quantity: Math.max(1, Math.min(99, Number(item.quantity) || 1)),
        image_url:
          item.image_url ||
          item.photo_url ||
          item.image ||
          item.thumbnail ||
          item.photo ||
          "",
        stock: item.stock == null ? null : Number(item.stock),
      }));
  } catch {
    return [];
  }
}

const cart = ref(readCart());

watch(
  cart,
  (value) => {
    try {
      localStorage.setItem(CART_KEY, JSON.stringify(value));
    } catch {
      /* Abaikan jika penyimpanan tidak tersedia. */
    }
  },
  { deep: true },
);

/* DATA KATEGORI */
const categories = ref([]);
const categoriesError = ref("");

const navLinks = [
  { label: "Beranda", href: "#top", active: true },
  { label: "Kategori", href: "#kategori" },
  { label: "Promo", href: "#promo" },
  { label: "Produk", href: "#produk" },
  { label: "Tentang Kami", href: "#tentang" },
];

const heroPerks = [
  { icon: "🌱", title: "Segar dari Petani", desc: "Produk berkualitas" },
  { icon: "🚚", title: "Gratis Ongkir", desc: "Untuk belanja tertentu" },
  { icon: "💳", title: "Pembayaran Aman", desc: "100% terlindungi" },
  { icon: "↩️", title: "Pengembalian Mudah", desc: "Dalam 7 hari" },
];

const benefits = [
  {
    icon: "🌿",
    title: "Kualitas Terbaik",
    desc: "Kami hanya menyediakan produk segar dan pilihan terbaik.",
  },
  {
    icon: "💰",
    title: "Harga Terjangkau",
    desc: "Harga bersahabat dan penawaran eksklusif setiap hari.",
  },
  {
    icon: "🚚",
    title: "Pengiriman Cepat",
    desc: "Pesanan sampai di depan pintu Anda dengan cepat.",
  },
  {
    icon: "🔒",
    title: "100% Aman",
    desc: "Pembayaran dan data Anda selalu terlindungi.",
  },
  {
    icon: "↩️",
    title: "Pengembalian Mudah",
    desc: "Tidak puas? Pengembalian dalam 7 hari.",
  },
];

const discounts = [20, 15, 25, 20, 30, 15];

/* HELPER */
const formatPrice = (price) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(price) || 0);

const discountOf = (index) => discounts[index % discounts.length];

const originalPrice = (price, index) => {
  const value = Number(price) || 0;
  return Math.round(value / (1 - discountOf(index) / 100) / 100) * 100;
};

const nameOf = (product) => String(product?.name ?? "").toLowerCase();

const productImage = (product) => {
  // Prioritaskan foto yang diunggah admin.
  if (product?.image_url) return product.image_url;

  // Gunakan gambar cadangan berdasarkan nama produk.
  const name = nameOf(product);

  if (/apel|buah/.test(name))
    return "https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?w=400";
  if (/pisang/.test(name))
    return "https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=400";
  if (/susu/.test(name))
    return "https://images.unsplash.com/photo-1563636619-e9143da7973b?w=400";
  if (/telur/.test(name))
    return "https://images.unsplash.com/photo-1518569656558-1f25e69d93d7?w=400";
  if (/beras|nasi|sereal/.test(name))
    return "https://images.unsplash.com/photo-1586201375761-83865001e31c?w=400";
  if (/roti|bakery/.test(name))
    return "https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400";

  return null;
};

const productEmoji = (product) => {
  const name = nameOf(product);

  if (/cengkeh|rempah|bumbu|merica|lada/.test(name)) return "🧂";
  if (/air mineral|air galon|air /.test(name)) return "💧";
  if (/minyak/.test(name)) return "🫗";
  if (/gula/.test(name)) return "🍚";
  if (/kopi/.test(name)) return "☕";
  if (/teh/.test(name)) return "🍵";
  if (/tepung/.test(name)) return "🌾";
  if (/sabun|deterjen/.test(name)) return "🧼";
  if (/kecap|saus/.test(name)) return "🫙";
  if (/telur/.test(name)) return "🥚";
  if (/susu/.test(name)) return "🥛";
  if (/mie|mi /.test(name)) return "🍜";
  if (/roti/.test(name)) return "🍞";
  if (/apel/.test(name)) return "🍎";
  if (/pisang/.test(name)) return "🍌";

  return "🛒";
};

const showImage = (product) =>
  Boolean(productImage(product)) && !brokenImages.value[product.id];

function markBroken(product) {
  brokenImages.value = { ...brokenImages.value, [product.id]: true };
}

async function loadFavorites() {
  if (!customerAuth.isLoggedIn) {
    favoriteIds.value = [];
    return;
  }

  try {
    const response = await customerClient.get("/customer/wishlist");
    const products = response.data?.data || [];
    favoriteIds.value = products.map((product) => Number(product.id));
  } catch (error) {
    console.warn("Gagal memuat produk favorit:", error);
  }
}

async function toggleFavorite(product) {
  if (!customerAuth.isLoggedIn) {
    router.push({
      name: "customer.login",
      query: { redirect: router.currentRoute.value.fullPath || "/" },
    });
    return;
  }

  const productId = Number(product.id);
  const alreadyFavorite = favoriteIds.value.includes(productId);

  try {
    if (alreadyFavorite) {
      await customerClient.delete(`/customer/wishlist/${productId}`);
      favoriteIds.value = favoriteIds.value.filter((id) => id !== productId);
      notify("Produk dihapus dari favorit.");
    } else {
      await customerClient.post(`/customer/wishlist/${productId}`);
      favoriteIds.value = [...favoriteIds.value, productId];
      notify("Produk ditambahkan ke favorit.");
    }
  } catch (error) {
    notify(
      error.response?.data?.message ||
      "Wishlist gagal diperbarui. Silakan coba lagi."
    );
  }
}

watch(
  () => customerAuth.token,
  async (token) => {
    if (token) {
      loadFavorites();
      await loadNewsletterStatus();
    } else {
      favoriteIds.value = [];
      newsletter.value.subscribed = false;
    }
  }
);

async function loadNewsletterStatus() {
  if (!customerAuth.isLoggedIn) {
    newsletter.value.subscribed = false;
    return;
  }

  try {
    if (!customerAuth.user) await customerAuth.fetchUser();

    const { data } = await customerClient.get("/customer/newsletter");
    newsletter.value.subscribed = Boolean(data.subscribed);
  } catch (error) {
    console.warn("Gagal memuat status newsletter:", error);
    newsletter.value.subscribed = false;
  }
}

async function subscribeNewsletter() {
  if (!customerAuth.isLoggedIn) {
    notify("Silakan login ke akun DailyMart terlebih dahulu untuk berlangganan newsletter.");
    return;
  }

  newsletter.value.loading = true;

  try {
    const { data } = await customerClient.post("/customer/newsletter");
    newsletter.value.subscribed = Boolean(data.subscribed);
    notify(data.message || "Berhasil berlangganan newsletter DailyMart.");
  } catch (error) {
    notify(error.response?.data?.message || "Newsletter gagal diaktifkan.");
  } finally {
    newsletter.value.loading = false;
  }
}

async function unsubscribeNewsletter() {
  if (!customerAuth.isLoggedIn) return;

  newsletter.value.loading = true;

  try {
    const { data } = await customerClient.delete("/customer/newsletter");
    newsletter.value.subscribed = Boolean(data.subscribed);
    notify(data.message || "Berhasil berhenti berlangganan.");
  } catch (error) {
    notify(error.response?.data?.message || "Gagal berhenti berlangganan.");
  } finally {
    newsletter.value.loading = false;
  }
}

function openNewsletterLogin() {
  router.push({ name: "customer.login", query: { redirect: "/" } });
}

function notify(text) {
  toast.value = { show: true, text };
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => (toast.value.show = false), 2400);
}

function scrollToId(id) {
  const el = document.getElementById(id);
  if (el) el.scrollIntoView({ behavior: "smooth", block: "start" });
}

/* COMPUTED */
const cartCount = computed(() =>
  cart.value.reduce((total, item) => total + item.quantity, 0),
);

const cartTotal = computed(() =>
  cart.value.reduce((total, item) => total + item.price * item.quantity, 0),
);

const cartStockIssue = computed(() =>
  cart.value.find(
    (item) =>
      item.stock == null ||
      Number(item.stock) <= 0 ||
      item.quantity > Number(item.stock),
  ),
);

const activeCategory = computed(
  () => categories.value.find((c) => c.name === selectedCategory.value) || null,
);

const filteredProducts = computed(() => {
  const keyword = search.value.trim().toLowerCase();

  return products.value.filter((product) => {
    // Produk tanpa kategori tidak ditampilkan di Landing Page.
    const hasCategory =
      product?.category_id !== null &&
      product?.category_id !== undefined &&
      product?.category_id !== "";

    if (!hasCategory) return false;

    const name = nameOf(product);
    const matchSearch = !keyword || name.includes(keyword);

    const matchCategory =
      !activeCategory.value ||
      Number(product.category_id) === Number(activeCategory.value.id);

    return matchSearch && matchCategory;
  });
});

const isFiltering = computed(() =>
  Boolean(search.value.trim() || selectedCategory.value),
);

/* KERANJANG */
function quantityInCart(product) {
  return cart.value.find((item) => item.id === product.id)?.quantity ?? 0;
}

function addToCart(product) {
  const stock = Number(product.stock ?? 0);

  if (stock <= 0) {
    notify("Maaf, stok produk belum tersedia.");
    return;
  }

  const existing = cart.value.find((item) => item.id === product.id);

  if (existing) {
    if (existing.quantity >= stock) {
      notify("Jumlah pembelian sudah mencapai stok tersedia.");
      return;
    }
    existing.stock = stock;
    existing.quantity = Math.min(99, stock, existing.quantity + 1);
  } else {
    cart.value.push({
      id: product.id,
      name: String(product.name ?? "Produk"),
      price: Number(product.price) || 0,
      quantity: 1,
      stock,
      image_url:
        product.image_url ||
        product.photo_url ||
        product.image ||
        product.thumbnail ||
        product.photo ||
        "",
    });
  }

  notify(`${product.name} ditambahkan ke keranjang`);
}

function increaseQuantity(item) {
  const stock = Number(item.stock ?? 0);
  if (stock <= 0 || item.quantity >= stock) return;
  item.quantity = Math.min(99, stock, item.quantity + 1);
}

function decreaseQuantity(item) {
  if (item.quantity > 1) item.quantity--;
  else removeFromCart(item);
}

function removeFromCart(item) {
  cart.value = cart.value.filter((product) => product.id !== item.id);
}

async function loadCustomerAddresses() {
  addressesLoading.value = true;

  try {
    const response = await customerClient.get("/customer/addresses");
    customerAddresses.value = response.data.data || [];
  } catch {
    customerAddresses.value = [];
  } finally {
    addressesLoading.value = false;
  }
}

function applyCustomerAddress(item) {
  checkoutForm.value.customer_name = item.recipient_name || "";
  checkoutForm.value.customer_phone = item.phone || "";
  checkoutForm.value.shipping_address = [
    item.address,
    item.postal_code ? `Kode Pos: ${item.postal_code}` : "",
  ].filter(Boolean).join("\n");
  checkoutForm.value.notes = item.notes || "";
}

async function openCheckout() {
  if (!cart.value.length) return;

  const settingsLoaded = await loadWebsiteSettings();

  if (!settingsLoaded) {
    notify("Status toko gagal diperiksa. Silakan coba beberapa saat lagi.");
    return;
  }

  if (!storeIsOpen.value) {
    notify("Toko sedang tutup. Pesanan baru belum dapat dibuat.");
    return;
  }

  if (!customerAuth.isLoggedIn) {
    cartOpen.value = false;
    router.push({
      name: "customer.login",
      query: { redirect: "/" },
    });
    return;
  }

  // Validasi token customer langsung ke backend.
  try {
    await customerAuth.fetchUser();
  } catch {
    customerAuth.clearSession();
    cartOpen.value = false;

    router.push({
      name: "customer.login",
      query: { redirect: "/" },
    });
    return;
  }

  await loadCustomerAddresses();

  const defaultAddress = customerAddresses.value.find((item) => item.is_default)
    || customerAddresses.value[0];

  if (defaultAddress) {
    applyCustomerAddress(defaultAddress);
  } else {
    checkoutForm.value.customer_name = customerAuth.user?.name || "";
    checkoutForm.value.customer_phone = customerAuth.user?.phone || "";
  }

  if (cartStockIssue.value) {
    notify("Maaf, ada produk yang stoknya tidak mencukupi.");
    return;
  }

  checkoutError.value = "";
  cartOpen.value = false;

  paymentSettings.value = null;
  checkoutOpen.value = true;

  await loadPaymentSettings();
}

/* CHECKOUT */
async function submitCheckout() {
  checkoutError.value = "";

  const settingsLoaded = await loadWebsiteSettings();

  if (!settingsLoaded) {
    checkoutError.value =
      "Status toko gagal diperiksa. Silakan coba beberapa saat lagi.";
    return;
  }

  if (!storeIsOpen.value) {
    checkoutError.value =
      "Toko sedang tutup. Pesanan baru belum dapat dibuat.";
    return;
  }

  if (cart.value.length === 0) {
    checkoutError.value = "Keranjang masih kosong.";
    return;
  }

  if (cartStockIssue.value) {
    checkoutError.value =
      "Maaf, stok salah satu produk tidak tersedia atau tidak mencukupi. Silakan periksa keranjang.";
    return;
  }

  const form = checkoutForm.value;

  if (
    !form.customer_name.trim() ||
    !form.customer_phone.trim() ||
    !form.shipping_address.trim()
  ) {
    checkoutError.value =
      "Nama, nomor telepon, dan alamat pengiriman wajib diisi.";
    return;
  }

  if (!availablePaymentMethods.value.includes(form.payment_method)) {
    checkoutError.value = "Pilih metode pembayaran yang tersedia.";
    return;
  }

  if (form.payment_method === "bank_transfer") {
    const accounts = (paymentSettings.value?.bank_accounts || []).filter(
      (account) => account.account_name && account.account_number,
    );

    if (!accounts.some((account) => account.bank === form.payment_bank)) {
      checkoutError.value = "Pilih rekening bank tujuan.";
      return;
    }
  }

  if (!/^[0-9+\-\s]{8,16}$/.test(form.customer_phone.trim())) {
    checkoutError.value = "Nomor telepon tidak valid.";
    return;
  }

  submittingOrder.value = true;
  const totalSnapshot = cartTotal.value;

  try {
    const result = await createOrder({
      ...form,
      items: cart.value.map((item) => ({
        product_id: item.id,
        quantity: item.quantity,
      })),
    });

    const createdOrder = result?.data ?? {};
    const createdOrderNumber = createdOrder.order_number;

    if (!createdOrderNumber) {
      throw new Error("Nomor pesanan tidak ditemukan dari respons server.");
    }

    transactionDetails.value = {
      orderNumber: String(createdOrderNumber),
      customerPhone: String(form.customer_phone),
    };

    cart.value = [];
    checkoutOpen.value = false;

    checkoutForm.value = {
      customer_name: "",
      customer_phone: "",
      shipping_address: "",
      notes: "",
      payment_method: availablePaymentMethods.value[0] || "",
      payment_bank: "",
    };
  } catch (error) {
    if (error.response?.status === 403 && error.response.data?.store_closed) {
      websiteSettings.value = {
        ...(websiteSettings.value || {}),
        is_open: false,
      };
      checkoutError.value =
        error.response.data?.message ||
        "Toko sedang tutup. Pesanan baru belum dapat dibuat.";
    } else if (error.response?.status === 422) {
      const errors = error.response.data?.errors || {};

      checkoutError.value =
        Object.values(errors).flat().join(" ") || "Data pesanan belum valid.";
    } else {
      checkoutError.value =
        error.response?.data?.message ||
        "Pesanan gagal dikirim. Silakan coba lagi.";
    }
  } finally {
    submittingOrder.value = false;
  }
}

/* FILTER */
function selectCategory(name) {
  selectedCategory.value = name;
  scrollToId("produk");
}

function resetFilter() {
  search.value = "";
  selectedCategory.value = "";
}

/* LOAD KATEGORI */
async function loadCategories() {
  categoriesError.value = "";

  try {
    categories.value = await fetchCategories();

    if (
      selectedCategory.value &&
      !categories.value.some(
        (category) => category.name === selectedCategory.value,
      )
    ) {
      selectedCategory.value = "";
    }
  } catch (error) {
    console.error("Gagal mengambil kategori:", error);
    categories.value = [];
    categoriesError.value = "Kategori gagal dimuat.";
  }
}

/* LOAD PRODUK */
async function loadProducts() {
  loading.value = true;
  loadError.value = "";

  try {
    const response = await fetchProducts(1);
    const list = response?.data;

    products.value = Array.isArray(list) ? list : [];

    // Perbarui stok produk yang sudah tersimpan di keranjang.
    cart.value = cart.value.map((item) => {
      const latestProduct = products.value.find(
        (product) => Number(product.id) === Number(item.id),
      );

      return latestProduct
        ? { ...item, stock: Number(latestProduct.stock ?? 0) }
        : item;
    });
  } catch (error) {
    console.error("Gagal mengambil produk:", error);
    loadError.value = "Produk gagal dimuat. Periksa koneksi lalu coba lagi.";
  } finally {
    loading.value = false;
  }
}

/* LACAK PESANAN: LANGSUNG BUKA PETA PESANAN AKTIF TERBARU */
async function openOrderTracking() {
  if (!customerAuth.isLoggedIn) {
    router.push("/akun/login");
    return;
  }

  try {
    if (!customerAuth.user) {
      await customerAuth.fetchUser();
    }

    const response = await customerClient.get("/customer/orders", {
      params: { page: 1 },
    });

    const orders = response.data?.data || [];
    const activeStatuses = ["pending", "processing", "shipped"];

    const latestActiveOrder = orders
      .filter((order) => activeStatuses.includes(order.order_status))
      .sort(
        (a, b) =>
          new Date(b.created_at || 0).getTime() -
          new Date(a.created_at || 0).getTime()
      )[0];

    if (!latestActiveOrder) {
      toast.value = {
        show: true,
        text: "Belum ada pesanan aktif yang bisa dilacak.",
      };
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => {
        toast.value = { show: false, text: "" };
      }, 3500);
      return;
    }

    if (!latestActiveOrder.shipping_address?.trim()) {
      toast.value = {
        show: true,
        text: "Alamat pengiriman pesanan belum tersedia.",
      };
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => {
        toast.value = { show: false, text: "" };
      }, 3500);
      return;
    }

    trackingOrder.value = latestActiveOrder;
  } catch (error) {
    if (error.response?.status === 401) {
      customerAuth.clearSession();
      router.push("/akun/login");
      return;
    }

    toast.value = {
      show: true,
      text:
        error.response?.data?.message ||
        "Lokasi pesanan gagal dimuat. Silakan coba lagi.",
    };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.value = { show: false, text: "" };
    }, 3500);
  }
}

/* KEYBOARD DAN MODAL */
function onKeydown(event) {
  if (event.key !== "Escape") return;

  if (checkoutOpen.value) checkoutOpen.value = false;
  else if (cartOpen.value) cartOpen.value = false;
  else if (transactionDetails.value) transactionDetails.value = null;
  else if (trackingOrder.value) trackingOrder.value = null;
}

watch([cartOpen, checkoutOpen, transactionDetails, trackingOrder], () => {
  const locked =
    cartOpen.value ||
    checkoutOpen.value ||
    Boolean(transactionDetails.value) ||
    Boolean(trackingOrder.value);

  document.body.style.overflow = locked ? "hidden" : "";
});

onMounted(async () => {
  await loadWebsiteSettings();

  // Pulihkan data akun customer dari token yang tersimpan.
  if (customerAuth.isLoggedIn && !customerAuth.user) {
    try {
      await customerAuth.fetchUser();
    } catch (error) {
      // Token tidak dihapus jika hanya terjadi gangguan jaringan.
      console.warn("Gagal memuat data akun customer:", error);
    }
  }

  loadCategories();
  loadProducts();
  await loadFavorites();
  await loadNewsletterStatus();
  window.addEventListener("keydown", onKeydown);
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", onKeydown);
  clearTimeout(toastTimer);
  document.body.style.overflow = "";
});
</script>

<template>
  <div
    id="top"
    :class="[
      'min-h-screen overflow-x-clip pb-[calc(5.75rem+env(safe-area-inset-bottom))] font-sans antialiased md:pb-0',
      customerDark
        ? 'dark bg-[#06130D] text-gray-100'
        : 'bg-[#f7f8f5] text-[#25382d]',
    ]"
  >
    <CustomerNavbar
      :search="search"
      :selected-category="selectedCategory"
      :categories="categories"
      :nav-links="navLinks"
      :cart-count="cartCount"
      :cart-total="cartTotal"
      :format-price="formatPrice"
      @update:search="search = $event"
      @update:selected-category="selectedCategory = $event"
      @open-cart="cartOpen = true"
      @scroll-products="scrollToId('produk')"
    />

    <!-- Hero full lebar layar (di luar container <main>) -->
    <HeroSection :hero-perks="heroPerks" />

    <main
      class="mx-auto max-w-[1400px] scroll-smooth px-4 transition-all duration-1000 ease-in-out lg:px-8"
    >
      <CategorySection
        :categories="categories"
        :selected-category="selectedCategory"
        @update:selected-category="selectedCategory = $event"
        @select-category="selectCategory"
      />

      <PromoSection />

      <ProductSection
        :is-filtering="isFiltering"
        :filtered-products="filteredProducts"
        :selected-category="selectedCategory"
        :loading="loading"
        :load-error="loadError"
        :discount-of="discountOf"
        :quantity-in-cart="quantityInCart"
        :show-image="showImage"
        :product-image="productImage"
        :product-emoji="productEmoji"
        :format-price="formatPrice"
        :original-price="originalPrice"
        :favorite-ids="favoriteIds"
        @toggle-favorite="toggleFavorite"
        @reset-filter="resetFilter"
        @reload-products="loadProducts"
        @add-to-cart="addToCart"
        @mark-broken="markBroken"
      />

      <BenefitsSection :benefits="benefits" />

      <TrustNewsletterSection
        :is-logged-in="customerAuth.isLoggedIn"
        :email="customerAuth.user?.email || ''"
        :subscribed="newsletter.subscribed"
        :loading="newsletter.loading"
        @subscribe="subscribeNewsletter"
        @unsubscribe="unsubscribeNewsletter"
        @login="openNewsletterLogin"
      />

      <div class="h-8"></div>
    </main>

    <CustomerFooter
      :categories="categories"
      @select-category="selectCategory"
      @open-transactions="openOrderTracking"
    />

    <ToastNotification
      :toast="toast"
      :cart-count="cartCount"
      @view-cart="cartOpen = true"
    />

    <CartDrawer
      :open="cartOpen"
      :cart="cart"
      :cart-count="cartCount"
      :cart-total="cartTotal"
      :has-stock-issue="cartStockIssue"
      :store-open="storeIsOpen"
      :product-emoji="productEmoji"
      :format-price="formatPrice"
      @close="cartOpen = false"
      @increase="increaseQuantity"
      @decrease="decreaseQuantity"
      @remove="removeFromCart"
      @checkout="openCheckout"
    />

    <CheckoutModal
      :open="checkoutOpen"
      :form="checkoutForm"
      :cart-count="cartCount"
      :cart-length="cart.length"
      :cart-total="cartTotal"
      :format-price="formatPrice"
      :checkout-error="checkoutError"
      :submitting="submittingOrder"
      :payment-settings="paymentSettings"
      :payment-settings-error="paymentSettingsError"
      :customer-addresses="customerAddresses"
      :addresses-loading="addressesLoading" 
      @close="checkoutOpen = false"
      @submit="submitCheckout"
      @select-address="applyCustomerAddress"
    />

    <CustomerTransactions
      v-if="transactionDetails"
      :order-number="transactionDetails.orderNumber"
      :customer-phone="transactionDetails.customerPhone"
      @close="transactionDetails = null"
    />

    <!-- MODAL PETA LOKASI PESANAN AKTIF -->
    <div
      v-if="trackingOrder"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-black/65 p-3 backdrop-blur-sm sm:p-6"
      @click.self="trackingOrder = null"
    >
      <section
        class="max-h-[94vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-[#d8e7d8] bg-white shadow-2xl dark:border-[#315840] dark:bg-[#0B1B12]"
      >
        <header class="sticky top-0 z-[1200] flex items-center justify-between gap-4 border-b border-[#e4eadd] bg-white px-4 py-3 dark:border-[#244632] dark:bg-[#0B1B12] sm:px-5">
          <div>
            <h2 class="text-base font-black text-[#123d28] dark:text-[#F0F7F1]">
              Lokasi Pengiriman
            </h2>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-[#91AA98]">
              Pesanan {{ trackingOrder.order_number }}
            </p>
          </div>
          <button
            type="button"
            aria-label="Tutup peta"
            class="flex h-10 w-10 items-center justify-center rounded-full bg-[#edf6ed] text-lg font-bold text-[#174a34] transition hover:bg-[#dcebdc] dark:bg-[#173a27] dark:text-white"
            @click="trackingOrder = null"
          >
            ×
          </button>
        </header>

        <div class="p-3 sm:p-4">
          <div class="mb-3 flex items-center justify-between gap-4 rounded-xl bg-[#f2f7ef] px-3 py-2.5 dark:bg-[#10251A]">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-wide text-[#66806b] dark:text-[#91AA98]">
              STATUS PESANAN
              </p>
              <p class="mt-0.5 text-xs font-extrabold text-[#174a34] dark:text-[#e3bf63]">
              {{
                {
                  pending: "Menunggu",
                  processing: "Diproses",
                  shipped: "Dikirim"
                }[trackingOrder.order_status] || trackingOrder.order_status
              }}
              </p>
            </div>
            <p class="max-w-[58%] truncate text-right text-xs leading-relaxed text-[#174a34] dark:text-[#D1E3D5]" :title="trackingOrder.shipping_address">
              {{ trackingOrder.shipping_address }}
            </p>
          </div>

          <CustomerTrackingMap
            :address="trackingOrder.shipping_address"
          />

          <a
            :href="trackingMapOpenUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-[#123d28] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#17613b]"
          >
            ↗ Buka Google Maps
          </a>
        </div>
      </section>
    </div>
  </div>
</template>
