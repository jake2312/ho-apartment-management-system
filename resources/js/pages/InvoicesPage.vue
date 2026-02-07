<template>
    <div>
        <div class="page-header">
            <h1>Invoices / Rent Tracking</h1>
            <div class="inline-actions" v-if="canManage">
                <button class="btn btn-light" @click="generateMonthly">Generate This Month</button>
            </div>
        </div>

        <div class="toolbar">
            <FormInput label="Month" type="month" v-model="filters.month" @update:modelValue="loadInvoices" />
            <FormInput
                as="select"
                label="Status"
                v-model="filters.status"
                :options="statusOptions"
                placeholder="All status"
                @update:modelValue="loadInvoices"
            />
            <FormInput v-model="filters.q" placeholder="Search tenant/unit" @update:modelValue="loadInvoices" />
        </div>

        <DataTable :columns="columns" :rows="invoices" :loading="loading">
            <template #cell-tenant="{ row }">{{ row.tenant?.name }}</template>
            <template #cell-unit="{ row }">{{ row.unit?.building }} {{ row.unit?.unit_number }}</template>
            <template #cell-status="{ value }">
                <span class="badge" :class="statusClass(value)">{{ value }}</span>
            </template>
            <template #cell-actions="{ row }">
                <div class="inline-actions">
                    <button v-if="canManage" class="btn btn-light" @click="openPayment(row)">Record Payment</button>
                    <button v-if="canManage" class="btn btn-warning" @click="markPaid(row)">Mark Paid</button>
                </div>
            </template>
        </DataTable>

        <BaseModal v-model="showPaymentModal" title="Record Payment">
            <form class="form-grid" @submit.prevent="savePayment">
                <p><strong>{{ selectedInvoice?.tenant?.name }}</strong> - {{ selectedInvoice?.unit?.building }} {{ selectedInvoice?.unit?.unit_number }}</p>
                <FormInput label="Amount" type="number" v-model="paymentForm.amount" />
                <FormInput label="Date Paid" type="datetime-local" v-model="paymentForm.paid_at" />
                <FormInput as="select" label="Method" v-model="paymentForm.method" :options="methodOptions" />
                <FormInput label="Reference Number" v-model="paymentForm.reference_number" />
                <FormInput as="textarea" label="Notes" v-model="paymentForm.notes" />

                <div class="form-group">
                    <label class="form-label">Proof (optional)</label>
                    <input type="file" class="form-control" @change="onProofChange" />
                </div>

                <button class="btn" :disabled="submitting">{{ submitting ? 'Saving...' : 'Save Payment' }}</button>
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
const invoices = ref([]);
const showPaymentModal = ref(false);
const selectedInvoice = ref(null);

const filters = reactive({
    month: new Date().toISOString().slice(0, 7),
    status: '',
    q: '',
});

const paymentForm = reactive({
    amount: '',
    paid_at: '',
    method: 'cash',
    reference_number: '',
    notes: '',
    proof: null,
});

const columns = [
    { key: 'tenant', label: 'Tenant' },
    { key: 'unit', label: 'Unit' },
    { key: 'amount', label: 'Amount' },
    { key: 'paid_amount', label: 'Paid' },
    { key: 'balance', label: 'Balance' },
    { key: 'due_date', label: 'Due Date' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions' },
];

const statusOptions = [
    { label: 'Unpaid', value: 'unpaid' },
    { label: 'Partial', value: 'partial' },
    { label: 'Paid', value: 'paid' },
    { label: 'Overdue', value: 'overdue' },
];

const methodOptions = [
    { label: 'Cash', value: 'cash' },
    { label: 'GCash', value: 'gcash' },
    { label: 'Bank', value: 'bank' },
];

const canManage = computed(() => auth.user?.role === 'admin');

function statusClass(status) {
    if (status === 'paid') return 'badge-success';
    if (status === 'partial') return 'badge-warning';
    if (status === 'overdue') return 'badge-danger';
    return 'badge-muted';
}

async function loadInvoices() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/invoices', { params: filters });
        invoices.value = data.data.items;
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load invoices.'));
    } finally {
        loading.value = false;
    }
}

async function generateMonthly() {
    try {
        await api.post('/api/invoices/generate-monthly', { month: filters.month });
        toast.success('Monthly invoices generated.');
        await loadInvoices();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to generate invoices.'));
    }
}

function openPayment(invoice) {
    selectedInvoice.value = invoice;
    paymentForm.amount = invoice.balance || invoice.amount;
    paymentForm.paid_at = new Date().toISOString().slice(0, 16);
    paymentForm.method = 'cash';
    paymentForm.reference_number = '';
    paymentForm.notes = '';
    paymentForm.proof = null;
    showPaymentModal.value = true;
}

function onProofChange(event) {
    paymentForm.proof = event.target.files?.[0] || null;
}

async function savePayment() {
    if (!selectedInvoice.value) {
        return;
    }

    submitting.value = true;
    try {
        const payload = new FormData();
        payload.append('lease_id', selectedInvoice.value.lease_id);
        payload.append('invoice_id', selectedInvoice.value.id);
        payload.append('tenant_id', selectedInvoice.value.tenant_id);
        payload.append('amount', paymentForm.amount);
        payload.append('paid_at', paymentForm.paid_at);
        payload.append('method', paymentForm.method);

        if (paymentForm.reference_number) payload.append('reference_number', paymentForm.reference_number);
        if (paymentForm.notes) payload.append('notes', paymentForm.notes);
        if (paymentForm.proof) payload.append('proof', paymentForm.proof);

        await api.post('/api/payments', payload);

        toast.success('Payment recorded.');
        showPaymentModal.value = false;
        await loadInvoices();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to record payment.'));
    } finally {
        submitting.value = false;
    }
}

async function markPaid(invoice) {
    try {
        await api.post(`/api/invoices/${invoice.id}/mark-paid`, { force: true });
        toast.success('Invoice marked paid.');
        await loadInvoices();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to mark invoice as paid.'));
    }
}

onMounted(loadInvoices);
</script>
