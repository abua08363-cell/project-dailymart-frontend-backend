import client from "./client";

export async function fetchEmployees(page = 1) {
  const { data } = await client.get("/admin/employees", {
    params: { page },
  });
  return data;
}

export async function fetchEmployee(id) {
  const { data } = await client.get(`/admin/employees/${id}`);
  return data.data;
}

export async function createEmployee(payload) {
  const { data } = await client.post("/admin/employees", payload);
  return data;
}

export async function updateEmployee(id, payload) {
  const { data } = await client.post(
    `/admin/employees/${id}`,
    payload,
  );
  return data;
}

export async function deleteEmployee(id) {
  const { data } = await client.delete(`/admin/employees/${id}`);
  return data;
}
