import client from "./client";

export async function fetchDashboardSummary() {
  const response = await client.get("/admin/dashboard");
  return response.data;
}
