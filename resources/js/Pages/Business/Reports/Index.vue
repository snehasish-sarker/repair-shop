<script setup lang="ts">
import {
    Head,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    reactive,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ReportFilters,
    ReportPageProps,
    ReportPreset,
} from '@/types/report'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<ReportPageProps>()

const page = usePage<{
    auth?: {
        business?: {
            currency?: string | null
        }
    }
}>()

const filters = reactive<ReportFilters>({
    preset: props.filters.preset,
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
})

const currency = computed<string>(() => {
    return page.props.auth?.business?.currency
        ?? ''
})

const isCustomRange = computed<boolean>(() => {
    return filters.preset === 'custom'
})

const hasDailyTrend = computed<boolean>(() => {
    return props.dailyTrend.some(
        (item) =>
            Number(item.collected) !== 0 ||
            Number(item.expenses) !== 0,
    )
})

const formatAmount = (
    amount: string | number | null,
): string => {
    const numericAmount = Number(amount ?? 0)

    const safeAmount = Number.isFinite(
        numericAmount,
    )
        ? numericAmount
        : 0

    const formatted = safeAmount.toLocaleString(
        undefined,
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        },
    )

    return currency.value
        ? `${currency.value} ${formatted}`
        : formatted
}

const formatQuantity = (
    quantity: string | number,
): string => {
    const numericQuantity = Number(quantity)

    return Number.isFinite(numericQuantity)
        ? numericQuantity.toLocaleString(
            undefined,
            {
                minimumFractionDigits: 0,
                maximumFractionDigits: 3,
            },
        )
        : '0'
}

const applyFilters = (): void => {
    router.get(
        '/business/reports',
        {
            preset: filters.preset,

            date_from:
                filters.preset === 'custom'
                    ? filters.date_from
                    : undefined,

            date_to:
                filters.preset === 'custom'
                    ? filters.date_to
                    : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const resetFilters = (): void => {
    router.get(
        '/business/reports',
        {
            preset: 'this_month',
        },
        {
            preserveState: false,
            preserveScroll: true,
            replace: true,
        },
    )
}

const changePreset = (
    preset: ReportPreset,
): void => {
    filters.preset = preset
}

const countPercentage = (
    count: number,
    total: number,
): string => {
    if (total <= 0) {
        return '0%'
    }

    const percentage = Math.min(
        100,
        Math.max(
            0,
            (count / total) * 100,
        ),
    )

    return `${percentage.toFixed(1)}%`
}
</script>

<template>
    <Head title="Reports" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Reports
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Review sales, payments, expenses,
                    repair jobs, inventory, and cash
                    register activity.
                </p>
            </div>

            <div
                class="rounded-lg bg-gray-100 px-4 py-2 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300"
            >
                {{ filters.date_from }}
                <span class="mx-1">to</span>
                {{ filters.date_to }}
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <form
                class="space-y-4"
                @submit.prevent="applyFilters"
            >
                <div
                    class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]"
                >
                    <div
                        class="grid gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6"
                    >
                        <button
                            v-for="preset in presets"
                            :key="preset.value"
                            type="button"
                            class="h-10 rounded-lg border px-4 text-sm font-medium transition"
                            :class="
                                filters.preset ===
                                preset.value
                                    ? 'border-brand-500 bg-brand-500 text-white'
                                    : 'border-gray-300 text-gray-700 hover:border-brand-300 hover:bg-brand-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-brand-500/10'
                            "
                            @click="
                                changePreset(
                                    preset.value,
                                )
                            "
                        >
                            {{ preset.label }}
                        </button>
                    </div>

                    <div
                        class="flex items-center gap-2"
                    >
                        <button
                            type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                        >
                            Apply
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <div
                    v-if="isCustomRange"
                    class="grid gap-4 border-t border-gray-200 pt-4 dark:border-gray-800 sm:grid-cols-2"
                >
                    <div>
                        <label
                            for="report_date_from"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Date from
                        </label>

                        <input
                            id="report_date_from"
                            v-model="filters.date_from"
                            type="date"
                            required
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="report_date_to"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Date to
                        </label>

                        <input
                            id="report_date_to"
                            v-model="filters.date_to"
                            type="date"
                            required
                            :min="filters.date_from"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>
                </div>
            </form>
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Total Billed
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            salesSummary.billed_amount,
                        )
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                >
                    {{
                        salesSummary
                            .billable_invoice_count
                    }}
                    billable invoices
                </p>
            </div>

            <div
                class="rounded-2xl border border-success-200 bg-success-50 p-5 dark:border-success-500/20 dark:bg-success-500/10"
            >
                <p
                    class="text-sm text-success-600 dark:text-success-400"
                >
                    Payments Collected
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-success-700 dark:text-success-300"
                >
                    {{
                        formatAmount(
                            paymentSummary
                                .collected_amount,
                        )
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-success-600 dark:text-success-400"
                >
                    {{
                        paymentSummary
                            .payment_count
                    }}
                    payments
                </p>
            </div>

            <div
                class="rounded-2xl border border-error-200 bg-error-50 p-5 dark:border-error-500/20 dark:bg-error-500/10"
            >
                <p
                    class="text-sm text-error-600 dark:text-error-400"
                >
                    Recorded Expenses
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-error-700 dark:text-error-300"
                >
                    {{
                        formatAmount(
                            expenseSummary
                                .expense_amount,
                        )
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-error-600 dark:text-error-400"
                >
                    {{
                        expenseSummary
                            .expense_count
                    }}
                    expenses
                </p>
            </div>

            <div
                class="rounded-2xl border p-5"
                :class="
                    profitSummary.is_profit
                        ? 'border-brand-200 bg-brand-50 dark:border-brand-500/20 dark:bg-brand-500/10'
                        : 'border-error-200 bg-error-50 dark:border-error-500/20 dark:bg-error-500/10'
                "
            >
                <p
                    class="text-sm"
                    :class="
                        profitSummary.is_profit
                            ? 'text-brand-600 dark:text-brand-400'
                            : 'text-error-600 dark:text-error-400'
                    "
                >
                    Net Cash Result
                </p>

                <p
                    class="mt-2 text-2xl font-semibold"
                    :class="
                        profitSummary.is_profit
                            ? 'text-brand-700 dark:text-brand-300'
                            : 'text-error-700 dark:text-error-300'
                    "
                >
                    {{
                        formatAmount(
                            profitSummary.net_profit,
                        )
                    }}
                </p>

                <p
                    class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                >
                    Collections minus recorded expenses
                </p>
            </div>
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
                        Invoice Summary
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Invoice statuses for the
                        selected period.
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between text-sm"
                        >
                            <span
                                class="text-gray-600 dark:text-gray-300"
                            >
                                Draft
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    salesSummary
                                        .draft_count
                                }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-gray-400"
                                :style="{
                                    width:
                                        countPercentage(
                                            salesSummary
                                                .draft_count,
                                            salesSummary
                                                .invoice_count,
                                        ),
                                }"
                            />
                        </div>
                    </div>

                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between text-sm"
                        >
                            <span
                                class="text-gray-600 dark:text-gray-300"
                            >
                                Issued
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    salesSummary
                                        .issued_count
                                }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-brand-400"
                                :style="{
                                    width:
                                        countPercentage(
                                            salesSummary
                                                .issued_count,
                                            salesSummary
                                                .invoice_count,
                                        ),
                                }"
                            />
                        </div>
                    </div>

                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between text-sm"
                        >
                            <span
                                class="text-gray-600 dark:text-gray-300"
                            >
                                Partially Paid
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    salesSummary
                                        .partially_paid_count
                                }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-warning-500"
                                :style="{
                                    width:
                                        countPercentage(
                                            salesSummary
                                                .partially_paid_count,
                                            salesSummary
                                                .invoice_count,
                                        ),
                                }"
                            />
                        </div>
                    </div>

                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between text-sm"
                        >
                            <span
                                class="text-gray-600 dark:text-gray-300"
                            >
                                Paid
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    salesSummary
                                        .paid_count
                                }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-success-500"
                                :style="{
                                    width:
                                        countPercentage(
                                            salesSummary
                                                .paid_count,
                                            salesSummary
                                                .invoice_count,
                                        ),
                                }"
                            />
                        </div>
                    </div>

                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between text-sm"
                        >
                            <span
                                class="text-gray-600 dark:text-gray-300"
                            >
                                Voided
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    salesSummary
                                        .voided_count
                                }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-error-500"
                                :style="{
                                    width:
                                        countPercentage(
                                            salesSummary
                                                .voided_count,
                                            salesSummary
                                                .invoice_count,
                                        ),
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Payments by Method
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Collected invoice payments
                        grouped by payment method.
                    </p>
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
                                    Method
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Payments
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Amount
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="method in paymentSummary.by_method"
                                :key="method.method"
                                class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                            >
                                <td
                                    class="px-5 py-4 text-sm font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ method.label }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {{ method.count }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm font-medium text-success-600 dark:text-success-400"
                                >
                                    {{
                                        formatAmount(
                                            method.amount,
                                        )
                                    }}
                                </td>
                            </tr>

                            <tr
                                v-if="
                                    paymentSummary
                                        .by_method
                                        .length === 0
                                "
                            >
                                <td
                                    colspan="3"
                                    class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No payments found for
                                    this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-2"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Expenses by Category
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Highest expense categories in
                        the selected period.
                    </p>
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
                                    Category
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Expenses
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Amount
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="category in expenseSummary.by_category"
                                :key="category.category_id"
                                class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                            >
                                <td
                                    class="px-5 py-4 text-sm font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        category
                                            .category_name
                                    }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {{ category.count }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm font-medium text-error-600 dark:text-error-400"
                                >
                                    {{
                                        formatAmount(
                                            category.amount,
                                        )
                                    }}
                                </td>
                            </tr>

                            <tr
                                v-if="
                                    expenseSummary
                                        .by_category
                                        .length === 0
                                "
                            >
                                <td
                                    colspan="3"
                                    class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No recorded expenses
                                    found for this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Expenses by Method
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Recorded expenses grouped by
                        payment method.
                    </p>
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
                                    Method
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Expenses
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                                >
                                    Amount
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="method in expenseSummary.by_method"
                                :key="method.method"
                                class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                            >
                                <td
                                    class="px-5 py-4 text-sm font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ method.label }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {{ method.count }}
                                </td>

                                <td
                                    class="px-5 py-4 text-right text-sm font-medium text-error-600 dark:text-error-400"
                                >
                                    {{
                                        formatAmount(
                                            method.amount,
                                        )
                                    }}
                                </td>
                            </tr>

                            <tr
                                v-if="
                                    expenseSummary
                                        .by_method
                                        .length === 0
                                "
                            >
                                <td
                                    colspan="3"
                                    class="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No recorded expenses
                                    found for this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Repair Jobs
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        repairJobSummary.job_count
                    }}
                </p>

                <div
                    class="mt-3 flex gap-4 text-xs text-gray-500 dark:text-gray-400"
                >
                    <span>
                        Completed:
                        {{
                            repairJobSummary
                                .completed_count
                        }}
                    </span>

                    <span>
                        Delivered:
                        {{
                            repairJobSummary
                                .delivered_count
                        }}
                    </span>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Repair Job Final Cost
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            repairJobSummary
                                .final_cost_total,
                        )
                    }}
                </p>

                <p
                    class="mt-3 text-xs text-gray-500 dark:text-gray-400"
                >
                    Based on jobs created during the
                    selected period
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Inventory on Hand
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatQuantity(
                            inventorySummary
                                .quantity_on_hand,
                        )
                    }}
                </p>

                <p
                    class="mt-3 text-xs text-gray-500 dark:text-gray-400"
                >
                    {{
                        inventorySummary.item_count
                    }}
                    inventory items
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Inventory Cost Value
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            inventorySummary
                                .stock_cost_value,
                        )
                    }}
                </p>

                <p
                    class="mt-3 text-xs text-gray-500 dark:text-gray-400"
                >
                    {{
                        inventorySummary
                            .movement_count
                    }}
                    movements during this period
                </p>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div class="mb-5">
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Cash Register Summary
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Register sessions opened during the
                    selected period.
                </p>
            </div>

            <div
                class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6"
            >
                <div
                    class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                >
                    <p
                        class="text-xs text-gray-500 dark:text-gray-400"
                    >
                        Sessions
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        {{
                            cashRegisterSummary
                                .session_count
                        }}
                    </p>
                </div>

                <div
                    class="rounded-xl bg-success-50 p-4 dark:bg-success-500/10"
                >
                    <p
                        class="text-xs text-success-600 dark:text-success-400"
                    >
                        Open
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-success-700 dark:text-success-300"
                    >
                        {{
                            cashRegisterSummary
                                .open_count
                        }}
                    </p>
                </div>

                <div
                    class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                >
                    <p
                        class="text-xs text-gray-500 dark:text-gray-400"
                    >
                        Closed
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        {{
                            cashRegisterSummary
                                .closed_count
                        }}
                    </p>
                </div>

                <div
                    class="rounded-xl bg-success-50 p-4 dark:bg-success-500/10"
                >
                    <p
                        class="text-xs text-success-600 dark:text-success-400"
                    >
                        Cash In
                    </p>

                    <p
                        class="mt-2 text-lg font-semibold text-success-700 dark:text-success-300"
                    >
                        {{
                            formatAmount(
                                cashRegisterSummary
                                    .cash_in_total,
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
                        Cash Out
                    </p>

                    <p
                        class="mt-2 text-lg font-semibold text-error-700 dark:text-error-300"
                    >
                        {{
                            formatAmount(
                                cashRegisterSummary
                                    .cash_out_total,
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
                        Closing Variance
                    </p>

                    <p
                        class="mt-2 text-lg font-semibold text-brand-700 dark:text-brand-300"
                    >
                        {{
                            formatAmount(
                                cashRegisterSummary
                                    .closing_variance_total,
                            )
                        }}
                    </p>
                </div>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
            >
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Daily Cash Trend
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Daily collections, expenses, and
                    net cash result.
                </p>
            </div>

            <div
                v-if="hasDailyTrend"
                class="overflow-x-auto"
            >
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Date
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Collected
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Expenses
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Net
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in dailyTrend"
                            :key="item.date"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ item.date }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-success-600 dark:text-success-400"
                            >
                                {{
                                    formatAmount(
                                        item.collected,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-error-600 dark:text-error-400"
                            >
                                {{
                                    formatAmount(
                                        item.expenses,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm font-semibold"
                                :class="
                                    Number(item.net) >= 0
                                        ? 'text-brand-600 dark:text-brand-400'
                                        : 'text-error-600 dark:text-error-400'
                                "
                            >
                                {{
                                    formatAmount(
                                        item.net,
                                    )
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="px-5 py-12 text-center"
            >
                <p
                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                >
                    No financial activity found.
                </p>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Payments and expenses will appear
                    here when recorded.
                </p>
            </div>
        </div>
    </div>
</template>