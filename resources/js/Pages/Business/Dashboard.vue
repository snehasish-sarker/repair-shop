<script setup lang="ts">
import {
    Head,
    Link,
} from '@inertiajs/vue3'
import {
    computed,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    DashboardBusiness,
    DashboardSubscription,
    DashboardUsage,
    DashboardUser,
} from '@/types/business-dashboard'

defineOptions({
    layout: BusinessLayout,
})

interface DashboardOverview {
    customers_count: number
    active_repair_jobs_count: number
    outstanding_invoices_count: number
    low_stock_items_count: number
}

interface DashboardFinancials {
    payments: string
    expenses: string
    net: string
}

interface DashboardRepairJobStatus {
    status: string
    label: string
    count: number
}

interface DashboardMonthlyFinancialTrend {
    month: string
    label: string
    payments: string
    expenses: string
    net: string
}

interface DashboardRegisterUser {
    id: number
    name: string
}

interface DashboardOpenRegister {
    id: number
    session_number: string
    currency: string
    opening_balance: string
    cash_in_total: string
    cash_out_total: string
    expected_closing_balance: string
    opened_at: string | null
    opener: DashboardRegisterUser | null
}

interface DashboardRepairJobCustomer {
    id: number
    name: string
    phone: string | null
    email: string | null
}

interface DashboardRepairJobDevice {
    id: number
    display_name: string
    serial_number: string | null
    imei: string | null
}

interface DashboardRepairJobStaff {
    id: number
    name: string
}

interface DashboardRecentRepairJob {
    id: number
    job_number: string
    status: string
    status_label: string
    priority: string
    priority_label: string
    reported_issue: string
    customer: DashboardRepairJobCustomer | null
    device: DashboardRepairJobDevice | null
    assigned_staff: DashboardRepairJobStaff | null
    expected_completion_at: string | null
    created_at: string | null
}

interface DashboardRecentInvoice {
    id: number
    invoice_number: string
    status: string
    status_label: string
    total: string
    created_at: string | null
}

const props = defineProps<{
    business: DashboardBusiness
    user: DashboardUser
    subscription: DashboardSubscription | null
    usage: DashboardUsage
    overview: DashboardOverview
    todayFinancials: DashboardFinancials
    monthFinancials: DashboardFinancials
    repairJobStatuses: DashboardRepairJobStatus[]
    monthlyFinancialTrend: DashboardMonthlyFinancialTrend[]
    openRegister: DashboardOpenRegister | null
    recentRepairJobs: DashboardRecentRepairJob[]
    recentInvoices: DashboardRecentInvoice[]
}>()

const staffPercentage = computed<number>(() => {
    const limit = props.usage.staff.limit

    if (
        limit === null ||
        limit <= 0
    ) {
        return 0
    }

    return Math.min(
        100,
        Math.round(
            (
                props.usage.staff.used /
                limit
            ) * 100,
        ),
    )
})

const enabledFeatures = computed(() => {
    if (!props.subscription) {
        return []
    }

    return Object.entries(
        props.subscription.features,
    )
        .filter(([, enabled]) => enabled)
        .map(([key]) => ({
            key,
            label: featureLabel(key),
        }))
})

const totalRepairJobs = computed<number>(() => {
    return props.repairJobStatuses.reduce(
        (
            total,
            item,
        ) => total + item.count,
        0,
    )
})

const maximumMonthlyAmount = computed<number>(() => {
    const amounts =
        props.monthlyFinancialTrend.flatMap(
            (item) => [
                Math.abs(
                    Number(item.payments),
                ),
                Math.abs(
                    Number(item.expenses),
                ),
                Math.abs(
                    Number(item.net),
                ),
            ],
        )

    const maximum = Math.max(
        0,
        ...amounts,
    )

    return maximum > 0
        ? maximum
        : 1
})

const featureLabel = (
    key: string,
): string => {
    return key
        .split('_')
        .map((word) => {
            return (
                word
                    .charAt(0)
                    .toUpperCase() +
                word.slice(1)
            )
        })
        .join(' ')
}

const displayLimit = (
    value: number | null,
): string => {
    return value === null
        ? 'Unlimited'
        : value.toLocaleString()
}

const formatAmount = (
    amount: string | number | null,
    currency = props.business.currency,
): string => {
    const numericAmount = Number(
        amount ?? 0,
    )

    const safeAmount =
        Number.isFinite(numericAmount)
            ? numericAmount
            : 0

    const formattedAmount =
        safeAmount.toLocaleString(
            undefined,
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            },
        )

    return currency
        ? `${currency} ${formattedAmount}`
        : formattedAmount
}

const repairStatusPercentage = (
    count: number,
): string => {
    if (totalRepairJobs.value <= 0) {
        return '0%'
    }

    const percentage =
        (
            count /
            totalRepairJobs.value
        ) * 100

    return `${Math.min(
        100,
        percentage,
    ).toFixed(1)}%`
}

const monthlyBarWidth = (
    amount: string,
): string => {
    const numericAmount = Math.abs(
        Number(amount),
    )

    if (
        !Number.isFinite(numericAmount) ||
        numericAmount <= 0
    ) {
        return '0%'
    }

    return `${
        (
            numericAmount /
            maximumMonthlyAmount.value
        ) * 100
    }%`
}

const netAmountClass = (
    amount: string,
): string => {
    return Number(amount) >= 0
        ? 'text-success-600 dark:text-success-400'
        : 'text-error-600 dark:text-error-400'
}

const repairStatusClass = (
    status: string,
): string => {
    const classes: Record<string, string> = {
        pending:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        received:
            'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',

        diagnosed:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        awaiting_approval:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        in_progress:
            'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',

        waiting_for_parts:
            'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',

        completed:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        delivered:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        cancelled:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
        ?? 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'
}

const priorityClass = (
    priority: string,
): string => {
    const classes: Record<string, string> = {
        low:
            'text-gray-500 dark:text-gray-400',

        normal:
            'text-brand-600 dark:text-brand-400',

        high:
            'text-warning-600 dark:text-warning-400',

        urgent:
            'text-error-600 dark:text-error-400',
    }

    return classes[priority]
        ?? 'text-gray-500 dark:text-gray-400'
}

const invoiceStatusClass = (
    status: string,
): string => {
    const classes: Record<string, string> = {
        draft:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        issued:
            'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',

        partially_paid:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        paid:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        voided:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
        ?? 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'
}
</script>

<template>
    <Head title="Business Dashboard" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Dashboard
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Welcome back, {{ user.name }}.
                </p>
            </div>

            <span
                class="inline-flex w-fit rounded-full bg-success-50 px-3 py-1.5 text-xs font-medium capitalize text-success-700 dark:bg-success-500/15 dark:text-success-400"
            >
                {{ business.status }}
            </span>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div
                class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between"
            >
                <div>
                    <p
                        class="text-sm font-medium text-gray-500 dark:text-gray-400"
                    >
                        Current business
                    </p>

                    <h2
                        class="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        {{ business.name }}
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        {{ business.slug }}
                    </p>
                </div>

                <div
                    class="grid grid-cols-2 gap-4 sm:grid-cols-3"
                >
                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Currency
                        </p>

                        <p
                            class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{ business.currency }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Account
                        </p>

                        <p
                            class="mt-1 font-semibold capitalize text-gray-800 dark:text-white/90"
                        >
                            {{ user.user_type }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Staff
                        </p>

                        <p
                            class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{ usage.staff.used }}
                            /
                            {{
                                usage.staff.limit ===
                                null
                                    ? '∞'
                                    : usage.staff.limit
                            }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <Link
                href="/business/customers"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Customers
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ overview.customers_count }}
                </p>

                <p
                    class="mt-2 text-xs text-brand-500"
                >
                    View customers
                </p>
            </Link>

            <Link
                href="/business/repair-jobs"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Active Repair Jobs
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        overview
                            .active_repair_jobs_count
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-brand-500"
                >
                    View repair jobs
                </p>
            </Link>

            <Link
                href="/business/invoices"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Outstanding Invoices
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-warning-600 dark:text-warning-400"
                >
                    {{
                        overview
                            .outstanding_invoices_count
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-brand-500"
                >
                    View invoices
                </p>
            </Link>

            <Link
                href="/business/inventory-items"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Low Stock Items
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-error-600 dark:text-error-400"
                >
                    {{
                        overview
                            .low_stock_items_count
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-brand-500"
                >
                    View inventory
                </p>
            </Link>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-2"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Today
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Today’s collected payments and
                        recorded expenses.
                    </p>
                </div>

                <div
                    class="grid gap-4 sm:grid-cols-3"
                >
                    <div
                        class="rounded-xl bg-success-50 p-4 dark:bg-success-500/10"
                    >
                        <p
                            class="text-xs text-success-600 dark:text-success-400"
                        >
                            Payments
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold text-success-700 dark:text-success-300"
                        >
                            {{
                                formatAmount(
                                    todayFinancials
                                        .payments,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-error-50 p-4 dark:bg-error-500/10"
                    >
                        <p
                            class="text-xs text-error-600 dark:text-error-400"
                        >
                            Expenses
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold text-error-700 dark:text-error-300"
                        >
                            {{
                                formatAmount(
                                    todayFinancials
                                        .expenses,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-brand-50 p-4 dark:bg-brand-500/10"
                    >
                        <p
                            class="text-xs text-brand-600 dark:text-brand-400"
                        >
                            Net
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold"
                            :class="
                                netAmountClass(
                                    todayFinancials.net,
                                )
                            "
                        >
                            {{
                                formatAmount(
                                    todayFinancials.net,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        This Month
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Current month’s collected
                        payments and recorded expenses.
                    </p>
                </div>

                <div
                    class="grid gap-4 sm:grid-cols-3"
                >
                    <div
                        class="rounded-xl bg-success-50 p-4 dark:bg-success-500/10"
                    >
                        <p
                            class="text-xs text-success-600 dark:text-success-400"
                        >
                            Payments
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold text-success-700 dark:text-success-300"
                        >
                            {{
                                formatAmount(
                                    monthFinancials
                                        .payments,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-error-50 p-4 dark:bg-error-500/10"
                    >
                        <p
                            class="text-xs text-error-600 dark:text-error-400"
                        >
                            Expenses
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold text-error-700 dark:text-error-300"
                        >
                            {{
                                formatAmount(
                                    monthFinancials
                                        .expenses,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-brand-50 p-4 dark:bg-brand-500/10"
                    >
                        <p
                            class="text-xs text-brand-600 dark:text-brand-400"
                        >
                            Net
                        </p>

                        <p
                            class="mt-2 text-lg font-semibold"
                            :class="
                                netAmountClass(
                                    monthFinancials.net,
                                )
                            "
                        >
                            {{
                                formatAmount(
                                    monthFinancials.net,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-2"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div
                    class="mb-5 flex items-start justify-between gap-4"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Repair Job Statuses
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Current repair job
                            distribution.
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300"
                    >
                        {{ totalRepairJobs }}
                    </span>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="item in repairJobStatuses"
                        :key="item.status"
                    >
                        <div
                            class="mb-1.5 flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-sm text-gray-600 dark:text-gray-300"
                            >
                                {{ item.label }}
                            </span>

                            <span
                                class="text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ item.count }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-brand-500"
                                :style="{
                                    width:
                                        repairStatusPercentage(
                                            item.count,
                                        ),
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Six-Month Financial Trend
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Monthly payments, expenses, and
                        net result.
                    </p>
                </div>

                <div class="space-y-5">
                    <div
                        v-for="item in monthlyFinancialTrend"
                        :key="item.month"
                    >
                        <div
                            class="mb-2 flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ item.label }}
                            </span>

                            <span
                                class="text-sm font-semibold"
                                :class="
                                    netAmountClass(
                                        item.net,
                                    )
                                "
                            >
                                {{
                                    formatAmount(
                                        item.net,
                                    )
                                }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <div
                                class="flex items-center gap-3"
                            >
                                <span
                                    class="w-16 text-xs text-success-600 dark:text-success-400"
                                >
                                    Income
                                </span>

                                <div
                                    class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                                >
                                    <div
                                        class="h-full rounded-full bg-success-500"
                                        :style="{
                                            width:
                                                monthlyBarWidth(
                                                    item.payments,
                                                ),
                                        }"
                                    />
                                </div>
                            </div>

                            <div
                                class="flex items-center gap-3"
                            >
                                <span
                                    class="w-16 text-xs text-error-600 dark:text-error-400"
                                >
                                    Expense
                                </span>

                                <div
                                    class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                                >
                                    <div
                                        class="h-full rounded-full bg-error-500"
                                        :style="{
                                            width:
                                                monthlyBarWidth(
                                                    item.expenses,
                                                ),
                                        }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="rounded-2xl border p-5 sm:p-6"
            :class="
                openRegister
                    ? 'border-success-200 bg-success-50 dark:border-success-500/20 dark:bg-success-500/10'
                    : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]'
            "
        >
            <div
                class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div>
                    <p
                        class="text-sm font-medium"
                        :class="
                            openRegister
                                ? 'text-success-600 dark:text-success-400'
                                : 'text-gray-500 dark:text-gray-400'
                        "
                    >
                        Cash Register
                    </p>

                    <template v-if="openRegister">
                        <h2
                            class="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{
                                openRegister
                                    .session_number
                            }}
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Opened
                            {{
                                openRegister.opened_at ??
                                'N/A'
                            }}

                            <template
                                v-if="openRegister.opener"
                            >
                                by
                                {{
                                    openRegister
                                        .opener.name
                                }}
                            </template>
                        </p>
                    </template>

                    <template v-else>
                        <h2
                            class="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90"
                        >
                            No Register Open
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Open a register before
                            recording cash payments or
                            cash expenses.
                        </p>
                    </template>
                </div>

                <div
                    v-if="openRegister"
                    class="grid grid-cols-2 gap-4 sm:grid-cols-4"
                >
                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Opening
                        </p>

                        <p
                            class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    openRegister
                                        .opening_balance,
                                    openRegister.currency,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-success-600 dark:text-success-400"
                        >
                            Cash In
                        </p>

                        <p
                            class="mt-1 font-semibold text-success-700 dark:text-success-300"
                        >
                            {{
                                formatAmount(
                                    openRegister
                                        .cash_in_total,
                                    openRegister.currency,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-error-600 dark:text-error-400"
                        >
                            Cash Out
                        </p>

                        <p
                            class="mt-1 font-semibold text-error-700 dark:text-error-300"
                        >
                            {{
                                formatAmount(
                                    openRegister
                                        .cash_out_total,
                                    openRegister.currency,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-brand-600 dark:text-brand-400"
                        >
                            Expected
                        </p>

                        <p
                            class="mt-1 font-semibold text-brand-700 dark:text-brand-300"
                        >
                            {{
                                formatAmount(
                                    openRegister
                                        .expected_closing_balance,
                                    openRegister.currency,
                                )
                            }}
                        </p>
                    </div>
                </div>

                <Link
                    href="/business/cash-register"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Open Cash Register
                </Link>
            </div>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-2"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Recent Repair Jobs
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Latest repair jobs created
                            for this business.
                        </p>
                    </div>

                    <Link
                        href="/business/repair-jobs"
                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                    >
                        View all
                    </Link>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <Link
                        v-for="repairJob in recentRepairJobs"
                        :key="repairJob.id"
                        :href="`/business/repair-jobs/${repairJob.id}`"
                        class="block p-5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                    >
                        <div
                            class="flex items-start justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <div
                                    class="flex flex-wrap items-center gap-2"
                                >
                                    <p
                                        class="font-medium text-gray-800 dark:text-white/90"
                                    >
                                        {{
                                            repairJob
                                                .job_number
                                        }}
                                    </p>

                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="
                                            repairStatusClass(
                                                repairJob.status,
                                            )
                                        "
                                    >
                                        {{
                                            repairJob
                                                .status_label
                                        }}
                                    </span>
                                </div>

                                <p
                                    class="mt-2 truncate text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {{
                                        repairJob.customer
                                            ?.name ??
                                        'No customer'
                                    }}
                                    <span class="mx-1">
                                        •
                                    </span>
                                    {{
                                        repairJob.device
                                            ?.display_name ??
                                        'No device'
                                    }}
                                </p>

                                <p
                                    class="mt-1 line-clamp-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        repairJob
                                            .reported_issue
                                    }}
                                </p>
                            </div>

                            <div
                                class="shrink-0 text-right"
                            >
                                <p
                                    class="text-xs font-medium"
                                    :class="
                                        priorityClass(
                                            repairJob.priority,
                                        )
                                    "
                                >
                                    {{
                                        repairJob
                                            .priority_label
                                    }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    {{
                                        repairJob
                                            .created_at ??
                                        'N/A'
                                    }}
                                </p>
                            </div>
                        </div>
                    </Link>

                    <div
                        v-if="
                            recentRepairJobs.length === 0
                        "
                        class="p-10 text-center"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            No repair jobs have been
                            created yet.
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Recent Invoices
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Latest invoices created for
                            this business.
                        </p>
                    </div>

                    <Link
                        href="/business/invoices"
                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                    >
                        View all
                    </Link>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <Link
                        v-for="invoice in recentInvoices"
                        :key="invoice.id"
                        :href="`/business/invoices/${invoice.id}`"
                        class="flex items-center justify-between gap-4 p-5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                    >
                        <div class="min-w-0">
                            <div
                                class="flex flex-wrap items-center gap-2"
                            >
                                <p
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        invoice
                                            .invoice_number
                                    }}
                                </p>

                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        invoiceStatusClass(
                                            invoice.status,
                                        )
                                    "
                                >
                                    {{
                                        invoice
                                            .status_label
                                    }}
                                </span>
                            </div>

                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    invoice.created_at ??
                                    'N/A'
                                }}
                            </p>
                        </div>

                        <p
                            class="shrink-0 font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    invoice.total,
                                )
                            }}
                        </p>
                    </Link>

                    <div
                        v-if="
                            recentInvoices.length === 0
                        "
                        class="p-10 text-center"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            No invoices have been
                            created yet.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="subscription"
            class="grid gap-6 xl:grid-cols-3"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6 xl:col-span-2"
            >
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <p
                            class="text-sm font-medium text-gray-500 dark:text-gray-400"
                        >
                            Current subscription
                        </p>

                        <h2
                            class="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{ subscription.plan_name }}
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            {{ subscription.price }}
                        </p>
                    </div>

                    <span
                        class="inline-flex w-fit rounded-full bg-success-50 px-3 py-1.5 text-xs font-medium capitalize text-success-700 dark:bg-success-500/15 dark:text-success-400"
                    >
                        {{ subscription.status }}
                    </span>
                </div>

                <div
                    class="mt-6 grid gap-4 border-t border-gray-100 pt-5 dark:border-gray-800 sm:grid-cols-3"
                >
                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Started
                        </p>

                        <p
                            class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                subscription.starts_at ??
                                'N/A'
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Expires
                        </p>

                        <p
                            class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                subscription.ends_at ??
                                'No expiry'
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400"
                        >
                            Remaining
                        </p>

                        <p
                            class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                subscription
                                    .days_remaining ===
                                null
                                    ? 'Unlimited'
                                    : `${subscription.days_remaining} days`
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="font-semibold text-gray-800 dark:text-white/90"
                >
                    Staff Usage
                </h2>

                <div class="mt-5">
                    <div
                        class="flex items-center justify-between text-sm"
                    >
                        <span
                            class="text-gray-500 dark:text-gray-400"
                        >
                            Used
                        </span>

                        <span
                            class="font-medium text-gray-800 dark:text-white/90"
                        >
                            {{ usage.staff.used }}
                            /
                            {{
                                usage.staff.limit ===
                                null
                                    ? 'Unlimited'
                                    : usage.staff.limit
                            }}
                        </span>
                    </div>

                    <div
                        v-if="
                            usage.staff.limit !==
                            null
                        "
                        class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"
                    >
                        <div
                            class="h-full rounded-full bg-brand-500 transition-all"
                            :style="{
                                width:
                                    `${staffPercentage}%`,
                            }"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="subscription"
            class="grid gap-6 lg:grid-cols-2"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="font-semibold text-gray-800 dark:text-white/90"
                >
                    Plan Limits
                </h2>

                <div
                    class="mt-5 divide-y divide-gray-100 dark:divide-gray-800"
                >
                    <div
                        class="flex items-center justify-between py-3"
                    >
                        <span
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Branches
                        </span>

                        <span
                            class="text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                displayLimit(
                                    subscription
                                        .limits
                                        .branches,
                                )
                            }}
                        </span>
                    </div>

                    <div
                        class="flex items-center justify-between py-3"
                    >
                        <span
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Staff
                        </span>

                        <span
                            class="text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                displayLimit(
                                    subscription
                                        .limits.staff,
                                )
                            }}
                        </span>
                    </div>

                    <div
                        class="flex items-center justify-between py-3"
                    >
                        <span
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Monthly Repairs
                        </span>

                        <span
                            class="text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                displayLimit(
                                    subscription
                                        .limits
                                        .monthly_repairs,
                                )
                            }}
                        </span>
                    </div>

                    <div
                        class="flex items-center justify-between py-3"
                    >
                        <span
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Inventory Items
                        </span>

                        <span
                            class="text-sm font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                displayLimit(
                                    subscription
                                        .limits
                                        .inventory_items,
                                )
                            }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="font-semibold text-gray-800 dark:text-white/90"
                >
                    Enabled Features
                </h2>

                <div
                    v-if="enabledFeatures.length"
                    class="mt-5 flex flex-wrap gap-2"
                >
                    <span
                        v-for="feature in enabledFeatures"
                        :key="feature.key"
                        class="rounded-full bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-400"
                    >
                        {{ feature.label }}
                    </span>
                </div>

                <p
                    v-else
                    class="mt-5 text-sm text-gray-500 dark:text-gray-400"
                >
                    No additional features are enabled.
                </p>
            </div>
        </div>

        <div
            v-else
            class="rounded-2xl border border-warning-200 bg-warning-50 p-5 text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300"
        >
            No active subscription information is
            available.
        </div>
    </div>
</template>