<template>
    <div>
        <div class="page-header">
            <h1>Tenant Profile</h1>
            <RouterLink class="btn btn-light" to="/tenants">Back</RouterLink>
        </div>

        <section class="panel" v-if="tenant">
            <h3>{{ tenant.name }}</h3>
            <p class="muted">{{ tenant.email || '-' }} | {{ tenant.phone || '-' }}</p>
            <p>{{ tenant.address || '-' }}</p>
            <div class="inline-actions">
                <span class="badge" :class="tenant.status === 'active' ? 'badge-success' : 'badge-muted'">{{ tenant.status }}</span>
                <span class="badge badge-light">Emergency: {{ tenant.emergency_contact || '-' }}</span>
            </div>
        </section>

        <section class="panel" v-if="summary">
            <h3>Balances</h3>
            <div class="card-grid card-grid-3">
                <div class="metric-card">
                    <p class="muted">Total Charges</p>
                    <h2>{{ summary.total_charges }}</h2>
                </div>
                <div class="metric-card">
                    <p class="muted">Total Payments</p>
                    <h2>{{ summary.total_payments }}</h2>
                </div>
                <div class="metric-card">
                    <p class="muted">Current Balance</p>
                    <h2>{{ summary.balance }}</h2>
                </div>
            </div>
        </section>

        <section class="panel">
            <h3>Rent History</h3>
            <DataTable :columns="historyColumns" :rows="rentHistory" :loading="loading" />
        </section>

        <section class="panel">
            <h3>Maintenance Requests</h3>
            <DataTable :columns="maintenanceColumns" :rows="maintenanceRequests" :loading="loading">
                <template #cell-actions="{ row }">
                    <RouterLink class="btn btn-light" :to="`/maintenance/${row.id}`">Open</RouterLink>
                </template>
            </DataTable>
        </section>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import DataTable from '../components/DataTable.vue';
import api, { errorMessage } from '../services/api';
import { useToast } from '../composables/useToast';

const route = useRoute();
const toast = useToast();

const loading = ref(false);
const tenant = ref(null);
const summary = ref(null);
const rentHistory = ref([]);
const maintenanceRequests = ref([]);

const historyColumns = [
    { key: 'period_start', label: 'Period Start' },
    { key: 'due_date', label: 'Due Date' },
    { key: 'amount', label: 'Amount' },
    { key: 'paid_amount', label: 'Paid' },
    { key: 'balance', label: 'Balance' },
    { key: 'status', label: 'Status' },
];

const maintenanceColumns = [
    { key: 'category', label: 'Category' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions' },
];

async function loadTenant() {
    loading.value = true;
    try {
        const { data } = await api.get(`/api/tenants/${route.params.id}`);
        tenant.value = data.data.tenant;
        summary.value = data.data.summary;
        rentHistory.value = data.data.rent_history;
        maintenanceRequests.value = data.data.maintenance_requests;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load tenant profile.'));
    } finally {
        loading.value = false;
    }
}

onMounted(loadTenant);
</script>
