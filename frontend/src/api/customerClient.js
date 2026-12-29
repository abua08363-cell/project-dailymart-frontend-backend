import axios from "axios";

const customerClient = axios.create({
  baseURL: `${import.meta.env.VITE_API_BASE_URL || `http://${window.location.hostname}:8000`}/api`,
  headers: { Accept: "application/json" },
});

customerClient.interceptors.request.use((config) => {
  const token = localStorage.getItem("customer_token");

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

export default customerClient;
