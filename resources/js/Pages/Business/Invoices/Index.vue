<script setup lang="ts">
import {
    Head,
    Link,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    reactive,
    ref,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InvoiceIndexPageProps,
    InvoiceListItem,
    InvoiceStatus,
} from '@/types/invoice'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InvoiceIndexPageProps>()

const page = usePage()

const deletingInvoiceId =
    ref<number | null>(null)

const filters = reactive({
    search:
        props.filters.search ?? '',

    status:
        props.filters.status ?? '',

    customer_id:
        props.filters.customer_id ?? '',

    repair_job_id:
        props.filters.repair_job_id ?? '',

    date_from:
        props.filters.date_from ?? '',

    date_to:
        props.filters.date_to ?? '',

    per_page:
        props.filters.per_page ?? 10,
})

const permissions =
    computed<string[]>(() => {
        const authPermissions =
            page.props.auth.permissions

        return Array.isArray(
            authPermissions,
        )
            ? authPermissions
            : []
    })

const isOwner =
    computed<boolean>(() => {
        return Boolean(
            page.props.auth.is_owner,
        )
    })

const canCreate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'invoices.create',
            )
        )
    })

const canUpdate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'invoices.update',
            )
        )
    })

const canDelete =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'invoices.delete',
            )
        )
    })

const hasActiveFilters =
    computed<boolean>(() => {
        return Boolean(
            filters.search ||
            filters.status ||
            filters.customer_id ||
            filters.repair_job_id ||
            filters.date_from ||
            filters.date_to,
        )
    })

const applyFilters = (): void => {
    router.get(
        '/business/invoices',
        {
            search:
                filters.search || undefined,

            status:
                filters.status || undefined,

            customer_id:
                filters.customer_id ||
                undefined,

            repair_job_id:
                filters.repair_job_id ||
                undefined,

            date_from:
                filters.date_from ||
                undefined,

            date_to:
                filters.date_to ||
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

const resetFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.customer_id = ''
    filters.repair_job_id = ''
    filters.date_from = ''
    filters.date_to = ''
    filters.per_page = 10

    router.get(
        '/business/invoices',
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const deleteInvoice = (
    invoice: InvoiceListItem,
): void => {
    if (
        !invoice.is_editable ||
        !canDelete.value ||
        deletingInvoiceId.value !== null
    ) {
        return
    }

    const confirmed = window.confirm(
        `Delete draft invoice "${invoice.invoice_number}"? This action cannot be undone.`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/invoices/${invoice.id}`,
        {
            preserveScroll: true,

            onStart: (): void => {
                deletingInvoiceId.value =
                    invoice.id
            },

            onFinish: (): void => {
                deletingInvoiceId.value =
                    null
            },
        },
    )
}

const statusClass = (
    status: InvoiceStatus,
): string => {
    const classes: Record<
        InvoiceStatus,
        string
    > = {
        draft:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        issued:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        partially_paid:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        paid:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        void:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
}

const formatAmount = (
    amount: string | number,
    currency: string,
): string => {
    const numericAmount =
        Number(amount)

    const formattedAmount =
        Number.isFinite(
            numericAmount,
        )
            ? numericAmount.toLocaleString(
                undefined,
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                },
            )
            : '0.00'

    return currency
        ? `${currency} ${formattedAmount}`
        : formattedAmount
}

const repairJobLabel = (
    repairJobId: number,
): string => {
    const repairJob =
        props.repairJobs.find(
            (item) =>
                item.id === repairJobId,
        )

    if (!repairJob) {
        return `Repair Job #${repairJobId}`
    }

    return `${repairJob.job_number} — ${repairJob.customer_name ?? 'Unknown customer'}`
}
</script>

<template>
    <Head title="Invoices" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Invoices
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Create invoices, monitor outstanding
                    balances, and manage customer payments.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/invoices/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Create Invoice
            </Link>
        </div>

        <form
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            @submit.prevent="applyFilters"
        >
            <div
                class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
            >
                <div class="xl:col-span-2">
                    <label
                        for="invoice_search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="invoice_search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Invoice, customer, phone, email or repair job"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="invoice_status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="invoice_status"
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
                        for="invoice_customer"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Customer
                    </label>

                    <select
                        id="invoice_customer"
                        v-model="filters.customer_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All customers
                        </option>

                        <option
                            v-for="customer in customers"
                            :key="customer.id"
                            :value="customer.id"
                        >
                            {{ customer.name }}
                            {{
                                customer.phone
                                    ? `— ${customer.phone}`
                                    : ''
                            }}
                        </option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label
                        for="invoice_repair_job"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Repair Job
                    </label>

                    <select
                        id="invoice_repair_job"
                        v-model="filters.repair_job_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All repair jobs
                        </option>

                        <option
                            v-for="repairJob in repairJobs"
                            :key="repairJob.id"
                            :value="repairJob.id"
                        >
                            {{
                                repairJobLabel(
                                    repairJob.id,
                                )
                            }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="invoice_date_from"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date From
                    </label>

                    <input
                        id="invoice_date_from"
                        v-model="filters.date_from"
                        type="date"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="invoice_date_to"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date To
                    </label>

                    <input
                        id="invoice_date_to"
                        v-model="filters.date_to"
                        type="date"
                        :min="
                            filters.date_from ||
                            undefined
                        "
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="invoice_per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per Page
                    </label>

                    <select
                        id="invoice_per_page"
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
            </div>

            <div
                class="mt-5 flex flex-wrap items-center justify-end gap-3"
            >
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    @click="resetFilters"
                >
                    Reset
                </button>

                <button
                    type="submit"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Apply Filters
                </button>
            </div>
        </form>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Invoice
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Customer
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Repair Job
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Dates
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Paid
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Balance
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="invoice in invoices.data"
                            :key="invoice.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td
                                class="whitespace-nowrap px-5 py-4"
                            >
                                <Link
                                    :href="`/business/invoices/${invoice.id}/edit`"
                                    class="font-medium text-brand-500 transition hover:text-brand-600"
                                >
                                    {{
                                        invoice.invoice_number
                                    }}
                                </Link>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Created
                                    {{
                                        invoice.created_at ??
                                        '—'
                                    }}
                                </p>

                                <p
                                    v-if="
                                        invoice.created_by
                                    "
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    By
                                    {{
                                        invoice.created_by.name
                                    }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        invoice.customer.name
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        invoice.customer.phone ??
                                        invoice.customer.email ??
                                        'No contact information'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <Link
                                    v-if="invoice.repair_job"
                                    :href="`/business/repair-jobs/${invoice.repair_job.id}/edit`"
                                    class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                >
                                    {{
                                        invoice.repair_job.job_number
                                    }}
                                </Link>

                                <span
                                    v-else
                                    class="text-sm text-gray-400 dark:text-gray-500"
                                >
                                    No repair job
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClass(
                                            invoice.status,
                                        )
                                    "
                                >
                                    {{
                                        invoice.status_label
                                    }}
                                </span>

                                <p
                                    v-if="invoice.is_overdue"
                                    class="mt-2 text-xs font-medium text-error-500"
                                >
                                    Overdue
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-700 dark:text-gray-300"
                            >
                                <p>
                                    Invoice:
                                    {{
                                        invoice.invoice_date ??
                                        '—'
                                    }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Due:
                                    {{
                                        invoice.due_date ??
                                        'No due date'
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        invoice.total,
                                        invoice.currency,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-success-600 dark:text-success-400"
                            >
                                {{
                                    formatAmount(
                                        invoice.paid_amount,
                                        invoice.currency,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right font-medium"
                                :class="
                                    Number(
                                        invoice.balance_due,
                                    ) > 0
                                        ? 'text-warning-600 dark:text-warning-400'
                                        : 'text-gray-700 dark:text-gray-300'
                                "
                            >
                                {{
                                    formatAmount(
                                        invoice.balance_due,
                                        invoice.currency,
                                    )
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/business/invoices/${invoice.id}/edit`"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                    >
                                        {{
                                            invoice.is_editable &&
                                            canUpdate
                                                ? 'Edit'
                                                : 'View'
                                        }}
                                    </Link>

                                    <Link
                                        v-if="
                                            invoice.is_payable &&
                                            canUpdate
                                        "
                                        :href="`/business/invoices/${invoice.id}/edit#payments`"
                                        class="text-sm font-medium text-success-600 transition hover:text-success-700 dark:text-success-400"
                                    >
                                        Payment
                                    </Link>

                                    <button
                                        v-if="
                                            invoice.is_editable &&
                                            canDelete
                                        "
                                        type="button"
                                        :disabled="
                                            deletingInvoiceId ===
                                            invoice.id
                                        "
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        @click="
                                            deleteInvoice(
                                                invoice,
                                            )
                                        "
                                    >
                                        {{
                                            deletingInvoiceId ===
                                            invoice.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                invoices.data.length === 0
                            "
                        >
                            <td
                                colspan="9"
                                class="px-5 py-16 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No invoices found
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        hasActiveFilters
                                            ? 'Try changing or clearing the invoice filters.'
                                            : 'Create the first invoice for this business.'
                                    }}
                                </p>

                                <Link
                                    v-if="
                                        !hasActiveFilters &&
                                        canCreate
                                    "
                                    href="/business/invoices/create"
                                    class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                                >
                                    Create Invoice
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="
                    invoices.meta.last_page > 1
                "
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ invoices.meta.from ?? 0 }}
                    to
                    {{ invoices.meta.to ?? 0 }}
                    of
                    {{ invoices.meta.total }}
                    invoices
                </p>

                <div
                    class="flex flex-wrap items-center gap-2"
                >
                    <template
                        v-for="link in invoices.links"
                        :key="`${link.label}-${link.url}`"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            preserve-state
                            class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm transition"
                            :class="
                                link.active
                                    ? 'border-brand-500 bg-brand-500 text-white'
                                    : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'
                            "
                        >
                            <span
                                v-html="link.label"
                            />
                        </Link>

                        <span
                            v-else
                            class="inline-flex min-h-9 min-w-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-3 text-sm text-gray-400 dark:border-gray-800 dark:text-gray-600"
                        >
                            <span
                                v-html="link.label"
                            />
                        </span>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>