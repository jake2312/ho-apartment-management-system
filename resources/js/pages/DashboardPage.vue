<template>
    <div>
        <div class="page-header">
            <h1>Dashboard</h1>
            <div class="inline-actions">
                <FormInput
                    as="select"
                    :options="rangeOptions"
                    v-model="days"
                    @update:modelValue="loadDashboard"
                />
            </div>
        </div>

        <div class="card-grid">
            <div class="metric-card" v-for="(value, key) in cards" :key="key">
                <p class="muted metric-label">{{ labels[key] || key }}</p>
                <h2>{{ value }}</h2>
            </div>
        </div>

        <section class="panel">
            <h3>Overdue Tenants</h3>
            <DataTable :columns="overdueColumns" :rows="overdueRows" :loading="loading" />
        </section>

        <section class="panel">
            <h3>Upcoming Dues</h3>
            <DataTable :columns="upcomingColumns" :rows="upcomingRows" :loading="loading" />
        </section>

        <section class="panel">
            <h3>Pending Maintenance</h3>
            <DataTable :columns="maintenanceColumns" :rows="maintenanceRows" :loading="loading">
                <template #cell-actions="{ row }">
                    <RouterLink :to="`/maintenance/${row.id}`" class="btn btn-light">Open</RouterLink>
                </template>
            </DataTable>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import DataTable from '../components/DataTable.vue';
import FormInput from '../components/FormInput.vue';
import api, { errorMessage } from '../services/api';
import { useToast } from '../composables/useToast';

const toast = useToast();
const loading = ref(false);
const days = ref('7');
const dashboard = ref({
    cards: {},
    overdue: [],
    upcoming: [],
    maintenance_pending: [],
});

const labels = {
    active_leases: 'Active Leases',
    overdue_tenants: 'Overdue Tenants',
    upcoming_dues: 'Upcoming Dues',
    collected_this_month: 'Collected This Month',
    pending_maintenance: 'Pending Maintenance',
};

const rangeOptions = [
    { label: 'Next 7 days', value: '7' },
    { label: 'Next 15 days', value: '15' },
    { label: 'Next 30 days', value: '30' },
];

const overdueColumns = [
    { key: 'tenant', label: 'Tenant' },
    { key: 'unit', label: 'Unit' },
    { key: 'overdue_amount', label: 'Overdue Amount' },
    { key: 'oldest_due_date', label: 'Oldest Due Date' },
];

const upcomingColumns = [
    { key: 'tenant', label: 'Tenant' },
    { key: 'unit', label: 'Unit' },
    { key: 'amount', label: 'Amount' },
    { key: 'due_date', label: 'Due Date' },
    { key: 'status', label: 'Status' },
];

const maintenanceColumns = [
    { key: 'category', label: 'Category' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'assigned_to', label: 'Assigned To' },
    { key: 'actions', label: 'Actions' },
];

const cards = computed(() => dashboard.value.cards || {});

const overdueRows = computed(() =>
    (dashboard.value.overdue || []).map((row) => ({
        tenant: row.tenant?.name,
        unit: row.unit?.label,
        overdue_amount: row.overdue_amount,
        oldest_due_date: row.oldest_due_date,
    }))
);

const upcomingRows = computed(() =>
    (dashboard.value.upcoming || []).map((row) => ({
        tenant: row.tenant?.name,
        unit: row.unit?.label,
        amount: row.amount,
        due_date: row.due_date,
        status: row.status,
    }))
);

const maintenanceRows = computed(() => dashboard.value.maintenance_pending || []);

async function loadDashboard() {
    loading.value = true;

    try {
        const { data } = await api.get('/api/dashboard', {
            params: { days: Number(days.value) },
        });
        dashboard.value = data.data;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load dashboard.'));
    } finally {
        loading.value = false;
    }
}

onMounted(loadDashboard);
</script>
