<template>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">Ho Apartment</div>
            <nav class="menu">
                <RouterLink to="/dashboard">Dashboard</RouterLink>
                <RouterLink to="/tenants">Tenants</RouterLink>
                <RouterLink to="/units">Units</RouterLink>
                <RouterLink to="/leases">Leases</RouterLink>
                <RouterLink to="/invoices">Invoices & Rent</RouterLink>
                <RouterLink to="/maintenance">Maintenance</RouterLink>
                <RouterLink to="/notifications">Notifications</RouterLink>
            </nav>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <strong>{{ auth.user?.name }}</strong>
                    <span class="muted">{{ auth.user?.role }}</span>
                </div>
                <div class="top-actions">
                    <RouterLink class="btn btn-light" to="/notifications">
                        Alerts
                        <span v-if="auth.unreadNotifications" class="badge badge-danger">{{ auth.unreadNotifications }}</span>
                    </RouterLink>
                    <button class="btn" @click="onLogout">Logout</button>
                </div>
            </header>

            <section class="page-content">
                <slot />
            </section>
        </main>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useToast } from '../composables/useToast';

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();

async function onLogout() {
    await auth.logout();
    toast.info('Logged out.');
    router.push('/login');
}
</script>
