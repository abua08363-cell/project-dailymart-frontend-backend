import client from "./client";

export async function fetchCustomers(page = 1, search = "") {
  const { data } = await client.get("/admin/customers", {
    params: { page, search },
  });

  return data;
}

export async function deleteCustomer(customerPhone) {
  const { data } = await client.delete("/admin/customers", {
    data: {
      customer_phone: customerPhone,
    },
  });

  return data;
}
