<template>
    <div>
        <div class="page-header">
            <h1>Maintenance Requests</h1>
            <button class="btn" @click="showModal = true">New Request</button>
        </div>

        <div class="toolbar">
            <FormInput as="select" v-model="filters.status" :options="statusOptions" placeholder="All status" @update:modelValue="loadRequests" />
            <FormInput as="select" v-model="filters.priority" :options="priorityOptions" placeholder="All priority" @update:modelValue="loadRequests" />
            <FormInput v-model="filters.q" placeholder="Search" @update:modelValue="loadRequests" />
        </div>

        <DataTable :columns="columns" :rows="requests" :loading="loading">
            <template #cell-unit="{ row }">{{ row.unit?.building }} {{ row.unit?.unit_number }}</template>
            <template #cell-tenant="{ row }">{{ row.tenant?.name || '-' }}</template>
            <template #cell-status="{ value }">
                <span class="badge" :class="statusClass(value)">{{ value }}</span>
            </template>
            <template #cell-actions="{ row }">
                <RouterLink class="btn btn-light" :to="`/maintenance/${row.id}`">Open</RouterLink>
            </template>
        </DataTable>

        <BaseModal v-model="showModal" title="Create Maintenance Request">
            <form class="form-grid" @submit.prevent="createRequest">
                <FormInput
                    v-if="showTenantSelect"
                    as="select"
                    label="Tenant"
                    v-model="form.tenant_id"
                    :options="tenantOptions"
                    placeholder="Select tenant"
                />
                <FormInput
                    v-if="showTenantSelect"
                    as="select"
                    label="Unit"
                    v-model="form.unit_id"
                    :options="unitOptions"
                    placeholder="Select unit"
                />
                <FormInput label="Category" v-model="form.category" />
                <FormInput as="textarea" label="Description" v-model="form.description" />
                <FormInput as="select" label="Priority" v-model="form.priority" :options="priorityOptions" />
                <FormInput label="Preferred Schedule" type="datetime-local" v-model="form.preferred_schedule" />
                <FormInput
                    v-if="showTenantSelect"
                    label="Assigned To"
                    v-model="form.assigned_to"
                    placeholder="Staff name"
                />

                <div class="form-group">
                    <label class="form-label">Images (optional)</label>
                    <input type="file" multiple class="form-control" @change="onImagesChange" />
                </div>

                <button class="btn" :disabled="submitting">{{ submitting ? 'Saving...' : 'Save Request' }}</button>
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
const requests = ref([]);
const tenants = ref([]);
const units = ref([]);

const filters = reactive({ status: '', priority: '', q: '' });
const form = reactive({
    tenant_id: '',
    unit_id: '',
    category: '',
    description: '',
    priority: 'medium',
    preferred_schedule: '',
    assigned_to: '',
    images: [],
});

const columns = [
    { key: 'category', label: 'Category' },
    { key: 'tenant', label: 'Tenant' },
    { key: 'unit', label: 'Unit' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'assigned_to', label: 'Assigned To' },
    { key: 'actions', label: 'Actions' },
];

const statusOptions = [
    { label: 'Pending', value: 'pending' },
    { label: 'In Progress', value: 'in_progress' },
    { label: 'Completed', value: 'completed' },
    { label: 'Cancelled', value: 'cancelled' },
];

const priorityOptions = [
    { label: 'Low', value: 'low' },
    { label: 'Medium', value: 'medium' },
    { label: 'High', value: 'high' },
    { label: 'Urgent', value: 'urgent' },
];

const showTenantSelect = computed(() => auth.user?.role !== 'tenant');

const tenantOptions = computed(() =>
    tenants.value.map((tenant) => ({
        label: tenant.name,
        value: String(tenant.id),
    }))
);

const unitOptions = computed(() =>
    units.value.map((unit) => ({
        label: `${unit.building} ${unit.unit_number}`,
        value: String(unit.id),
    }))
);

function statusClass(status) {
    if (status === 'completed') return 'badge-success';
    if (status === 'in_progress') return 'badge-warning';
    if (status === 'cancelled') return 'badge-muted';
    return 'badge-danger';
}

async function loadReferences() {
    if (!showTenantSelect.value) {
        return;
    }

    const [tenantsRes, unitsRes] = await Promise.all([
        api.get('/api/tenants', { params: { per_page: 100 } }),
        api.get('/api/units', { params: { per_page: 100 } }),
    ]);

    tenants.value = tenantsRes.data.data.items;
    units.value = unitsRes.data.data.items;
}

async function loadRequests() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/maintenance-requests', { params: filters });
        requests.value = data.data.items;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load maintenance requests.'));
    } finally {
        loading.value = false;
    }
}

function onImagesChange(event) {
    form.images = Array.from(event.target.files || []);
}

async function createRequest() {
    submitting.value = true;
    try {
        const payload = new FormData();
        if (form.tenant_id) payload.append('tenant_id', form.tenant_id);
        if (form.unit_id) payload.append('unit_id', form.unit_id);
        if (form.assigned_to) payload.append('assigned_to', form.assigned_to);
        if (form.preferred_schedule) payload.append('preferred_schedule', form.preferred_schedule);

        payload.append('category', form.category);
        payload.append('description', form.description);
        payload.append('priority', form.priority);

        form.images.forEach((file) => payload.append('images[]', file));

        await api.post('/api/maintenance-requests', payload);
        toast.success('Maintenance request created.');
        showModal.value = false;
        Object.assign(form, {
            tenant_id: '',
            unit_id: '',
            category: '',
            description: '',
            priority: 'medium',
            preferred_schedule: '',
            assigned_to: '',
            images: [],
        });

        await loadRequests();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to create maintenance request.'));
    } finally {
        submitting.value = false;
    }
}

onMounted(async () => {
    await Promise.all([loadReferences(), loadRequests()]);
});
</script>
