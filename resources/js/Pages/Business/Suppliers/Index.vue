<script setup lang="ts">
import {
    Head,
    Link,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    onBeforeUnmount,
    reactive,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    SupplierIndexPageProps,
    SupplierListItem,
} from '@/types/supplier'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<SupplierIndexPageProps>()

const page = usePage()

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const canCreate = computed<boolean>(() => {
    return hasPermission('suppliers.create')
})

const canUpdate = computed<boolean>(() => {
    return hasPermission('suppliers.update')
})

const canDelete = computed<boolean>(() => {
    return hasPermission('suppliers.delete')
})

const hasActions = computed<boolean>(() => {
    return canUpdate.value || canDelete.value
})

const hasPermission = (
    permission: string,
): boolean => {
    return (
        page.props.auth.is_owner ||
        page.props.auth.permissions.includes(
            permission,
        )
    )
}

const loadSuppliers = (): void => {
    router.get(
        '/business/suppliers',
        {
            search:
                filters.search.trim() ||
                undefined,

            status:
                filters.status ||
                undefined,

            per_page:
                filters.per_page,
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
                loadSuppliers()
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

const deleteSupplier = (
    supplier: SupplierListItem,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${supplier.name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/suppliers/${supplier.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value =
                    supplier.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

const statusClass = (
    status: SupplierListItem['status'],
): string => {
    return status === 'active'
        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
        : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-400'
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Suppliers" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Suppliers
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage inventory suppliers and
                    their contact information.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/suppliers/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Supplier
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-4"
            >
                <div class="md:col-span-2">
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
                        placeholder="Name, contact, phone, email or tax number"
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

                        <option
                            v-for="status in statuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <select
                        id="per_page"
                        v-model.number="
                            filters.per_page
                        "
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
                </div>

                <div
                    class="flex items-end md:col-span-4"
                >
                    <button
                        type="button"
                        class="text-sm font-medium text-gray-600 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                        @click="clearFilters"
                    >
                        Clear filters
                    </button>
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
                                Supplier
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Contact
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Address
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Tax number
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
                                v-if="hasActions"
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="supplier in suppliers.data"
                            :key="supplier.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ supplier.name }}
                                </div>

                                <div
                                    v-if="
                                        supplier.contact_person
                                    "
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Contact:
                                    {{
                                        supplier.contact_person
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    v-if="supplier.phone"
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{ supplier.phone }}
                                </div>

                                <div
                                    v-if="
                                        supplier.alternate_phone
                                    "
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        supplier.alternate_phone
                                    }}
                                </div>

                                <div
                                    v-if="supplier.email"
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ supplier.email }}
                                </div>

                                <span
                                    v-if="
                                        !supplier.phone &&
                                        !supplier.alternate_phone &&
                                        !supplier.email
                                    "
                                    class="text-sm text-gray-400"
                                >
                                    —
                                </span>
                            </td>

                            <td
                                class="max-w-xs px-5 py-4 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    supplier.full_address ??
                                    '—'
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    supplier.tax_number ??
                                    '—'
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                    :class="
                                        statusClass(
                                            supplier.status,
                                        )
                                    "
                                >
                                    {{ supplier.status }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    supplier.created_at ??
                                    '—'
                                }}
                            </td>

                            <td
                                v-if="hasActions"
                                class="px-5 py-4"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/suppliers/${supplier.id}/edit`"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId ===
                                            supplier.id
                                        "
                                        @click="
                                            deleteSupplier(
                                                supplier,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId ===
                                            supplier.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                suppliers.data.length === 0
                            "
                        >
                            <td
                                :colspan="
                                    hasActions ? 7 : 6
                                "
                                class="px-5 py-12 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No suppliers found.
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Add a supplier or
                                    change the current
                                    filters.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ suppliers.meta.from ?? 0 }}
                    to
                    {{ suppliers.meta.to ?? 0 }}
                    of
                    {{ suppliers.meta.total }}
                    suppliers
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="suppliers.links.previous"
                        :href="
                            suppliers.links.previous
                        "
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-4 text-sm font-medium text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Previous
                    </span>

                    <span
                        class="px-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{ suppliers.meta.current_page }}
                        of
                        {{ suppliers.meta.last_page }}
                    </span>

                    <Link
                        v-if="suppliers.links.next"
                        :href="suppliers.links.next"
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-4 text-sm font-medium text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Next
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>