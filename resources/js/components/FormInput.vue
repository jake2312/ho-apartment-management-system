<template>
    <div class="form-group">
        <label v-if="label" class="form-label">{{ label }}</label>

        <textarea
            v-if="as === 'textarea'"
            class="form-control"
            :placeholder="placeholder"
            :value="modelValue"
            @input="$emit('update:modelValue', $event.target.value)"
            :rows="rows"
        />

        <select
            v-else-if="as === 'select'"
            class="form-control"
            :value="modelValue"
            @change="$emit('update:modelValue', $event.target.value)"
        >
            <option v-if="placeholder" value="">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>

        <input
            v-else
            class="form-control"
            :type="type"
            :placeholder="placeholder"
            :value="modelValue"
            @input="$emit('update:modelValue', $event.target.value)"
        />

        <small v-if="error" class="form-error">{{ error }}</small>
    </div>
</template>

<script setup>
defineProps({
    as: {
        type: String,
        default: 'input',
    },
    label: {
        type: String,
        default: '',
    },
    modelValue: {
        type: [String, Number],
        default: '',
    },
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    rows: {
        type: Number,
        default: 3,
    },
    error: {
        type: String,
        default: '',
    },
});

defineEmits(['update:modelValue']);
</script>
