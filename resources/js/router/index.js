import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import LoginPage from '../pages/LoginPage.vue';
import DashboardPage from '../pages/DashboardPage.vue';
import TenantsPage from '../pages/TenantsPage.vue';
import TenantDetailPage from '../pages/TenantDetailPage.vue';
import UnitsPage from '../pages/UnitsPage.vue';
import LeasesPage from '../pages/LeasesPage.vue';
import InvoicesPage from '../pages/InvoicesPage.vue';
import MaintenanceListPage from '../pages/MaintenanceListPage.vue';
import MaintenanceDetailPage from '../pages/MaintenanceDetailPage.vue';
import NotificationsPage from '../pages/NotificationsPage.vue';

const routes = [
    { path: '/', redirect: '/dashboard' },
    { path: '/login', name: 'login', component: LoginPage, meta: { public: true } },
    { path: '/dashboard', name: 'dashboard', component: DashboardPage },
    { path: '/tenants', name: 'tenants', component: TenantsPage },
    { path: '/tenants/:id', name: 'tenant-detail', component: TenantDetailPage, props: true },
    { path: '/units', name: 'units', component: UnitsPage },
    { path: '/leases', name: 'leases', component: LeasesPage },
    { path: '/invoices', name: 'invoices', component: InvoicesPage },
    { path: '/maintenance', name: 'maintenance', component: MaintenanceListPage },
    { path: '/maintenance/:id', name: 'maintenance-detail', component: MaintenanceDetailPage, props: true },
    { path: '/notifications', name: 'notifications', component: NotificationsPage },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.initialized) {
        await auth.fetchUser();
    }

    if (!to.meta.public && !auth.isAuthenticated) {
        return { name: 'login' };
    }

    if (to.meta.public && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    return true;
});

export default router;
