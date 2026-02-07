<template>
    <teleport to="body">
        <div v-if="modelValue" class="modal-overlay" @click.self="$emit('update:modelValue', false)">
            <div class="modal-card">
                <div class="modal-header">
                    <h3>{{ title }}</h3>
                    <button class="btn btn-link" @click="$emit('update:modelValue', false)">Close</button>
                </div>
                <div class="modal-body">
                    <slot />
                </div>
            </div>
        </div>
    </teleport>
</template>

<script setup>
defineProps({
    modelValue: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: '',
    },
});

defineEmits(['update:modelValue']);
</script>
