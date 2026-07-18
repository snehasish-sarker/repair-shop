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
    RepairJobIndexPageProps,
    RepairJobListItem,
    RepairJobPriority,
    RepairJobStatus,
} from '@/types/repair-job'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<RepairJobIndexPageProps>()

const page = usePage()

const filters = reactive<{
    search: string
    status: '' | RepairJobStatus
    priority: '' | RepairJobPriority
    customer_id: number | null
    assigned_to: number | null
    per_page: number
}>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    priority: props.filters.priority ?? '',
    customer_id:
        props.filters.customer_id ?? null,
    assigned_to:
        props.filters.assigned_to ?? null,
    per_page:
        props.filters.per_page ?? 10,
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
            'repair_jobs.create',
        )
    )
})

const canUpdate = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'repair_jobs.update',
        )
    )
})

const canDelete = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'repair_jobs.delete',
        )
    )
})

const canManageRepairJobs = computed<boolean>(() => {
    return (
        canUpdate.value ||
        canDelete.value
    )
})

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const loadRepairJobs = (): void => {
    router.get(
        '/business/repair-jobs',
        {
            search:
                filters.search ||
                undefined,

            status:
                filters.status ||
                undefined,

            priority:
                filters.priority ||
                undefined,

            customer_id:
                filters.customer_id ??
                undefined,

            assigned_to:
                filters.assigned_to ??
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
        () => filters.priority,
        () => filters.customer_id,
        () => filters.assigned_to,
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
            loadRepairJobs,
            searchChanged ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.priority = ''
    filters.customer_id = null
    filters.assigned_to = null
    filters.per_page = 10
}

const formatAmount = (
    amount: string | null,
): string => {
    if (amount === null) {
        return 'Not specified'
    }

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

const customerLabel = (
    customer: RepairJobIndexPageProps[
        'customers'
    ][number],
): string => {
    const contact =
        customer.phone ??
        customer.email

    return contact
        ? `${customer.name} — ${contact}`
        : customer.name
}

const statusClasses = (
    status: RepairJobStatus,
): string => {
    const classes: Record<
        RepairJobStatus,
        string
    > = {
        pending:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        diagnosing:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        waiting_for_approval:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        approved:
            'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-400',

        in_progress:
            'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',

        waiting_for_parts:
            'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',

        completed:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        delivered:
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',

        cancelled:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
}

const priorityClasses = (
    priority: RepairJobPriority,
): string => {
    const classes: Record<
        RepairJobPriority,
        string
    > = {
        low:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        normal:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        high:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        urgent:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[priority]
}

const deleteRepairJob = (
    repairJob: RepairJobListItem,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete repair job "${repairJob.job_number}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/repair-jobs/${repairJob.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value =
                    repairJob.id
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
    <Head title="Repair Jobs" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Repair Jobs
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Track customer devices, repair status,
                    assigned staff, priority, and cost.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/repair-jobs/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Create Repair Job
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-2 xl:grid-cols-3"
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
                        placeholder="Job number, customer, device or issue"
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
                            v-for="statusOption in statuses"
                            :key="statusOption.value"
                            :value="statusOption.value"
                        >
                            {{ statusOption.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="priority"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Priority
                    </label>

                    <select
                        id="priority"
                        v-model="filters.priority"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All priorities
                        </option>

                        <option
                            v-for="priorityOption in priorities"
                            :key="priorityOption.value"
                            :value="priorityOption.value"
                        >
                            {{ priorityOption.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="customer_id"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Customer
                    </label>

                    <select
                        id="customer_id"
                        v-model.number="filters.customer_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option :value="null">
                            All customers
                        </option>

                        <option
                            v-for="customer in customers"
                            :key="customer.id"
                            :value="customer.id"
                        >
                            {{ customerLabel(customer) }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="assigned_to"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Assigned staff
                    </label>

                    <select
                        id="assigned_to"
                        v-model.number="filters.assigned_to"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option :value="null">
                            All staff
                        </option>

                        <option
                            v-for="staffMember in staff"
                            :key="staffMember.id"
                            :value="staffMember.id"
                        >
                            {{ staffMember.name }}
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
                                Job
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Customer and device
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Priority
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Assigned staff
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Cost
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Expected
                            </th>

                            <th
                                v-if="canManageRepairJobs"
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="repairJob in repairJobs.data"
                            :key="repairJob.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4 align-top">
                                <div
                                    class="whitespace-nowrap font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ repairJob.job_number }}
                                </div>

                                <p
                                    class="mt-2 max-w-xs text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        repairJob.reported_issue.length > 100
                                            ? `${repairJob.reported_issue.slice(
                                                0,
                                                100,
                                            )}...`
                                            : repairJob.reported_issue
                                    }}
                                </p>

                                <div
                                    class="mt-2 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    Created:
                                    {{ repairJob.created_at ?? 'N/A' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 align-top">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ repairJob.customer.name }}
                                </div>

                                <div
                                    v-if="
                                        repairJob.customer.phone ||
                                        repairJob.customer.email
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        repairJob.customer.phone ??
                                        repairJob.customer.email
                                    }}
                                </div>

                                <div
                                    class="mt-3 text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{ repairJob.device.display_name }}
                                </div>

                                <div
                                    v-if="
                                        repairJob.device.serial_number ||
                                        repairJob.device.imei
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        repairJob.device.serial_number ??
                                        repairJob.device.imei
                                    }}
                                </div>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 align-top"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClasses(
                                            repairJob.status,
                                        )
                                    "
                                >
                                    {{ repairJob.status_label }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 align-top"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        priorityClasses(
                                            repairJob.priority,
                                        )
                                    "
                                >
                                    {{ repairJob.priority_label }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 align-top text-sm text-gray-500 dark:text-gray-400"
                            >
                                <template
                                    v-if="repairJob.assigned_staff"
                                >
                                    <div
                                        class="font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        {{
                                            repairJob
                                                .assigned_staff
                                                .name
                                        }}
                                    </div>

                                    <div class="mt-1 text-xs">
                                        {{
                                            repairJob
                                                .assigned_staff
                                                .email
                                        }}
                                    </div>
                                </template>

                                <span v-else>
                                    Unassigned
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 align-top text-sm"
                            >
                                <div
                                    class="text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        formatAmount(
                                            repairJob.final_cost,
                                        )
                                    }}
                                </div>

                                <div
                                    v-if="
                                        repairJob.final_cost === null &&
                                        repairJob.estimated_cost !== null
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Estimate:
                                    {{
                                        formatAmount(
                                            repairJob.estimated_cost,
                                        )
                                    }}
                                </div>

                                <div
                                    v-else-if="
                                        repairJob.final_cost !== null &&
                                        repairJob.estimated_cost !== null
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Estimate:
                                    {{
                                        formatAmount(
                                            repairJob.estimated_cost,
                                        )
                                    }}
                                </div>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 align-top text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    repairJob.expected_completion_at ??
                                    'Not specified'
                                }}
                            </td>

                            <td
                                v-if="canManageRepairJobs"
                                class="px-5 py-4 align-top"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/repair-jobs/${repairJob.id}/edit`"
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
                                            repairJob.id
                                        "
                                        @click="
                                            deleteRepairJob(
                                                repairJob,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId ===
                                            repairJob.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="repairJobs.data.length === 0"
                        >
                            <td
                                :colspan="
                                    canManageRepairJobs
                                        ? 8
                                        : 7
                                "
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No repair jobs found.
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
                    {{ repairJobs.meta.from ?? 0 }}
                    to
                    {{ repairJobs.meta.to ?? 0 }}
                    of
                    {{ repairJobs.meta.total }}
                    repair jobs
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="repairJobs.links.previous"
                        :href="repairJobs.links.previous"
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
                        {{ repairJobs.meta.current_page }}
                        of
                        {{ repairJobs.meta.last_page }}
                    </span>

                    <Link
                        v-if="repairJobs.links.next"
                        :href="repairJobs.links.next"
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