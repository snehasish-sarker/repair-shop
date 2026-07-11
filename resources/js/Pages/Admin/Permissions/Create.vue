<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    PermissionFormData,
} from '@/types/permission'

defineOptions({
    layout: AdminLayout,
})

const form = useForm<PermissionFormData>({
    name: '',
})

const submit = (): void => {
    form.post(
        '/admin/permissions',
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head title="Create Permission" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Create Permission
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Add a permission to the global permission catalogue.
                </p>
            </div>

            <Link
                href="/admin/permissions"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back to Permissions
            </Link>
        </div>

        <form
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            @submit.prevent="submit"
        >
            <div
                class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
            >
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Permission Information
                </h2>
            </div>

            <div class="p-5 sm:p-6">
                <div class="max-w-2xl">
                    <label
                        for="name"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Permission Name
                        <span class="text-error-500">*</span>
                    </label>

                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        autocomplete="off"
                        placeholder="Example: repairs.view"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                        :class="{
                            'border-error-500':
                                form.errors.name,
                        }"
                    >

                    <p
                        v-if="form.errors.name"
                        class="mt-1.5 text-sm text-error-500"
                    >
                        {{ form.errors.name }}
                    </p>

                    <p
                        v-else
                        class="mt-1.5 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Use the module.action format with lowercase
                        letters, numbers, and underscores.
                    </p>

                    <div
                        class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.02]"
                    >
                        <p
                            class="text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Examples
                        </p>

                        <div
                            class="mt-2 flex flex-wrap gap-2"
                        >
                            <span
                                class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-gray-600 shadow-theme-xs dark:bg-gray-900 dark:text-gray-400"
                            >
                                dashboard.view
                            </span>

                            <span
                                class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-gray-600 shadow-theme-xs dark:bg-gray-900 dark:text-gray-400"
                            >
                                staff.create
                            </span>

                            <span
                                class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-gray-600 shadow-theme-xs dark:bg-gray-900 dark:text-gray-400"
                            >
                                repairs.update
                            </span>

                            <span
                                class="rounded-md bg-white px-2.5 py-1 text-xs font-medium text-gray-600 shadow-theme-xs dark:bg-gray-900 dark:text-gray-400"
                            >
                                business_settings.manage
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-3 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:justify-end sm:px-6"
            >
                <Link
                    href="/admin/permissions"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        form.processing
                            ? 'Creating...'
                            : 'Create Permission'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>