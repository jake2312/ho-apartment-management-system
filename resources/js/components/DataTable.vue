<template>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th v-for="column in columns" :key="column.key">{{ column.label }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="loading">
                    <td :colspan="columns.length" class="empty-state">Loading...</td>
                </tr>
                <tr v-else-if="rows.length === 0">
                    <td :colspan="columns.length" class="empty-state">{{ emptyText }}</td>
                </tr>
                <tr v-else v-for="(row, index) in rows" :key="row.id || index">
                    <td v-for="column in columns" :key="column.key">
                        <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                            {{ row[column.key] }}
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script setup>
defineProps({
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
    emptyText: {
        type: String,
        default: 'No records found.',
    },
});
</script>
