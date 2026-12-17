import { ref, watch } from "vue";

function readTheme(key) {
  try {
    return localStorage.getItem(key) === "dark";
  } catch {
    return false;
  }
}

export const adminDark = ref(
  readTheme("daily-mart-admin-theme"),
);

export const customerDark = ref(
  readTheme("daily-mart-customer-theme"),
);

watch(adminDark, (value) => {
  try {
    localStorage.setItem(
      "daily-mart-admin-theme",
      value ? "dark" : "light",
    );
  } catch {}
});

watch(customerDark, (value) => {
  try {
    localStorage.setItem(
      "daily-mart-customer-theme",
      value ? "dark" : "light",
    );
  } catch {}
});

export function toggleAdminTheme() {
  adminDark.value = !adminDark.value;
}

export function toggleCustomerTheme() {
  customerDark.value = !customerDark.value;
}
