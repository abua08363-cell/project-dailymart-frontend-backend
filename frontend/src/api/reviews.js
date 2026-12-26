import client from "./client";

export async function fetchAdminReviews(page = 1, search = "", rating = "") {
  const response = await client.get("/admin/reviews", {
    params: { page, search, rating },
  });

  return response.data;
}
