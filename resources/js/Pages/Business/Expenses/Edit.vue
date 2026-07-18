<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseEditPageProps,
    ExpenseForm,
    ExpenseStatus,
    ExpenseSupplierOption,
    ExpenseVoidForm,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseEditPageProps>()

const page = usePage()

const receiptInput =
    ref<HTMLInputElement | null>(null)

const showingVoidForm =
    ref<boolean>(false)

const form = useForm<ExpenseForm>({
    expense_category_id:
        props.expense.expense_category_id,

    supplier_id:
        props.expense.supplier_id,

    amount:
        props.expense.amount,

    expense_date:
        props.expense.expense_date,

    payee_name:
        props.expense.payee_name ?? '',

    payment_method:
        props.expense.payment_method,

    transaction_reference:
        props.expense.transaction_reference ?? '',

    description:
        props.expense.description,

    notes:
        props.expense.notes ?? '',

    receipt:
        null,

    remove_receipt:
        false,
})

const voidForm =
    useForm<ExpenseVoidForm>({
        void_reason: '',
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

const canUpdate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'expenses.update',
            )
        )
    })

const canEdit =
    computed<boolean>(() => {
        return (
            props.expense.is_editable &&
            canUpdate.value
        )
    })

const canVoid =
    computed<boolean>(() => {
        return (
            props.expense.is_voidable &&
            canUpdate.value
        )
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

const hasCurrentReceipt =
    computed<boolean>(() => {
        return (
            props.expense.has_receipt &&
            !form.remove_receipt &&
            form.receipt === null
        )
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

const actionError =
    computed<string | null>(() => {
        const errors =
            page.props.errors as Record<
                string,
                string | undefined
            >

        return (
            errors.expense ??
            errors.void_reason ??
            null
        )
    })

watch(
    selectedSupplier,
    (
        supplier,
        previousSupplier,
    ) => {
        if (!canEdit.value) {
            return
        }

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

    if (form.receipt !== null) {
        form.remove_receipt = false
    }

    form.clearErrors(
        'receipt',
    )
}

const clearSelectedReceipt = (): void => {
    form.receipt = null

    if (receiptInput.value) {
        receiptInput.value.value = ''
    }
}

const removeCurrentReceipt = (): void => {
    form.remove_receipt = true
    form.receipt = null

    if (receiptInput.value) {
        receiptInput.value.value = ''
    }
}

const restoreCurrentReceipt = (): void => {
    form.remove_receipt = false
}

const submit = (): void => {
    if (!canEdit.value) {
        return
    }

    form
        .transform((data) => ({
            ...data,
            _method: 'put',
        }))
        .post(
            `/business/expenses/${props.expense.id}`,
            {
                forceFormData: true,
                preserveScroll: true,
            },
        )
}

const openVoidForm = (): void => {
    if (!canVoid.value) {
        return
    }

    showingVoidForm.value = true
    voidForm.clearErrors()
}

const cancelVoid = (): void => {
    showingVoidForm.value = false
    voidForm.reset()
    voidForm.clearErrors()
}

const voidExpense = (): void => {
    if (
        !canVoid.value ||
        !voidForm.void_reason.trim()
    ) {
        return
    }

    const confirmed = window.confirm(
        `Void expense "${props.expense.expense_number}"? This expense will remain in the financial history.`,
    )

    if (!confirmed) {
        return
    }

    voidForm.post(
        `/business/expenses/${props.expense.id}/void`,
        {
            preserveScroll: true,

            onSuccess: (): void => {
                showingVoidForm.value =
                    false

                voidForm.reset()
            },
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

    return props.expense.currency
        ? `${props.expense.currency} ${formattedAmount}`
        : formattedAmount
}
</script>

<template>
    <Head
        :title="`Expense ${expense.expense_number}`"
    />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
        >
            <div>
                <div
                    class="flex flex-wrap items-center gap-3"
                >
                    <h1
                        class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        Expense
                        {{ expense.expense_number }}
                    </h1>

                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            statusClass(
                                expense.status,
                            )
                        "
                    >
                        {{ expense.status_label }}
                    </span>
                </div>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    {{ expense.description }}
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <button
                    v-if="canVoid"
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-error-300 px-4 text-sm font-medium text-error-600 transition hover:bg-error-50 dark:border-error-500/40 dark:text-error-400 dark:hover:bg-error-500/10"
                    @click="openVoidForm"
                >
                    Void Expense
                </button>

                <Link
                    href="/business/expenses"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Back to Expenses
                </Link>
            </div>
        </div>

        <div
            v-if="actionError"
            class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
            {{ actionError }}
        </div>

        <div
            v-if="expense.status === 'voided'"
            class="rounded-xl border border-error-200 bg-error-50 p-4 dark:border-error-500/20 dark:bg-error-500/10"
        >
            <h2
                class="font-medium text-error-700 dark:text-error-400"
            >
                This expense has been voided
            </h2>

            <p
                class="mt-1 text-sm text-error-600 dark:text-error-400"
            >
                It remains available as a historical
                financial record and cannot be edited.
            </p>

            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt
                        class="font-medium text-error-700 dark:text-error-300"
                    >
                        Reason
                    </dt>

                    <dd
                        class="mt-1 text-error-600 dark:text-error-400"
                    >
                        {{
                            expense.void_reason ??
                            'No reason available'
                        }}
                    </dd>
                </div>

                <div>
                    <dt
                        class="font-medium text-error-700 dark:text-error-300"
                    >
                        Voided At
                    </dt>

                    <dd
                        class="mt-1 text-error-600 dark:text-error-400"
                    >
                        {{
                            expense.voided_at ??
                            '—'
                        }}
                    </dd>
                </div>

                <div v-if="expense.voider">
                    <dt
                        class="font-medium text-error-700 dark:text-error-300"
                    >
                        Voided By
                    </dt>

                    <dd
                        class="mt-1 text-error-600 dark:text-error-400"
                    >
                        {{ expense.voider.name }}
                    </dd>
                </div>
            </dl>
        </div>

        <div
            v-if="showingVoidForm"
            class="rounded-2xl border border-error-200 bg-white p-5 dark:border-error-500/30 dark:bg-white/[0.03] sm:p-6"
        >
            <h2
                class="text-lg font-medium text-gray-800 dark:text-white/90"
            >
                Void Expense
            </h2>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                The expense will remain visible but will
                no longer count as a recorded expense.
            </p>

            <form
                class="mt-5"
                @submit.prevent="voidExpense"
            >
                <label
                    for="expense_void_reason"
                    class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                >
                    Void Reason

                    <span class="text-error-500">
                        *
                    </span>
                </label>

                <textarea
                    id="expense_void_reason"
                    v-model="voidForm.void_reason"
                    rows="4"
                    maxlength="5000"
                    placeholder="Explain why this expense is being voided"
                    class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-error-500 dark:text-white"
                    :class="
                        voidForm.errors.void_reason
                            ? 'border-error-500'
                            : 'border-gray-300 dark:border-gray-700'
                    "
                />

                <div
                    class="mt-1.5 flex items-start justify-between gap-4"
                >
                    <p
                        v-if="
                            voidForm.errors
                                .void_reason
                        "
                        class="text-sm text-error-500"
                    >
                        {{
                            voidForm.errors
                                .void_reason
                        }}
                    </p>

                    <span
                        class="ml-auto text-xs text-gray-400 dark:text-gray-500"
                    >
                        {{
                            voidForm.void_reason.length
                        }}/5000
                    </span>
                </div>

                <div
                    class="mt-5 flex flex-wrap justify-end gap-3"
                >
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                        @click="cancelVoid"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        :disabled="
                            voidForm.processing ||
                            !voidForm.void_reason.trim()
                        "
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-error-500 px-4 text-sm font-medium text-white transition hover:bg-error-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            voidForm.processing
                                ? 'Voiding...'
                                : 'Confirm Void'
                        }}
                    </button>
                </div>
            </form>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]"
        >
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
                            Update the category, amount,
                            date, and description.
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
                            </label>

                            <select
                                id="expense_category_id"
                                v-model.number="
                                    form.expense_category_id
                                "
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                                :class="
                                    form.errors
                                        .expense_category_id
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >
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
                            </label>

                            <input
                                id="expense_date"
                                v-model="form.expense_date"
                                type="date"
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                            </label>

                            <input
                                id="expense_amount"
                                v-model="form.amount"
                                type="number"
                                min="0.01"
                                step="0.01"
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                            </label>

                            <input
                                id="expense_description"
                                v-model="form.description"
                                type="text"
                                maxlength="255"
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                            Update the supplier, payee,
                            payment method, and reference.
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
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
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
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                            </label>

                            <select
                                id="expense_payment_method"
                                v-model="
                                    form.payment_method
                                "
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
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
                                :disabled="!canEdit"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                            Replace or remove the receipt
                            and update internal notes.
                        </p>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div v-if="canEdit">
                            <label
                                for="expense_receipt"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                New Receipt
                            </label>

                            <input
                                id="expense_receipt"
                                ref="receiptInput"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                class="block w-full rounded-lg border border-gray-300 bg-transparent text-sm text-gray-700 file:mr-4 file:border-0 file:bg-gray-100 file:px-4 file:py-3 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:border-gray-700 dark:text-gray-300 dark:file:bg-white/10 dark:file:text-gray-300"
                                @change="selectReceipt"
                            >

                            <p
                                class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                            >
                                JPG, PNG, WebP, or PDF.
                                Maximum file size: 5 MB.
                            </p>

                            <p
                                v-if="form.errors.receipt"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.receipt }}
                            </p>
                        </div>

                        <div
                            v-if="selectedReceiptName"
                            class="rounded-xl border border-brand-200 bg-brand-50 p-4 dark:border-brand-500/20 dark:bg-brand-500/10"
                        >
                            <p
                                class="text-xs font-medium uppercase text-brand-600 dark:text-brand-400"
                            >
                                Selected Replacement
                            </p>

                            <div
                                class="mt-2 flex flex-wrap items-center justify-between gap-3"
                            >
                                <span
                                    class="break-all text-sm text-brand-800 dark:text-brand-300"
                                >
                                    {{ selectedReceiptName }}
                                </span>

                                <button
                                    type="button"
                                    class="text-sm font-medium text-error-500"
                                    @click="
                                        clearSelectedReceipt
                                    "
                                >
                                    Remove Selection
                                </button>
                            </div>
                        </div>

                        <div
                            v-else-if="hasCurrentReceipt"
                            class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]"
                        >
                            <p
                                class="text-xs font-medium uppercase text-gray-400 dark:text-gray-500"
                            >
                                Current Receipt
                            </p>

                            <div
                                class="mt-2 flex flex-wrap items-center justify-between gap-3"
                            >
                                <a
                                    v-if="expense.receipt_url"
                                    :href="
                                        expense.receipt_url
                                    "
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="break-all text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                >
                                    {{
                                        expense.receipt_original_name ??
                                        'View receipt'
                                    }}
                                </a>

                                <button
                                    v-if="canEdit"
                                    type="button"
                                    class="text-sm font-medium text-error-500 transition hover:text-error-600"
                                    @click="
                                        removeCurrentReceipt
                                    "
                                >
                                    Remove Receipt
                                </button>
                            </div>
                        </div>

                        <div
                            v-else-if="
                                form.remove_receipt
                            "
                            class="rounded-xl border border-warning-200 bg-warning-50 p-4 dark:border-warning-500/20 dark:bg-warning-500/10"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-3"
                            >
                                <p
                                    class="text-sm text-warning-700 dark:text-warning-400"
                                >
                                    The current receipt will
                                    be removed when the
                                    expense is updated.
                                </p>

                                <button
                                    type="button"
                                    class="text-sm font-medium text-warning-700 dark:text-warning-300"
                                    @click="
                                        restoreCurrentReceipt
                                    "
                                >
                                    Undo
                                </button>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-xl border border-gray-200 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400"
                        >
                            No receipt is attached.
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
                                :disabled="!canEdit"
                                class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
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
                    v-if="canEdit"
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
                            !form.isDirty
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            form.processing
                                ? 'Updating...'
                                : 'Update Expense'
                        }}
                    </button>
                </div>
            </form>

            <aside class="space-y-6">
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <h2
                        class="text-base font-medium text-gray-800 dark:text-white/90"
                    >
                        Expense Summary
                    </h2>

                    <dl class="mt-5 space-y-4">
                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Expense Number
                            </dt>

                            <dd
                                class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    expense.expense_number
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Status
                            </dt>

                            <dd class="mt-1">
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
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Amount
                            </dt>

                            <dd
                                class="mt-1 text-lg font-semibold"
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
                                    )
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Category Snapshot
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    expense.category_name
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Payment Method
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    expense.payment_method_label
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Recorded By
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    expense.creator?.name ??
                                    '—'
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Created At
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    expense.created_at ??
                                    '—'
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Last Updated
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    expense.updated_at ??
                                    '—'
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</template>