import client from "./client";

export async function fetchAdminNewsletter(page = 1, search = "", status = "") {
  const response = await client.get("/admin/newsletter", {
    params: { page, search, status },
  });

  return response.data;
}
