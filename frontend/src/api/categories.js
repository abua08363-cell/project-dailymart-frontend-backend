import client from "./client";

export async function fetchCategories() {
  const { data } = await client.get("/categories");
  return data.data ?? [];
}

export async function fetchCategory(id) {
  const { data } = await client.get(`/categories/${id}`);
  return data.data;
}

export async function createCategory(payload) {
  try {
    const { data } = await client.post("/categories", payload);
    return data;
  } catch (error) {
    const err = new Error(
      error.response?.status === 422
        ? "Periksa kembali data kategori."
        : `Gagal menyimpan kategori${error.response?.status ? ` (HTTP ${error.response.status})` : ""}.`,
    );
    err.errors = error.response?.data?.errors ?? {};
    throw err;
  }
}

export async function updateCategory(id, payload) {
  try {
    payload.append("_method", "PUT");
    const { data } = await client.post(`/categories/${id}`, payload);
    return data;
  } catch (error) {
    const err = new Error(
      error.response?.status === 422
        ? "Periksa kembali data kategori."
        : `Gagal mengubah kategori${error.response?.status ? ` (HTTP ${error.response.status})` : ""}.`,
    );
    err.errors = error.response?.data?.errors ?? {};
    throw err;
  }
}

export async function deleteCategory(id) {
  try {
    await client.delete(`/categories/${id}`);
  } catch (error) {
    const err = new Error(
      error.response?.data?.message ??
        `Gagal menghapus kategori${error.response?.status ? ` (HTTP ${error.response.status})` : ""}.`,
    );
    throw err;
  }
}
