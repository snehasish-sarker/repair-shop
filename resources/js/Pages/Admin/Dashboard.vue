<script setup lang="ts">
import { Head } from '@inertiajs/vue3'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

defineOptions({
    layout: AdminLayout,
})
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Admin Dashboard
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Manage businesses, subscriptions, users, and system settings.
            </p>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <p class="text-sm text-gray-500 dark:text-gray-400">
                The admin console is connected successfully.
            </p>
        </div>
    </div>
</template>