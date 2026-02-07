<template>
    <div class="auth-page">
        <div class="auth-card">
            <h1>Ho Apartment Management</h1>
            <p class="muted">Sign in to continue.</p>

            <form @submit.prevent="submit">
                <FormInput v-model="form.email" label="Email" type="email" placeholder="admin@hoapartment.test" />
                <FormInput v-model="form.password" label="Password" type="password" placeholder="password123" />

                <label class="checkbox-row">
                    <input v-model="form.remember" type="checkbox" />
                    <span>Remember me</span>
                </label>

                <button class="btn btn-block" :disabled="loading">{{ loading ? 'Signing in...' : 'Login' }}</button>
            </form>

            <div class="login-hint">
                <p><strong>Admin:</strong> admin@hoapartment.test / password123</p>
                <p><strong>Staff:</strong> staff@hoapartment.test / password123</p>
                <p><strong>Tenant:</strong> tenant.juan@hoapartment.test / password123</p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import FormInput from '../components/FormInput.vue';
import { useAuthStore } from '../stores/auth';
import { useToast } from '../composables/useToast';
import { errorMessage } from '../services/api';

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();

const loading = ref(false);
const form = reactive({
    email: 'admin@hoapartment.test',
    password: 'password123',
    remember: true,
});

async function submit() {
    loading.value = true;
    try {
        await auth.login(form);
        toast.success('Welcome back.');
        router.push('/dashboard');
    } catch (error) {
        toast.error(errorMessage(error, 'Login failed.'));
    } finally {
        loading.value = false;
    }
}
</script>
