<template>
    <div>
        <div class="page-header">
            <h1>Tenants</h1>
            <button v-if="canManage" class="btn" @click="openCreate">Add Tenant</button>
        </div>

        <div class="toolbar">
            <FormInput v-model="filters.q" placeholder="Search tenant" @update:modelValue="loadTenants" />
            <FormInput
                as="select"
                v-model="filters.status"
                :options="statusOptions"
                placeholder="All status"
                @update:modelValue="loadTenants"
            />
        </div>

        <DataTable :columns="columns" :rows="rows" :loading="loading">
            <template #cell-status="{ value }">
                <span class="badge" :class="value === 'active' ? 'badge-success' : 'badge-muted'">{{ value }}</span>
            </template>
            <template #cell-active_unit="{ value }">
                <span>{{ value || '-' }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="inline-actions">
                    <RouterLink class="btn btn-light" :to="`/tenants/${row.id}`">View</RouterLink>
                    <button v-if="canManage" class="btn btn-danger" @click="removeTenant(row)">Delete</button>
                </div>
            </template>
        </DataTable>

        <BaseModal v-model="showModal" title="Create Tenant">
            <form class="form-grid" @submit.prevent="createTenant">
                <FormInput v-model="form.name" label="Name" />
                <FormInput v-model="form.phone" label="Phone" />
                <FormInput v-model="form.email" label="Email" type="email" />
                <FormInput v-model="form.address" label="Address" />
                <FormInput v-model="form.emergency_contact" label="Emergency Contact" />
                <FormInput
                    as="select"
                    label="Status"
                    v-model="form.status"
                    :options="statusOptions"
                    placeholder="Select status"
                />
                <FormInput as="textarea" label="Notes" v-model="form.notes" />

                <div class="form-group">
                    <label class="form-label">ID Document</label>
                    <input type="file" class="form-control" @change="onFileChange($event, 'id_document')" />
                </div>

                <div class="form-group">
                    <label class="form-label">Contract PDF</label>
                    <input type="file" class="form-control" @change="onFileChange($event, 'contract_document')" />
                </div>

                <button class="btn" :disabled="submitting">{{ submitting ? 'Saving...' : 'Save Tenant' }}</button>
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
const tenants = ref([]);

const filters = reactive({ q: '', status: '' });
const form = reactive({
    name: '',
    phone: '',
    email: '',
    address: '',
    emergency_contact: '',
    status: 'active',
    notes: '',
    id_document: null,
    contract_document: null,
});

const statusOptions = [
    { label: 'Active', value: 'active' },
    { label: 'Moved Out', value: 'moved_out' },
];

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'phone', label: 'Phone' },
    { key: 'email', label: 'Email' },
    { key: 'status', label: 'Status' },
    { key: 'active_unit', label: 'Current Unit' },
    { key: 'actions', label: 'Actions' },
];

const canManage = computed(() => auth.user?.role === 'admin');

const rows = computed(() =>
    tenants.value.map((tenant) => ({
        ...tenant,
        active_unit: tenant.active_lease?.unit
            ? `${tenant.active_lease.unit.building} ${tenant.active_lease.unit.unit_number}`
            : null,
    }))
);

async function loadTenants() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/tenants', { params: filters });
        tenants.value = data.data.items;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load tenants.'));
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    Object.assign(form, {
        name: '',
        phone: '',
        email: '',
        address: '',
        emergency_contact: '',
        status: 'active',
        notes: '',
        id_document: null,
        contract_document: null,
    });

    showModal.value = true;
}

function onFileChange(event, key) {
    form[key] = event.target.files?.[0] || null;
}

async function createTenant() {
    submitting.value = true;

    try {
        const payload = new FormData();
        Object.keys(form).forEach((key) => {
            if (form[key] !== null && form[key] !== '') {
                payload.append(key, form[key]);
            }
        });

        await api.post('/api/tenants', payload);
        toast.success('Tenant created.');
        showModal.value = false;
        await loadTenants();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to create tenant.'));
    } finally {
        submitting.value = false;
    }
}

async function removeTenant(tenant) {
    if (!confirm(`Delete tenant ${tenant.name}?`)) {
        return;
    }

    try {
        await api.delete(`/api/tenants/${tenant.id}`);
        toast.success('Tenant deleted.');
        await loadTenants();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to delete tenant.'));
    }
}

onMounted(loadTenants);
</script>
