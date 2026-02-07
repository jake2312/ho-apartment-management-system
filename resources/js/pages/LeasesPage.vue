<template>
    <div>
        <div class="page-header">
            <h1>Leases</h1>
            <button v-if="canManage" class="btn" @click="showModal = true">Create Lease</button>
        </div>

        <div class="toolbar">
            <FormInput
                as="select"
                v-model="filters.status"
                :options="statusOptions"
                placeholder="All status"
                @update:modelValue="loadLeases"
            />
            <FormInput v-model="filters.q" placeholder="Search tenant/unit" @update:modelValue="loadLeases" />
        </div>

        <DataTable :columns="columns" :rows="leases" :loading="loading">
            <template #cell-tenant="{ row }">{{ row.tenant?.name }}</template>
            <template #cell-unit="{ row }">{{ row.unit?.building }} {{ row.unit?.unit_number }}</template>
            <template #cell-status="{ value }">
                <span class="badge" :class="value === 'active' ? 'badge-success' : 'badge-muted'">{{ value }}</span>
            </template>
            <template #cell-actions="{ row }">
                <button
                    v-if="canManage && row.status === 'active'"
                    class="btn btn-warning"
                    @click="moveOut(row)"
                >
                    Move Out
                </button>
            </template>
        </DataTable>

        <BaseModal v-model="showModal" title="Create Lease">
            <form class="form-grid" @submit.prevent="createLease">
                <FormInput as="select" label="Tenant" v-model="form.tenant_id" :options="tenantOptions" placeholder="Select tenant" />
                <FormInput as="select" label="Unit" v-model="form.unit_id" :options="unitOptions" placeholder="Select unit" />
                <FormInput label="Rent Amount" type="number" v-model="form.rent_amount" />
                <FormInput label="Due Day" type="number" v-model="form.due_day" />
                <FormInput label="Contract Months" type="number" v-model="form.contract_months" />
                <FormInput label="Move In Date" type="date" v-model="form.move_in_date" />
                <FormInput label="Start Date" type="date" v-model="form.start_date" />
                <FormInput label="End Date" type="date" v-model="form.end_date" />
                <FormInput label="Deposit" type="number" v-model="form.deposit" />
                <FormInput as="textarea" label="Notes" v-model="form.notes" />

                <button class="btn" :disabled="submitting">{{ submitting ? 'Saving...' : 'Save Lease' }}</button>
            </form>
        </BaseModal>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useAuthStore } from '../stores/auth';
import DataTable from '../components/DataTable.vue';
import FormInput from '../components/FormInput.vue';
import BaseModal from '../components/BaseModal.vue';
import api, { errorMessage } from '../services/api';
import { useToast } from '../composables/useToast';

const auth = useAuthStore();
const toast = useToast();

const loading = ref(false);
const submitting = ref(false);
const showModal = ref(false);
const leases = ref([]);
const tenants = ref([]);
const units = ref([]);

const filters = reactive({ status: '', q: '' });
const form = reactive({
    tenant_id: '',
    unit_id: '',
    rent_amount: '',
    due_day: '5',
    contract_months: '12',
    move_in_date: '',
    start_date: '',
    end_date: '',
    deposit: '0',
    notes: '',
});

const statusOptions = [
    { label: 'Active', value: 'active' },
    { label: 'Ended', value: 'ended' },
];

const columns = [
    { key: 'tenant', label: 'Tenant' },
    { key: 'unit', label: 'Unit' },
    { key: 'rent_amount', label: 'Rent' },
    { key: 'due_day', label: 'Due Day' },
    { key: 'status', label: 'Status' },
    { key: 'balance', label: 'Balance' },
    { key: 'actions', label: 'Actions' },
];

const canManage = computed(() => auth.user?.role === 'admin');

const tenantOptions = computed(() =>
    tenants.value.map((tenant) => ({
        label: tenant.name,
        value: String(tenant.id),
    }))
);

const unitOptions = computed(() =>
    units.value
        .filter((unit) => unit.status === 'vacant')
        .map((unit) => ({
            label: `${unit.building} ${unit.unit_number} (Rent: ${unit.monthly_rent})`,
            value: String(unit.id),
        }))
);

async function loadReferences() {
    const [tenantsRes, unitsRes] = await Promise.all([
        api.get('/api/tenants', { params: { per_page: 100 } }),
        api.get('/api/units', { params: { per_page: 100 } }),
    ]);

    tenants.value = tenantsRes.data.data.items;
    units.value = unitsRes.data.data.items;
}

async function loadLeases() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/leases', { params: filters });
        leases.value = data.data.items;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load leases.'));
    } finally {
        loading.value = false;
    }
}

async function createLease() {
    submitting.value = true;
    try {
        const payload = {
            ...form,
            tenant_id: Number(form.tenant_id),
            unit_id: Number(form.unit_id),
            rent_amount: Number(form.rent_amount),
            due_day: Number(form.due_day),
            contract_months: Number(form.contract_months),
            deposit: Number(form.deposit),
        };

        if (!form.end_date) {
            delete payload.end_date;
        }

        await api.post('/api/leases', payload);
        toast.success('Lease created.');
        showModal.value = false;
        await Promise.all([loadLeases(), loadReferences()]);
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to create lease.'));
    } finally {
        submitting.value = false;
    }
}

async function moveOut(lease) {
    const moveOutDate = prompt('Enter move-out date (YYYY-MM-DD):');
    if (!moveOutDate) {
        return;
    }

    try {
        await api.post(`/api/leases/${lease.id}/move-out`, { move_out_date: moveOutDate });
        toast.success('Lease ended.');
        await Promise.all([loadLeases(), loadReferences()]);
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to move out tenant.'));
    }
}

onMounted(async () => {
    await Promise.all([loadReferences(), loadLeases()]);
});
</script>
