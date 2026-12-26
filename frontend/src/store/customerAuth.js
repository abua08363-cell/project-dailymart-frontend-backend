import { defineStore } from "pinia";
import customerClient from "../api/customerClient";

export const useCustomerAuth = defineStore("customerAuth", {
  state: () => ({
    user: null,
    token: localStorage.getItem("customer_token"),
  }),

  getters: {
    isLoggedIn: (state) => Boolean(state.token),
  },

  actions: {
    async login(form) {
      const { data } = await customerClient.post("/customer/login", form);

      this.token = data.token;
      this.user = data.user?.data ?? data.user;
      localStorage.setItem("customer_token", data.token);
    },

    async register(form) {
      const { data } = await customerClient.post("/customer/register", form);

      this.token = data.token;
      this.user = data.user?.data ?? data.user;
      localStorage.setItem("customer_token", data.token);
    },

    async fetchUser() {
      const { data } = await customerClient.get("/customer/me");
      this.user = data.data ?? data;
    },

    async logout() {
      try {
        await customerClient.post("/customer/logout");
      } finally {
        this.clearSession();
      }
    },

    clearSession() {
      this.user = null;
      this.token = null;
      localStorage.removeItem("customer_token");
    },
  },
});
