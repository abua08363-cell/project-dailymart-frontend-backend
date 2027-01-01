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

customerClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem("customer_token");
    }

    return Promise.reject(error);
  },
);

export default customerClient;
