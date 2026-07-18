<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'
import {
    computed,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseCreatePageProps,
    ExpenseForm,
    ExpenseSupplierOption,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseCreatePageProps>()

const receiptInput =
    ref<HTMLInputElement | null>(null)

const form = useForm<ExpenseForm>({
    expense_category_id:
        props.defaults.expense_category_id,

    supplier_id:
        props.defaults.supplier_id,

    amount:
        props.defaults.amount,

    expense_date:
        props.defaults.expense_date,

    payee_name:
        props.defaults.payee_name,

    payment_method:
        props.defaults.payment_method,

    transaction_reference:
        props.defaults.transaction_reference,

    description:
        props.defaults.description,

    notes:
        props.defaults.notes,

    receipt:
        null,

    remove_receipt:
        false,
})

const selectedSupplier =
    computed<ExpenseSupplierOption | null>(() => {
        if (form.supplier_id === null) {
            return null
        }

        return props.suppliers.find(
            (supplier) =>
                supplier.id ===
                form.supplier_id,
        ) ?? null
    })

const selectedReceiptName =
    computed<string | null>(() => {
        return form.receipt?.name ?? null
    })

const amountPreview =
    computed<string>(() => {
        const amount = Number(
            form.amount,
        )

        if (!Number.isFinite(amount)) {
            return '0.00'
        }

        return amount.toLocaleString(
            undefined,
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            },
        )
    })

watch(
    selectedSupplier,
    (
        supplier,
        previousSupplier,
    ) => {
        if (!supplier) {
            if (
                previousSupplier &&
                form.payee_name ===
                    previousSupplier.name
            ) {
                form.payee_name = ''
            }

            return
        }

        if (
            !form.payee_name.trim() ||
            form.payee_name ===
                previousSupplier?.name
        ) {
            form.payee_name =
                supplier.name
        }
    },
)

const selectReceipt = (
    event: Event,
): void => {
    const target =
        event.target as HTMLInputElement

    form.receipt =
        target.files?.[0] ?? null

    form.clearErrors(
        'receipt',
    )
}

const clearReceipt = (): void => {
    form.receipt = null

    if (receiptInput.value) {
        receiptInput.value.value = ''
    }
}

const submit = (): void => {
    form.post(
        '/business/expenses',
        {
            forceFormData: true,
        },
    )
}
</script>

<template>
    <Head title="Record Expense" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Record Expense
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Record a business expense with payment
                    details and an optional receipt.
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <Link
                    href="/business/expense-categories"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Categories
                </Link>

                <Link
                    href="/business/expenses"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Back to Expenses
                </Link>
            </div>
        </div>

        <div
            v-if="categories.length === 0"
            class="rounded-2xl border border-warning-200 bg-warning-50 p-5 dark:border-warning-500/20 dark:bg-warning-500/10"
        >
            <h2
                class="font-medium text-warning-800 dark:text-warning-300"
            >
                No active expense categories available
            </h2>

            <p
                class="mt-1 text-sm text-warning-700 dark:text-warning-400"
            >
                Create an active expense category before
                recording an expense.
            </p>

            <Link
                href="/business/expense-categories/create"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-warning-500 px-4 text-sm font-medium text-white transition hover:bg-warning-600"
            >
                Create Expense Category
            </Link>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Expense Details
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Select the category and enter the
                        expense amount and date.
                    </p>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="expense_category_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Expense Category

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="expense_category_id"
                            v-model.number="
                                form.expense_category_id
                            "
                            :disabled="
                                categories.length === 0
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors
                                    .expense_category_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select category
                            </option>

                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors
                                    .expense_category_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .expense_category_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Expense Date

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="expense_date"
                            v-model="form.expense_date"
                            type="date"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.expense_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.expense_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.expense_date
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_amount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Amount

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="expense_amount"
                            v-model="form.amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            placeholder="0.00"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.amount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Amount preview:
                            <span
                                class="font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ amountPreview }}
                            </span>
                        </p>

                        <p
                            v-if="form.errors.amount"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.amount }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="expense_description"
                            v-model="form.description"
                            type="text"
                            maxlength="255"
                            placeholder="For example: Monthly shop rent"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.description
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.description
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.description
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Payee and Payment
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Connect a supplier when applicable
                        and record how the expense was paid.
                    </p>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="expense_supplier_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Supplier
                        </label>

                        <select
                            id="expense_supplier_id"
                            v-model.number="
                                form.supplier_id
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.supplier_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                No supplier
                            </option>

                            <option
                                v-for="supplier in suppliers"
                                :key="supplier.id"
                                :value="supplier.id"
                            >
                                {{ supplier.name }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors.supplier_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.supplier_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_payee_name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Payee Name
                        </label>

                        <input
                            id="expense_payee_name"
                            v-model="form.payee_name"
                            type="text"
                            maxlength="255"
                            placeholder="Person or organization paid"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.payee_name
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                selectedSupplier
                            "
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Supplier:
                            {{ selectedSupplier.name }}
                        </p>

                        <p
                            v-if="
                                form.errors.payee_name
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.payee_name
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_payment_method"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Payment Method

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="expense_payment_method"
                            v-model="
                                form.payment_method
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.payment_method
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="method in paymentMethods"
                                :key="method.value"
                                :value="method.value"
                            >
                                {{ method.label }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors.payment_method
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.payment_method
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_transaction_reference"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Transaction Reference
                        </label>

                        <input
                            id="expense_transaction_reference"
                            v-model="
                                form.transaction_reference
                            "
                            type="text"
                            maxlength="255"
                            placeholder="Cheque, bank or mobile transaction ID"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .transaction_reference
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors
                                    .transaction_reference
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .transaction_reference
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Receipt and Notes
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Attach supporting evidence and add
                        any internal notes.
                    </p>
                </div>

                <div class="mt-6 space-y-5">
                    <div>
                        <label
                            for="expense_receipt"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Receipt
                        </label>

                        <input
                            id="expense_receipt"
                            ref="receiptInput"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="block w-full rounded-lg border border-gray-300 bg-transparent text-sm text-gray-700 file:mr-4 file:border-0 file:bg-gray-100 file:px-4 file:py-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:border-gray-700 dark:text-gray-300 dark:file:bg-white/10 dark:file:text-gray-300"
                            @change="selectReceipt"
                        >

                        <div
                            v-if="selectedReceiptName"
                            class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-gray-50 px-4 py-3 dark:bg-white/[0.03]"
                        >
                            <span
                                class="break-all text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{ selectedReceiptName }}
                            </span>

                            <button
                                type="button"
                                class="text-sm font-medium text-error-500 transition hover:text-error-600"
                                @click="clearReceipt"
                            >
                                Remove
                            </button>
                        </div>

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            JPG, PNG, WebP, or PDF. Maximum
                            file size: 5 MB.
                        </p>

                        <p
                            v-if="
                                form.errors.receipt
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.receipt }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expense_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="expense_notes"
                            v-model="form.notes"
                            rows="5"
                            maxlength="5000"
                            placeholder="Optional internal notes"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <div
                            class="mt-1.5 flex items-start justify-between gap-4"
                        >
                            <p
                                v-if="form.errors.notes"
                                class="text-sm text-error-500"
                            >
                                {{ form.errors.notes }}
                            </p>

                            <span
                                class="ml-auto text-xs text-gray-400 dark:text-gray-500"
                            >
                                {{ form.notes.length }}/5000
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
            >
                <Link
                    href="/business/expenses"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="
                        form.processing ||
                        categories.length === 0
                    "
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Recording...'
                            : 'Record Expense'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>