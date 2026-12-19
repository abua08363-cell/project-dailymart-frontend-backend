import client from "./client";

export async function fetchAdminNotifications() {
  const response = await client.get("/admin/notifications");
  return response.data;
}

export async function markNotificationAsRead(id) {
  return client.patch(`/admin/notifications/${id}/read`);
}

export async function markAllNotificationsAsRead() {
  return client.patch("/admin/notifications/read-all");
}
