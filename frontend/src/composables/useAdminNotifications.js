import { ref, onMounted, onBeforeUnmount } from "vue";
import {
  fetchAdminNotifications,
  markNotificationAsRead,
  markAllNotificationsAsRead,
} from "../api/notifications";

const unreadCount = ref(0);
const reviewUnreadCount = ref(0);
const newsletterUnreadCount = ref(0);
const orderUnreadCount = ref(0);
const orderActionCount = ref(0);
const lowStockCount = ref(0);
const lowStockProducts = ref([]);
const notifications = ref([]);

let timer = null;
let subscribers = 0;
let loading = false;

async function refreshNotifications() {
  if (loading) return;

  loading = true;

  try {
    const data = await fetchAdminNotifications();

    unreadCount.value = data.unread_count ?? 0;
    reviewUnreadCount.value = data.review_unread_count ?? 0;
    newsletterUnreadCount.value = data.newsletter_unread_count ?? 0;
    orderUnreadCount.value = data.order_unread_count ?? Math.max(
      0,
      unreadCount.value -
        reviewUnreadCount.value -
        newsletterUnreadCount.value,
    );
    orderActionCount.value = data.order_action_count ?? 0;
    lowStockCount.value = data.low_stock_count ?? 0;
    lowStockProducts.value = data.low_stock_products ?? [];
    notifications.value = data.notifications ?? [];
  } catch (error) {
    console.error("Gagal mengambil notifikasi admin:", error);
  } finally {
    loading = false;
  }
}

async function markAsRead(id) {
  try {
    await markNotificationAsRead(id);
    await refreshNotifications();
  } catch (error) {
    console.error("Gagal menandai notifikasi:", error);
  }
}

async function markAllAsRead() {
  try {
    await markAllNotificationsAsRead();
    await refreshNotifications();
  } catch (error) {
    console.error("Gagal menandai semua notifikasi:", error);
  }
}

function startPolling() {
  subscribers++;

  if (!timer) {
    refreshNotifications();
    timer = setInterval(refreshNotifications, 15000);
  }
}

function stopPolling() {
  subscribers = Math.max(0, subscribers - 1);

  if (subscribers === 0 && timer) {
    clearInterval(timer);
    timer = null;
  }
}

export function useAdminNotifications() {
  onMounted(startPolling);
  onBeforeUnmount(stopPolling);

  return {
    unreadCount,
    reviewUnreadCount,
    newsletterUnreadCount,
    orderUnreadCount,
    orderActionCount,
    lowStockCount,
    lowStockProducts,
    notifications,
    refreshNotifications,
    markAsRead,
    markAllAsRead,
  };
}
