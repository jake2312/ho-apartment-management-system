<template>
    <div>
        <div class="page-header">
            <h1>Units / Rooms</h1>
            <button v-if="canManage" class="btn" @click="openModal()">Add Unit</button>
        </div>

        <div class="toolbar">
            <FormInput v-model="filters.q" placeholder="Search unit" @update:modelValue="loadUnits" />
            <FormInput
                as="select"
                v-model="filters.status"
                :options="statusOptions"
                placeholder="All status"
                @update:modelValue="loadUnits"
            />
        </div>

        <DataTable :columns="columns" :rows="units" :loading="loading">
            <template #cell-status="{ value }">
                <span class="badge" :class="value === 'occupied' ? 'badge-warning' : 'badge-success'">{{ value }}</span>
            </template>
            <template #cell-tenant="{ row }">
                <span>{{ row.active_lease?.tenant?.name || '-' }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="inline-actions" v-if="canManage">
                    <button class="btn btn-light" @click="openModal(row)">Edit</button>
                    <button class="btn btn-danger" @click="removeUnit(row)">Delete</button>
                </div>
            </template>
        </DataTable>

        <BaseModal v-model="showModal" :title="form.id ? 'Edit Unit' : 'Create Unit'">
            <form class="form-grid" @submit.prevent="saveUnit">
                <FormInput label="Building" v-model="form.building" />
                <FormInput label="Floor" v-model="form.floor" />
                <FormInput label="Unit Number" v-model="form.unit_number" />
                <FormInput label="Monthly Rent" type="number" v-model="form.monthly_rent" />
                <FormInput
                    as="select"
                    label="Status"
                    v-model="form.status"
                    :options="statusOptions"
                    placeholder="Select status"
                />
                <FormInput as="textarea" label="Notes" v-model="form.notes" />

                <button class="btn" :disabled="submitting">{{ submitting ? 'Saving...' : 'Save' }}</button>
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
const showModal = ref(false);
const submitting = ref(false);
const units = ref([]);

const filters = reactive({ q: '', status: '' });
const form = reactive({
    id: null,
    building: '',
    floor: '',
    unit_number: '',
    monthly_rent: '',
    status: 'vacant',
    notes: '',
});

const statusOptions = [
    { label: 'Vacant', value: 'vacant' },
    { label: 'Occupied', value: 'occupied' },
];

const columns = [
    { key: 'building', label: 'Building' },
    { key: 'floor', label: 'Floor' },
    { key: 'unit_number', label: 'Unit' },
    { key: 'monthly_rent', label: 'Monthly Rent' },
    { key: 'status', label: 'Status' },
    { key: 'tenant', label: 'Tenant' },
    { key: 'actions', label: 'Actions' },
];

const canManage = computed(() => auth.user?.role === 'admin');

async function loadUnits() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/units', { params: filters });
        units.value = data.data.items;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load units.'));
    } finally {
        loading.value = false;
    }
}

function openModal(unit = null) {
    if (unit) {
        Object.assign(form, unit);
    } else {
        Object.assign(form, {
            id: null,
            building: '',
            floor: '',
            unit_number: '',
            monthly_rent: '',
            status: 'vacant',
            notes: '',
        });
    }

    showModal.value = true;
}

async function saveUnit() {
    submitting.value = true;
    try {
        const payload = {
            building: form.building,
            floor: form.floor,
            unit_number: form.unit_number,
            monthly_rent: form.monthly_rent,
            status: form.status,
            notes: form.notes,
        };

        if (form.id) {
            await api.put(`/api/units/${form.id}`, payload);
            toast.success('Unit updated.');
        } else {
            await api.post('/api/units', payload);
            toast.success('Unit created.');
        }

        showModal.value = false;
        await loadUnits();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to save unit.'));
    } finally {
        submitting.value = false;
    }
}

async function removeUnit(unit) {
    if (!confirm(`Delete unit ${unit.unit_number}?`)) {
        return;
    }

    try {
        await api.delete(`/api/units/${unit.id}`);
        toast.success('Unit deleted.');
        await loadUnits();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to delete unit.'));
    }
}

onMounted(loadUnits);
</script>
