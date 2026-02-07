<template>
    <RouterView v-slot="{ Component, route }">
        <component :is="Component" v-if="route.meta.public" />
        <AppLayout v-else>
            <component :is="Component" />
        </AppLayout>
    </RouterView>
    <ToastContainer />
</template>

<script setup>
import AppLayout from './layouts/AppLayout.vue';
import ToastContainer from './components/ToastContainer.vue';
</script>
