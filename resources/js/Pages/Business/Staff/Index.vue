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

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    BusinessStaffFilters,
    BusinessStaffMember,
    BusinessStaffRole,
    PaginatedBusinessStaff,
} from '@/types/business-staff'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<{
    staff: PaginatedBusinessStaff
    roles: BusinessStaffRole[]
    filters: BusinessStaffFilters
}>()

const filters = reactive<{
    search: string
    status: '' | 'active' | 'inactive'
    role_id: '' | number
    per_page: number
}>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    role_id: props.filters.role_id ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const loadStaff = (): void => {
    router.get(
        '/business/staff',
        {
            search: filters.search || undefined,
            status: filters.status || undefined,
            role_id: filters.role_id || undefined,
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
        () => filters.role_id,
        () => filters.per_page,
    ],
    (
        newValues,
        oldValues,
    ) => {
        if (filterTimeout !== null) {
            clearTimeout(filterTimeout)
        }

        const searchChanged =
            newValues[0] !== oldValues[0]

        filterTimeout = setTimeout(
            loadStaff,
            searchChanged ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.role_id = ''
    filters.per_page = 10
}

const deleteStaff = (
    staffMember: BusinessStaffMember,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${staffMember.name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/staff/${staffMember.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value = staffMember.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Staff" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Staff
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage your business staff members and their roles.
                </p>
            </div>

            <Link
                href="/business/staff/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Staff
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-2 xl:grid-cols-4"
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
                        placeholder="Name, email or phone"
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
                    </select>
                </div>

                <div>
                    <label
                        for="role"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Role
                    </label>

                    <select
                        id="role"
                        v-model="filters.role_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All roles
                        </option>

                        <option
                            v-for="role in roles"
                            :key="role.id"
                            :value="role.id"
                        >
                            {{ role.name }}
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
                                Staff member
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Contact
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Role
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
                            v-for="staffMember in staff.data"
                            :key="staffMember.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ staffMember.name }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{ staffMember.email }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ staffMember.phone ?? 'No phone' }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    v-if="staffMember.role"
                                    class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-400"
                                >
                                    {{ staffMember.role.name }}
                                </span>

                                <span
                                    v-else
                                    class="text-sm text-gray-400"
                                >
                                    No role
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        staffMember.status
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                            : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                                    "
                                >
                                    {{
                                        staffMember.status
                                            ? 'Active'
                                            : 'Inactive'
                                    }}
                                </span>
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{ staffMember.created_at ?? 'N/A' }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/business/staff/${staffMember.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId === staffMember.id
                                        "
                                        @click="deleteStaff(staffMember)"
                                    >
                                        {{
                                            deletingId === staffMember.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="staff.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No staff members found.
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
                    {{ staff.meta.from ?? 0 }}
                    to
                    {{ staff.meta.to ?? 0 }}
                    of
                    {{ staff.meta.total }}
                    staff members
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="staff.links.previous"
                        :href="staff.links.previous"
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
                        Page {{ staff.meta.current_page }}
                        of {{ staff.meta.last_page }}
                    </span>

                    <Link
                        v-if="staff.links.next"
                        :href="staff.links.next"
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