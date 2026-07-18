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
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseIndexPageProps,
    ExpenseStatus,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseIndexPageProps>()

const page = usePage()

const filters = reactive({
    search:
        props.filters.search ?? '',

    status:
        props.filters.status ?? '',

    expense_category_id:
        props.filters.expense_category_id ?? '',

    supplier_id:
        props.filters.supplier_id ?? '',

    payment_method:
        props.filters.payment_method ?? '',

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
                'expenses.create',
            )
        )
    })

const canUpdate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'expenses.update',
            )
        )
    })

const hasActiveFilters =
    computed<boolean>(() => {
        return Boolean(
            filters.search ||
            filters.status ||
            filters.expense_category_id ||
            filters.supplier_id ||
            filters.payment_method ||
            filters.date_from ||
            filters.date_to,
        )
    })

const applyFilters = (): void => {
    router.get(
        '/business/expenses',
        {
            search:
                filters.search ||
                undefined,

            status:
                filters.status ||
                undefined,

            expense_category_id:
                filters.expense_category_id ||
                undefined,

            supplier_id:
                filters.supplier_id ||
                undefined,

            payment_method:
                filters.payment_method ||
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
    filters.expense_category_id = ''
    filters.supplier_id = ''
    filters.payment_method = ''
    filters.date_from = ''
    filters.date_to = ''
    filters.per_page = 10

    router.get(
        '/business/expenses',
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const statusClass = (
    status: ExpenseStatus,
): string => {
    const classes: Record<
        ExpenseStatus,
        string
    > = {
        recorded:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        voided:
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

const summaryCurrency =
    computed<string>(() => {
        return (
            props.expenses.data[0]
                ?.currency ??
            ''
        )
    })
</script>

<template>
    <Head title="Expenses" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Expenses
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Record and monitor business operating
                    expenses.
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <Link
                    href="/business/expense-categories"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Expense Categories
                </Link>

                <Link
                    v-if="canCreate"
                    href="/business/expenses/create"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Record Expense
                </Link>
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
                    Recorded Expenses
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ summary.recorded_count }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Recorded Total
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-success-600 dark:text-success-400"
                >
                    {{
                        formatAmount(
                            summary.recorded_total,
                            summaryCurrency,
                        )
                    }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Voided Expenses
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ summary.voided_count }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Voided Total
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-error-600 dark:text-error-400"
                >
                    {{
                        formatAmount(
                            summary.voided_total,
                            summaryCurrency,
                        )
                    }}
                </p>
            </div>
        </div>

        <form
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            @submit.prevent="applyFilters"
        >
            <div
                class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
            >
                <div class="md:col-span-2">
                    <label
                        for="expense_search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="expense_search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Expense number, description, payee, supplier or reference"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="expense_status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="expense_status"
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
                        for="expense_category"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Category
                    </label>

                    <select
                        id="expense_category"
                        v-model="
                            filters.expense_category_id
                        "
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All categories
                        </option>

                        <option
                            v-for="category in categories"
                            :key="category.id"
                            :value="category.id"
                        >
                            {{ category.name }}

                            {{
                                category.status ===
                                'inactive'
                                    ? ' (Inactive)'
                                    : ''
                            }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="expense_supplier"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Supplier
                    </label>

                    <select
                        id="expense_supplier"
                        v-model="filters.supplier_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All suppliers
                        </option>

                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{ supplier.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="expense_payment_method"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Payment Method
                    </label>

                    <select
                        id="expense_payment_method"
                        v-model="
                            filters.payment_method
                        "
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All methods
                        </option>

                        <option
                            v-for="method in paymentMethods"
                            :key="method.value"
                            :value="method.value"
                        >
                            {{ method.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="expense_date_from"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date From
                    </label>

                    <input
                        id="expense_date_from"
                        v-model="filters.date_from"
                        type="date"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="expense_date_to"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date To
                    </label>

                    <input
                        id="expense_date_to"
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
                        for="expense_per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per Page
                    </label>

                    <select
                        id="expense_per_page"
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
                                Expense
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Category
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Payee
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Payment
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Amount
                            </th>

                            <th
                                class="px-5 py-4 text-center text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Receipt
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
                            v-for="expense in expenses.data"
                            :key="expense.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <Link
                                    :href="`/business/expenses/${expense.id}/edit`"
                                    class="font-medium text-brand-500 transition hover:text-brand-600"
                                >
                                    {{
                                        expense.expense_number
                                    }}
                                </Link>

                                <p
                                    class="mt-1 max-w-xs text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{ expense.description }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        expense.expense_date
                                    }}
                                </p>

                                <p
                                    v-if="expense.creator"
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    Recorded by
                                    {{ expense.creator.name }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        expense.category_name
                                    }}
                                </div>

                                <p
                                    v-if="
                                        expense.supplier_name
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Supplier:
                                    {{
                                        expense.supplier_name
                                    }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        expense.payee_name ??
                                        expense.supplier_name ??
                                        '—'
                                    }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        expense.payment_method_label
                                    }}
                                </div>

                                <p
                                    v-if="
                                        expense.transaction_reference
                                    "
                                    class="mt-1 max-w-xs break-words text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Ref:
                                    {{
                                        expense.transaction_reference
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClass(
                                            expense.status,
                                        )
                                    "
                                >
                                    {{
                                        expense.status_label
                                    }}
                                </span>

                                <p
                                    v-if="expense.voided_at"
                                    class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        expense.voided_at
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right"
                            >
                                <span
                                    class="font-semibold"
                                    :class="
                                        expense.status ===
                                        'voided'
                                            ? 'text-gray-400 line-through dark:text-gray-500'
                                            : 'text-gray-800 dark:text-white/90'
                                    "
                                >
                                    {{
                                        formatAmount(
                                            expense.amount,
                                            expense.currency,
                                        )
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-center"
                            >
                                <a
                                    v-if="
                                        expense.receipt_url
                                    "
                                    :href="
                                        expense.receipt_url
                                    "
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                >
                                    View
                                </a>

                                <span
                                    v-else
                                    class="text-sm text-gray-400 dark:text-gray-500"
                                >
                                    —
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/business/expenses/${expense.id}/edit`"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                    >
                                        {{
                                            expense.is_editable &&
                                            canUpdate
                                                ? 'Edit'
                                                : 'View'
                                        }}
                                    </Link>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                expenses.data.length === 0
                            "
                        >
                            <td
                                colspan="8"
                                class="px-5 py-16 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No expenses found
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        hasActiveFilters
                                            ? 'Try changing or clearing the expense filters.'
                                            : 'Record the first business expense.'
                                    }}
                                </p>

                                <Link
                                    v-if="
                                        !hasActiveFilters &&
                                        canCreate
                                    "
                                    href="/business/expenses/create"
                                    class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                                >
                                    Record Expense
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="
                    expenses.meta.last_page > 1
                "
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ expenses.meta.from ?? 0 }}
                    to
                    {{ expenses.meta.to ?? 0 }}
                    of
                    {{ expenses.meta.total }}
                    expenses
                </p>

                <div
                    class="flex flex-wrap items-center gap-2"
                >
                    <template
                        v-for="link in expenses.links"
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