import client from "./client";
import customerClient from "./customerClient";

export async function createOrder(orderData) {
  const response = await customerClient.post("/orders", orderData);
  return response.data;
}

export async function fetchOrders(page = 1) {
  const response = await client.get("/orders", {
    params: { page },
  });
  return response.data;
}

export async function fetchOrder(orderId) {
  const response = await client.get(`/orders/${orderId}`);
  return response.data;
}

export async function updateOrderStatus(orderId, statusData) {
  const response = await client.patch(
    `/orders/${orderId}/status`,
    statusData,
  );
  return response.data;
}

export async function lookupCustomerOrder(credentials) {
  const response = await client.post("/orders/lookup", credentials);
  return response.data;
}

export async function uploadCustomerPaymentProof(formData) {
  const response = await customerClient.post("/orders/payment-proof", formData);
  return response.data;
}


export async function fetchOrderPaymentProof(orderId) {
  const response = await client.get(`/orders/${orderId}/payment-proof`, {
    responseType: "blob",
  });

  return response.data;
}

export async function archiveOrder(orderId) {
  const response = await client.delete(`/orders/${orderId}`);
  return response.data;
}
