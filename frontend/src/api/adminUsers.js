import client from "./client";

export async function fetchAdminUsers() {
  const { data } = await client.get("/admin/users");
  return data.data;
}

export async function createAdminUser(payload) {
  const { data } = await client.post("/admin/users", payload);
  return data;
}

export async function updateAdminUser(id, payload) {
  if (payload instanceof FormData) payload.append("_method", "PUT");
  const { data } = await client.post(`/admin/users/${id}`, payload);
  return data;
}

export async function deleteAdminUser(id) {
  const { data } = await client.delete(`/admin/users/${id}`);
  return data;
}
