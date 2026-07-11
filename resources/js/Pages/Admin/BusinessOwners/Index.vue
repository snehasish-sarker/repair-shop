<script setup lang="ts">
import {
    Head,
    Link,
    router,
} from '@inertiajs/vue3'
import {
    onBeforeUnmount,
    reactive,
    ref,
    watch,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    BusinessOwner,
    BusinessOwnerFilters,
    BusinessOwnerStatus,
    PaginatedBusinessOwners,
} from '@/types/business-owner'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    businessOwners: PaginatedBusinessOwners
    filters: BusinessOwnerFilters
}>()

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

let filterTimeout: ReturnType<typeof setTimeout> | null = null

const loadBusinessOwners = (): void => {
    router.get(
        '/admin/business-owners',
        {
            search: filters.search || undefined,
            status: filters.status || undefined,
            per_page: filters.per_page,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

watch(
    [
        () => filters.search,
        () => filters.status,
        () => filters.per_page,
    ],
    () => {
        if (filterTimeout !== null) {
            clearTimeout(filterTimeout)
        }

        filterTimeout = setTimeout(
            () => {
                loadBusinessOwners()
            },
            filters.search ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.per_page = 10
}

const deleteBusinessOwner = (
    businessOwner: BusinessOwner,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${businessOwner.name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/admin/business-owners/${businessOwner.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value = businessOwner.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

const statusClasses = (
    status: BusinessOwnerStatus,
): string => {
    if (status === 'active') {
        return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
    }

    if (status === 'suspended') {
        return 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
    }

    return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Business Owners" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Business Owners
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage business owner accounts and assigned businesses.
                </p>
            </div>

            <Link
                href="/admin/business-owners/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Business Owner
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-3"
            >
                <div>
                    <label
                        for="search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Name, email, phone or business"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="status"
                        v-model="filters.status"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All statuses
                        </option>

                        <option value="active">
                            Active
                        </option>

                        <option value="inactive">
                            Inactive
                        </option>

                        <option value="suspended">
                            Suspended
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="per-page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <div class="flex gap-2">
                        <select
                            id="per-page"
                            v-model.number="filters.per_page"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="10">
                                10
                            </option>

                            <option :value="25">
                                25
                            </option>

                            <option :value="50">
                                50
                            </option>

                            <option :value="100">
                                100
                            </option>
                        </select>

                        <button
                            type="button"
                            class="h-11 rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            @click="clearFilters"
                        >
                            Clear
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Owner
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Contact
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Business
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Created
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="businessOwner in businessOwners.data"
                            :key="businessOwner.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ businessOwner.name }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{ businessOwner.email }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ businessOwner.phone ?? 'N/A' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        businessOwner.business?.name
                                            ?? 'N/A'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize',
                                        statusClasses(
                                            businessOwner.status,
                                        ),
                                    ]"
                                >
                                    {{ businessOwner.status }}
                                </span>
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    businessOwner.created_at
                                        ?? 'N/A'
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/admin/business-owners/${businessOwner.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId
                                                === businessOwner.id
                                        "
                                        @click="
                                            deleteBusinessOwner(
                                                businessOwner,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId
                                                === businessOwner.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                businessOwners.data.length
                                    === 0
                            "
                        >
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No business owners found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Showing
                    {{ businessOwners.meta.from ?? 0 }}
                    to
                    {{ businessOwners.meta.to ?? 0 }}
                    of
                    {{ businessOwners.meta.total }}
                    business owners
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="businessOwners.links.previous"
                        :href="businessOwners.links.previous"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Previous
                    </button>

                    <span
                        class="px-3 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{ businessOwners.meta.current_page }}
                        of
                        {{ businessOwners.meta.last_page }}
                    </span>

                    <Link
                        v-if="businessOwners.links.next"
                        :href="businessOwners.links.next"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>