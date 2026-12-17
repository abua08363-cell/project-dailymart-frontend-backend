import client from "./client";

export async function fetchSalesReport(params = {}) {
  const response = await client.get("/admin/reports/sales", { params });
  return response.data;
}
