import { createRouter, createWebHistory } from "vue-router";
import { useAuth } from "../store/auth";
import { useCustomerAuth } from "../store/customerAuth";

import LandingPage from "../views/customer/LandingPage.vue";
import CustomerTransactionsPage from "../views/customer/transactions/CustomerTransactionsPage.vue";
import CustomerServicePage from "../views/customer/CustomerServicePage.vue";
import Login from "../views/admin/Login.vue";
import DashboardView from "../views/admin/dashboard/DashboardView.vue";
import OrdersList from "../views/admin/orders/orderslist.vue";
import OrderDetail from "../views/admin/orders/detail.vue";
import ProductListView from "../views/admin/products/ProductListView.vue";
import ProductCreateView from "../views/admin/products/ProductCreateView.vue";
import ProductEditView from "../views/admin/products/ProductEditView.vue";
import CategoryListView from "../views/admin/categories/CategoryListView.vue";
import CategoryFormView from "../views/admin/categories/CategoryFormView.vue";
import PaymentSettingsView from "../views/admin/settings/PaymentSettingsView.vue";
import CustomersListView from "../views/admin/customers/CustomersListView.vue";
import EmployeesListView from "../views/admin/employees/EmployeesListView.vue";
import EmployeeFormView from "../views/admin/employees/EmployeeFormView.vue";
import ProfileView from "../views/admin/profile/ProfileView.vue";
import SalesReportView from "../views/admin/reports/SalesReportView.vue";
import AdminUsersListView from "../views/admin/users/AdminUsersListView.vue";
import AdminUserFormView from "../views/admin/users/AdminUserFormView.vue";
import ReviewsListView from "../views/admin/reviews/ReviewsListView.vue";
import NewsletterListView from "../views/admin/newsletter/NewsletterListView.vue";
import CustomerLogin from "../views/customer/auth/CustomerLogin.vue";
import CustomerRegister from "../views/customer/auth/CustomerRegister.vue";
import CustomerAccount from "../views/customer/auth/CustomerAccount.vue";
import CustomerFavorites from "../views/customer/auth/CustomerFavorites.vue";

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: "/",
      name: "home",
      component: LandingPage,
    },
    {
      path: "/akun/login",
      name: "customer.login",
      component: CustomerLogin,
      meta: { customerGuestOnly: true },
    },
    {
      path: "/akun/daftar",
      name: "customer.register",
      component: CustomerRegister,
      meta: { customerGuestOnly: true },
    },
    {
      path: "/akun",
      name: "customer.account",
      component: CustomerAccount,
      meta: { requiresCustomerAuth: true },
    },
    {
      path: "/favorit",
      name: "customer.favorites",
      component: CustomerFavorites,
      meta: { requiresCustomerAuth: true },
    },
    {
      path: "/transaksi",
      name: "customer.transactions",
      component: CustomerTransactionsPage,
    },
    {
      path: "/bantuan/:slug",
      name: "customer.help",
      component: CustomerServicePage,
    },
    {
      path: "/admin/login",
      name: "login",
      component: Login,
      meta: { guestOnly: true },
    },
    {
      path: "/admin/dashboard",
      name: "dashboard",
      component: DashboardView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/users",
      name: "admin.users.index",
      component: AdminUsersListView,
      meta: { requiresAuth: true, ownerOnly: true },
    },
    {
      path: "/admin/users/create",
      name: "admin.users.create",
      component: AdminUserFormView,
      meta: { requiresAuth: true, ownerOnly: true },
    },
    {
      path: "/admin/users/:id/edit",
      name: "admin.users.edit",
      component: AdminUserFormView,
      meta: { requiresAuth: true, ownerOnly: true },
    },
    {
      path: "/admin/orders",
      name: "orders.index",
      component: OrdersList,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/reviews",
      name: "admin.reviews",
      component: ReviewsListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/newsletter",
      name: "admin.newsletter",
      component: NewsletterListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/orders/:id",
      name: "orders.detail",
      component: OrderDetail,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/settings/payment",
      name: "admin.payment-settings",
      component: PaymentSettingsView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/customers",
      name: "customers.index",
      component: CustomersListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/employees",
      name: "employees.index",
      component: EmployeesListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/employees/create",
      name: "employees.create",
      component: EmployeeFormView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/employees/:id/edit",
      name: "employees.edit",
      component: EmployeeFormView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/reports/sales",
      name: "admin.reports.sales",
      component: SalesReportView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/profile",
      name: "admin.profile",
      component: ProfileView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/products",
      name: "products.index",
      component: ProductListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/products/create",
      name: "products.create",
      component: ProductCreateView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/products/:id/edit",
      name: "products.edit",
      component: ProductEditView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/categories",
      name: "categories.index",
      component: CategoryListView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/categories/create",
      name: "categories.create",
      component: CategoryFormView,
      meta: { requiresAuth: true },
    },
    {
      path: "/admin/categories/:id/edit",
      name: "categories.edit",
      component: CategoryFormView,
      meta: { requiresAuth: true },
    },
  ],
});

router.beforeEach(async (to) => {
  const auth = useAuth();
  const customerAuth = useCustomerAuth();

  // Area admin memakai token admin saja.
  if (to.meta.requiresAuth || to.meta.guestOnly || to.path.startsWith("/admin")) {
    if (to.meta.requiresAuth && !auth.isLoggedIn) {
      return { name: "login", query: { redirect: to.fullPath } };
    }

    if (auth.isLoggedIn && !auth.user) {
      try {
        await auth.fetchUser();
      } catch {
        auth.clearSession();
        if (to.meta.requiresAuth) return { name: "login" };
      }
    }

    if (to.meta.ownerOnly && auth.user?.role !== "owner") {
      return { name: "dashboard" };
    }

    if (to.meta.guestOnly && auth.isLoggedIn) {
      return { name: "dashboard" };
    }
  }

  // Area customer memakai token customer yang terpisah.
  if (to.meta.requiresCustomerAuth && !customerAuth.isLoggedIn) {
    return { name: "customer.login", query: { redirect: to.fullPath } };
  }

  if (to.meta.requiresCustomerAuth && customerAuth.isLoggedIn && !customerAuth.user) {
    try {
      await customerAuth.fetchUser();
    } catch {
      customerAuth.clearSession();
      return { name: "customer.login" };
    }
  }

  if (to.meta.customerGuestOnly && customerAuth.isLoggedIn) {
    return { name: "customer.account" };
  }
});

export default router;
