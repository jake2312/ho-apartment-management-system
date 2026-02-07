<template>
    <div>
        <div class="page-header">
            <h1>Maintenance Detail</h1>
            <RouterLink class="btn btn-light" to="/maintenance">Back</RouterLink>
        </div>

        <section class="panel" v-if="item">
            <h3>{{ item.category }}</h3>
            <p>{{ item.description }}</p>
            <div class="inline-actions">
                <span class="badge" :class="statusClass(item.status)">{{ item.status }}</span>
                <span class="badge badge-light">Priority: {{ item.priority }}</span>
                <span class="badge badge-light">Assigned: {{ item.assigned_to || '-' }}</span>
            </div>
        </section>

        <section class="panel" v-if="item">
            <h3>Update Request</h3>
            <form class="form-grid" @submit.prevent="updateRequest">
                <FormInput label="Category" v-model="edit.category" />
                <FormInput as="textarea" label="Description" v-model="edit.description" />
                <FormInput as="select" label="Priority" v-model="edit.priority" :options="priorityOptions" />
                <FormInput as="select" label="Status" v-model="edit.status" :options="statusOptions" />
                <FormInput label="Assigned To" v-model="edit.assigned_to" />
                <button class="btn" :disabled="saving">{{ saving ? 'Saving...' : 'Save Changes' }}</button>
            </form>
        </section>

        <section class="panel" v-if="item">
            <h3>Comments / Activity</h3>
            <form class="inline-form" @submit.prevent="addComment">
                <input class="form-control" v-model="commentText" placeholder="Add comment" />
                <button class="btn" :disabled="commenting">{{ commenting ? 'Sending...' : 'Add Comment' }}</button>
            </form>

            <ul class="activity-list">
                <li v-for="comment in comments" :key="comment.id" class="activity-item">
                    <p>{{ comment.comment }}</p>
                    <small class="muted">
                        {{ comment.activity_type }}
                        by {{ comment.user?.name || 'System' }}
                        on {{ comment.created_at }}
                    </small>
                </li>
            </ul>
        </section>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import FormInput from '../components/FormInput.vue';
import api, { errorMessage } from '../services/api';
import { useToast } from '../composables/useToast';

const route = useRoute();
const toast = useToast();

const item = ref(null);
const comments = ref([]);
const saving = ref(false);
const commenting = ref(false);
const commentText = ref('');

const edit = reactive({
    category: '',
    description: '',
    priority: 'medium',
    status: 'pending',
    assigned_to: '',
});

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

function statusClass(status) {
    if (status === 'completed') return 'badge-success';
    if (status === 'in_progress') return 'badge-warning';
    if (status === 'cancelled') return 'badge-muted';
    return 'badge-danger';
}

async function loadItem() {
    try {
        const { data } = await api.get(`/api/maintenance-requests/${route.params.id}`);
        item.value = data.data.maintenance_request;
        comments.value = item.value.comments || [];

        Object.assign(edit, {
            category: item.value.category,
            description: item.value.description,
            priority: item.value.priority,
            status: item.value.status,
            assigned_to: item.value.assigned_to || '',
        });
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to load maintenance request.'));
    }
}

async function updateRequest() {
    saving.value = true;
    try {
        await api.put(`/api/maintenance-requests/${route.params.id}`, edit);
        toast.success('Maintenance request updated.');
        await loadItem();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to update request.'));
    } finally {
        saving.value = false;
    }
}

async function addComment() {
    if (!commentText.value.trim()) {
        return;
    }

    commenting.value = true;
    try {
        await api.post(`/api/maintenance-requests/${route.params.id}/comments`, {
            comment: commentText.value,
            activity_type: 'comment',
        });

        commentText.value = '';
        toast.success('Comment added.');
        await loadItem();
    } catch (error) {
        toast.error(errorMessage(error, 'Unable to add comment.'));
    } finally {
        commenting.value = false;
    }
}

onMounted(loadItem);
</script>
