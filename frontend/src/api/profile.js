import client from "./client";

export async function fetchProfile() {
  const { data } = await client.get("/admin/profile");
  return data.data;
}

export async function updateProfile(payload) {
  const { data } = await client.post("/admin/profile", payload);
  return data.data;
}
