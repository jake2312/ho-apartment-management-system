<template>
    <div>
        <div class="page-header">
            <h1>Notifications</h1>
            <button class="btn btn-light" @click="markAllRead">Mark All Read</button>
        </div>

        <section class="panel">
            <h3>In-App Notifications</h3>
            <DataTable :columns="notificationColumns" :rows="notifications" :loading="loadingNotifications">
                <template #cell-type="{ value }">
                    <span class="badge badge-light">{{ value }}</span>
                </template>
                <template #cell-read_at="{ value }">
                    {{ value || 'Unread' }}
                </template>
                <template #cell-actions="{ row }">
                    <button v-if="!row.read_at" class="btn btn-light" @click="markRead(row)">Mark Read</button>
                </template>
            </DataTable>
        </section>

        <section class="panel" v-if="isAdmin">
            <h3>Alert Logs</h3>
            <DataTable :columns="alertColumns" :rows="alertLogs" :loading="loadingAlerts">
                <template #cell-status="{ value }">
                    <span class="badge" :class="value === 'sent' ? 'badge-success' : 'badge-danger'">{{ value }}</span>
                </template>
            </DataTable>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import DataTable from '../components/DataTable.vue';
import api, { errorMessage } from '../services/api';
import { useToast } from '../composables/useToast';
import { useAuthStore } from '../stores/auth';

const toast = useToast();
const auth = useAuthStore();

const notifications = ref([]);
const alertLogs = ref([]);
const loadingNotifications = ref(false);
const loadingAlerts = ref(false);

const notificationColumns = [
    { key: 'created_at', label: 'Date' },
    { key: 'type', label: 'Type' },
    { key: 'message', label: 'Message' },
    { key: 'read_at', label: 'Read At' },
    { key: 'actions', label: 'Actions' },
];

const alertColumns = [
    { key: 'created_at', label: 'Date' },
    { key: 'type', label: 'Type' },
    { key: 'channel', label: 'Channel' },
    { key: 'message', label: 'Message' },
    { key: 'status', label: 'Status' },
];

const isAdmin = computed(() => auth.user?.role === 'admin');

function mapNotification(item) {
    return {
        id: item.id,
        created_at: item.created_at,
        type: item.data?.type || item.type,
        message: item.data?.message || '-',
        read_at: item.read_at,
    };
}

async function loadNotifications() {
    loadingNotifications.value = true;
    try {
        const { data } = await api.get('/api/notifications');
        notifications.value = (data.data.items || []).map(mapNotification);
        auth.setUnreadNotifications(data.data.meta?.unread_count || 0);
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load notifications.'));
    } finally {
        loadingNotifications.value = false;
    }
}

async function loadAlertLogs() {
    if (!isAdmin.value) {
        return;
    }

    loadingAlerts.value = true;
    try {
        const { data } = await api.get('/api/notifications/alert-logs/list');
        alertLogs.value = data.data.items || [];
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load alert logs.'));
    } finally {
        loadingAlerts.value = false;
    }
}

async function markRead(item) {
    try {
        const { data } = await api.post(`/api/notifications/${item.id}/mark-read`);
        auth.setUnreadNotifications(data.data.unread_count || 0);
        await loadNotifications();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to mark notification as read.'));
    }
}

async function markAllRead() {
    try {
        await api.post('/api/notifications/mark-all-read');
        auth.setUnreadNotifications(0);
        await loadNotifications();
        toast.success('All notifications marked as read.');
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to mark all notifications.'));
    }
}

onMounted(async () => {
    await Promise.all([loadNotifications(), loadAlertLogs()]);
});
</script>
