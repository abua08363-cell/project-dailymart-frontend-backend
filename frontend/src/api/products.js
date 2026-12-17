import client from "./client";

export async function fetchProducts(page = 1) {
  try {
    // 'api/products' - GET
    const { data } = await client.get("/products", { params: { page } });

    return data;
  } catch (error) {
    const status = error.response?.status;

    throw new Error(
      status
        ? `Gagal memuat produk (HTTP ${status})`
        : "Tidak dapat terhubung ke server",
    );
  }
}

export async function createProduct(payload) {
  try {
    // 'api/products' - POST
    const { data } = await client.post("/products", payload);

    return data;
  } catch (error) {
    const status = error.response?.status;
    const err = new Error(
      status === 422
        ? "Periksa kembali data yang diisi"
        : status
          ? `Gagal menyimpan produk (HTTP ${status})`
          : "Tidak dapat terhubung ke server",
    );
    err.errors = error.response?.data?.errors ?? {};

    throw err;
  }
}

export async function deleteProduct(id) {
  try {
    await client.delete(`/products/${id}`);
  } catch (error) {
    const status = error.response?.status;

    throw new Error(
      status
        ? `Gagal menghapus produk (HTTP ${status})`
        : "Tidak dapat terhubung ke server",
    );
  }
}

export async function fetchProduct(id) {
  try {
    const { data } = await client.get(`/products/${id}`);

    return data.data;
  } catch (error) {
    const status = error.response?.status;

    throw new Error(
      status === 404
        ? "Produk tidak ditemukan"
        : status
          ? `Gagal memuat produk (HTTP ${status})`
          : "Tidak dapat terhubung ke server",
    );
  }
}

export async function updateProduct(id, payload) {
  try {
    // Laravel method spoofing: POST dengan _method=PUT.
    payload.append("_method", "PUT");

    const { data } = await client.post(`/products/${id}`, payload);

    return data;
  } catch (error) {
    const status = error.response?.status;
    const err = new Error(
      status === 422
        ? "Periksa kembali data yang diisi"
        : status
          ? `Gagal mengubah produk (HTTP ${status})`
          : "Tidak dapat terhubung ke server",
    );
    err.errors = error.response?.data?.errors ?? {};

    throw err;
  }
}
