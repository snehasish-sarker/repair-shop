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
    ServiceIndexPageProps,
    ServiceListItem,
    ServiceStatus,
} from '@/types/service'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<ServiceIndexPageProps>()

const page = usePage()

const filters = reactive<{
    search: string
    status: '' | ServiceStatus
    per_page: number
}>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

const isOwner = computed<boolean>(() => {
    return Boolean(
        page.props.auth.is_owner,
    )
})

const permissions = computed<string[]>(() => {
    return Array.isArray(
        page.props.auth.permissions,
    )
        ? page.props.auth.permissions
        : []
})

const businessCurrency = computed<string>(() => {
    const currency =
        page.props.auth.business?.currency

    return typeof currency === 'string'
        ? currency
        : ''
})

const canCreate = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'services.create',
        )
    )
})

const canUpdate = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'services.update',
        )
    )
})

const canDelete = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'services.delete',
        )
    )
})

const canManageServices = computed<boolean>(() => {
    return (
        canUpdate.value ||
        canDelete.value
    )
})

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const loadServices = (): void => {
    router.get(
        '/business/services',
        {
            search:
                filters.search ||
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
            loadServices,
            searchChanged ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.per_page = 10
}

const formatAmount = (
    amount: string,
): string => {
    const numericAmount = Number(amount)

    if (!Number.isFinite(numericAmount)) {
        return amount
    }

    const formattedAmount =
        numericAmount.toLocaleString(
            undefined,
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            },
        )

    return businessCurrency.value
        ? `${businessCurrency.value} ${formattedAmount}`
        : formattedAmount
}

const deleteService = (
    service: ServiceListItem,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${service.name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/services/${service.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value =
                    service.id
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
    <Head title="Services" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Services
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage repair services, pricing,
                    estimated duration, and availability.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/services/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Service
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
                        placeholder="Name, code or description"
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
                        for="per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <div class="flex gap-2">
                        <select
                            id="per_page"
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
                                Service
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Price
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Duration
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
                                v-if="canManageServices"
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="service in services.data"
                            :key="service.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ service.name }}
                                </div>

                                <div
                                    v-if="service.code"
                                    class="mt-1 text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    {{ service.code }}
                                </div>

                                <p
                                    v-if="service.description"
                                    class="mt-2 max-w-md text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        service.description
                                            .length > 120
                                            ? `${service.description.slice(
                                                0,
                                                120,
                                            )}...`
                                            : service.description
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        service.default_price,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    service.formatted_duration ??
                                    'Not specified'
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        service.status ===
                                        'active'
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                            : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                                    "
                                >
                                    {{
                                        service.status ===
                                        'active'
                                            ? 'Active'
                                            : 'Inactive'
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    service.created_at ??
                                    'N/A'
                                }}
                            </td>

                            <td
                                v-if="canManageServices"
                                class="px-5 py-4"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/services/${service.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId ===
                                            service.id
                                        "
                                        @click="
                                            deleteService(
                                                service,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId ===
                                            service.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="services.data.length === 0"
                        >
                            <td
                                :colspan="
                                    canManageServices
                                        ? 6
                                        : 5
                                "
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No services found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ services.meta.from ?? 0 }}
                    to
                    {{ services.meta.to ?? 0 }}
                    of
                    {{ services.meta.total }}
                    services
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="services.links.previous"
                        :href="services.links.previous"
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
                        {{ services.meta.current_page }}
                        of
                        {{ services.meta.last_page }}
                    </span>

                    <Link
                        v-if="services.links.next"
                        :href="services.links.next"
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