import { readonly, ref } from 'vue';

const toasts = ref([]);
let nextId = 1;

function pushToast(type, message, timeout = 3000) {
    const id = nextId++;
    toasts.value.push({ id, type, message });

    if (timeout > 0) {
        setTimeout(() => removeToast(id), timeout);
    }
}

function removeToast(id) {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
}

export function useToast() {
    return {
        toasts: readonly(toasts),
        success: (message, timeout) => pushToast('success', message, timeout),
        error: (message, timeout) => pushToast('error', message, timeout),
        info: (message, timeout) => pushToast('info', message, timeout),
        removeToast,
    };
}
