<script setup lang="ts">
import {
    Head,
    Link,
    router,
    useForm,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    reactive,
    ref,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    CashRegisterCloseSessionForm,
    CashRegisterFilters,
    CashRegisterOpenSessionForm,
    CashRegisterPageProps,
    CashRegisterSessionStatus,
    CashRegisterTransaction,
    CashRegisterTransactionDirection,
    CashRegisterTransactionForm,
    CashRegisterTransactionStatus,
} from '@/types/cash-register'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<CashRegisterPageProps>()

const page = usePage()

const filters = reactive<CashRegisterFilters>({
    search: props.filters.search,
    status: props.filters.status,
    direction: props.filters.direction,
    source: props.filters.source,
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
    per_page: props.filters.per_page,
})

const openForm =
    useForm<CashRegisterOpenSessionForm>({
        opening_balance:
            props.defaults.openSession
                .opening_balance,

        opened_at:
            props.defaults.openSession
                .opened_at,

        opening_notes:
            props.defaults.openSession
                .opening_notes,
    })

const transactionForm =
    useForm<CashRegisterTransactionForm>({
        direction:
            props.defaults.transaction
                .direction,

        amount:
            props.defaults.transaction.amount,

        occurred_at:
            props.defaults.transaction
                .occurred_at,

        description:
            props.defaults.transaction
                .description,

        reference:
            props.defaults.transaction
                .reference,

        notes:
            props.defaults.transaction.notes,
    })

const closeForm =
    useForm<CashRegisterCloseSessionForm>({
        actual_closing_balance:
            props.defaults.closeSession
                .actual_closing_balance,

        closed_at:
            props.defaults.closeSession
                .closed_at,

        closing_notes:
            props.defaults.closeSession
                .closing_notes,
    })

const voidingTransactionId =
    ref<number | null>(null)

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

const businessCurrency =
    computed<string>(() => {
        const currency =
            page.props.auth.business?.currency

        return typeof currency === 'string'
            ? currency
            : ''
    })

const registerCurrency =
    computed<string>(() => {
        return (
            props.openSession?.currency ??
            businessCurrency.value
        )
    })

const expectedBalance =
    computed<number>(() => {
        const amount = Number(
            props.openSession
                ?.expected_closing_balance ??
                0,
        )

        return Number.isFinite(amount)
            ? amount
            : 0
    })

const can = (
    permission: string,
): boolean => {
    return (
        isOwner.value ||
        permissions.value.includes(
            permission,
        )
    )
}

const canOpenRegister =
    computed<boolean>(() => {
        return can(
            'cash_register.open',
        )
    })

const canCloseRegister =
    computed<boolean>(() => {
        return can(
            'cash_register.close',
        )
    })

const canCreateTransaction =
    computed<boolean>(() => {
        return can(
            'cash_register.create_transaction',
        )
    })

const canVoidTransaction =
    computed<boolean>(() => {
        return can(
            'cash_register.void_transaction',
        )
    })

const formatAmount = (
    amount: string | number | null,
    currency = registerCurrency.value,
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

const sessionStatusClass = (
    status: CashRegisterSessionStatus,
): string => {
    const classes: Record<
        CashRegisterSessionStatus,
        string
    > = {
        open:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        closed:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    }

    return classes[status]
}

const transactionStatusClass = (
    status: CashRegisterTransactionStatus,
): string => {
    const classes: Record<
        CashRegisterTransactionStatus,
        string
    > = {
        recorded:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        voided:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
}

const directionClass = (
    direction: CashRegisterTransactionDirection,
): string => {
    const classes: Record<
        CashRegisterTransactionDirection,
        string
    > = {
        cash_in:
            'text-success-600 dark:text-success-400',

        cash_out:
            'text-error-600 dark:text-error-400',
    }

    return classes[direction]
}

const directionAmountPrefix = (
    direction: CashRegisterTransactionDirection,
): string => {
    return direction === 'cash_in'
        ? '+'
        : '-'
}

const transactionReference = (
    transaction: CashRegisterTransaction,
): string | null => {
    if (
        transaction.invoice_payment
            ?.payment_number
    ) {
        return transaction
            .invoice_payment
            .payment_number
    }

    if (
        transaction.expense
            ?.expense_number
    ) {
        return transaction
            .expense
            .expense_number
    }

    return transaction.reference
}

const submitOpenSession = (): void => {
    if (
        props.openSession !== null ||
        !canOpenRegister.value
    ) {
        return
    }

    openForm.post(
        '/business/cash-register/open',
        {
            preserveScroll: true,
        },
    )
}

const resetTransactionForm = (): void => {
    transactionForm.reset()

    transactionForm.direction =
        props.defaults.transaction.direction

    transactionForm.amount = ''

    transactionForm.occurred_at =
        props.defaults.transaction.occurred_at

    transactionForm.description = ''
    transactionForm.reference = ''
    transactionForm.notes = ''

    transactionForm.clearErrors()
}

const submitTransaction = (): void => {
    if (
        props.openSession === null ||
        !canCreateTransaction.value
    ) {
        return
    }

    transactionForm.post(
        `/business/cash-register/${props.openSession.id}/transactions`,
        {
            preserveScroll: true,

            onSuccess: (): void => {
                resetTransactionForm()
            },
        },
    )
}

const submitCloseSession = (): void => {
    if (
        props.openSession === null ||
        !canCloseRegister.value
    ) {
        return
    }

    const confirmed = window.confirm(
        `Close register session "${props.openSession.session_number}"? No further transactions can be recorded in this session.`,
    )

    if (!confirmed) {
        return
    }

    closeForm.post(
        `/business/cash-register/${props.openSession.id}/close`,
        {
            preserveScroll: true,
        },
    )
}

const voidTransaction = (
    transaction: CashRegisterTransaction,
): void => {
    if (
        !canVoidTransaction.value ||
        !transaction.is_voidable ||
        voidingTransactionId.value !== null
    ) {
        return
    }

    const reason = window.prompt(
        `Enter the reason for voiding transaction "${transaction.transaction_number}".`,
    )

    if (reason === null) {
        return
    }

    const trimmedReason =
        reason.trim()

    if (trimmedReason === '') {
        window.alert(
            'A void reason is required.',
        )

        return
    }

    router.post(
        `/business/cash-register/${transaction.cash_register_session_id}/transactions/${transaction.id}/void`,
        {
            void_reason: trimmedReason,
        },
        {
            preserveScroll: true,

            onStart: (): void => {
                voidingTransactionId.value =
                    transaction.id
            },

            onFinish: (): void => {
                voidingTransactionId.value =
                    null
            },
        },
    )
}

const applyFilters = (): void => {
    router.get(
        '/business/cash-register',
        {
            search:
                filters.search.trim(),

            status:
                filters.status,

            direction:
                filters.direction,

            source:
                filters.source,

            date_from:
                filters.date_from,

            date_to:
                filters.date_to,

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
    filters.direction = ''
    filters.source = ''
    filters.date_from = ''
    filters.date_to = ''
    filters.per_page = 10

    applyFilters()
}
</script>

<template>
    <Head title="Cash Register" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Cash Register
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Manage register sessions, cash
                movements, and closing balances.
            </p>
        </div>

        <div
            v-if="openSession"
            class="rounded-2xl border border-success-200 bg-success-50 p-5 dark:border-success-500/20 dark:bg-success-500/10 sm:p-6"
        >
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
            >
                <div>
                    <div
                        class="flex flex-wrap items-center gap-3"
                    >
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Register Open
                        </h2>

                        <span
                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="
                                sessionStatusClass(
                                    openSession.status,
                                )
                            "
                        >
                            {{ openSession.status_label }}
                        </span>
                    </div>

                    <p
                        class="mt-1 text-sm text-gray-600 dark:text-gray-300"
                    >
                        {{ openSession.session_number }}
                    </p>

                    <p
                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                    >
                        Opened {{ openSession.opened_at }}

                        <template v-if="openSession.opener">
                            by {{ openSession.opener.name }}
                        </template>
                    </p>
                </div>

                <div
                    class="text-left lg:text-right"
                >
                    <p
                        class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400"
                    >
                        Expected cash balance
                    </p>

                    <p
                        class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        {{
                            formatAmount(
                                openSession
                                    .expected_closing_balance,
                            )
                        }}
                    </p>
                </div>
            </div>

            <p
                v-if="openSession.opening_notes"
                class="mt-4 rounded-lg bg-white/70 px-4 py-3 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300"
            >
                {{ openSession.opening_notes }}
            </p>
        </div>

        <div
            v-else
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div class="mb-5">
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Open Cash Register
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Enter the opening cash balance to
                    begin a new register session.
                </p>
            </div>

            <form
                v-if="canOpenRegister"
                class="space-y-5"
                @submit.prevent="submitOpenSession"
            >
                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="opening_balance"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Opening balance

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="opening_balance"
                            v-model="
                                openForm.opening_balance
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                openForm.errors
                                    .opening_balance
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                openForm.errors
                                    .opening_balance
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                openForm.errors
                                    .opening_balance
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="opened_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Opening date and time

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="opened_at"
                            v-model="openForm.opened_at"
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                openForm.errors.opened_at
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                openForm.errors.opened_at
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                openForm.errors.opened_at
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="opening_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Opening notes
                        </label>

                        <textarea
                            id="opening_notes"
                            v-model="
                                openForm.opening_notes
                            "
                            rows="3"
                            maxlength="2000"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                openForm.errors
                                    .opening_notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                openForm.errors
                                    .opening_notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                openForm.errors
                                    .opening_notes
                            }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="openForm.processing"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            openForm.processing
                                ? 'Opening...'
                                : 'Open Register'
                        }}
                    </button>
                </div>
            </form>

            <div
                v-else
                class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-white/[0.03] dark:text-gray-400"
            >
                You do not have permission to open a
                cash register session.
            </div>
        </div>

        <template v-if="openSession">
            <div
                class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400"
                    >
                        Opening Balance
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        {{
                            formatAmount(
                                openSession
                                    .opening_balance,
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
                        Total Cash In
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-success-600 dark:text-success-400"
                    >
                        {{
                            formatAmount(
                                openSession
                                    .cash_in_total,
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
                        Total Cash Out
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-error-600 dark:text-error-400"
                    >
                        {{
                            formatAmount(
                                openSession
                                    .cash_out_total,
                            )
                        }}
                    </p>
                </div>

                <div
                    class="rounded-2xl border border-brand-200 bg-brand-50 p-5 dark:border-brand-500/20 dark:bg-brand-500/10"
                >
                    <p
                        class="text-sm text-brand-600 dark:text-brand-400"
                    >
                        Expected Balance
                    </p>

                    <p
                        class="mt-2 text-xl font-semibold text-brand-700 dark:text-brand-300"
                    >
                        {{
                            formatAmount(
                                openSession
                                    .expected_closing_balance,
                            )
                        }}
                    </p>
                </div>
            </div>

            <div
                v-if="canCreateTransaction"
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Manual Cash Transaction
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Record a manual cash-in or
                        cash-out transaction.
                    </p>
                </div>

                <form
                    class="space-y-5"
                    @submit.prevent="submitTransaction"
                >
                    <div
                        class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <div>
                            <label
                                for="transaction_direction"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Direction

                                <span class="text-error-500">
                                    *
                                </span>
                            </label>

                            <select
                                id="transaction_direction"
                                v-model="
                                    transactionForm.direction
                                "
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .direction
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >
                                <option
                                    v-for="direction in directions"
                                    :key="direction.value"
                                    :value="direction.value"
                                >
                                    {{ direction.label }}
                                </option>
                            </select>

                            <p
                                v-if="
                                    transactionForm.errors
                                        .direction
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .direction
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="transaction_amount"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Amount

                                <span class="text-error-500">
                                    *
                                </span>
                            </label>

                            <input
                                id="transaction_amount"
                                v-model="
                                    transactionForm.amount
                                "
                                type="number"
                                min="0.01"
                                step="0.01"
                                :max="
                                    transactionForm.direction ===
                                    'cash_out'
                                        ? expectedBalance
                                        : undefined
                                "
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .amount
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <p
                                v-if="
                                    transactionForm.direction ===
                                    'cash_out'
                                "
                                class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Maximum available:
                                {{
                                    formatAmount(
                                        expectedBalance,
                                    )
                                }}
                            </p>

                            <p
                                v-if="
                                    transactionForm.errors
                                        .amount
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .amount
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="occurred_at"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Date and time

                                <span class="text-error-500">
                                    *
                                </span>
                            </label>

                            <input
                                id="occurred_at"
                                v-model="
                                    transactionForm
                                        .occurred_at
                                "
                                type="datetime-local"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .occurred_at
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <p
                                v-if="
                                    transactionForm.errors
                                        .occurred_at
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .occurred_at
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="transaction_reference"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Reference
                            </label>

                            <input
                                id="transaction_reference"
                                v-model="
                                    transactionForm.reference
                                "
                                type="text"
                                maxlength="255"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .reference
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <p
                                v-if="
                                    transactionForm.errors
                                        .reference
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .reference
                                }}
                            </p>
                        </div>

                        <div
                            class="md:col-span-2 xl:col-span-3"
                        >
                            <label
                                for="transaction_description"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Description

                                <span class="text-error-500">
                                    *
                                </span>
                            </label>

                            <input
                                id="transaction_description"
                                v-model="
                                    transactionForm
                                        .description
                                "
                                type="text"
                                maxlength="500"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .description
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <p
                                v-if="
                                    transactionForm.errors
                                        .description
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .description
                                }}
                            </p>
                        </div>

                        <div
                            class="md:col-span-2 xl:col-span-1"
                        >
                            <label
                                for="transaction_notes"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Notes
                            </label>

                            <input
                                id="transaction_notes"
                                v-model="
                                    transactionForm.notes
                                "
                                type="text"
                                maxlength="2000"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    transactionForm.errors
                                        .notes
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <p
                                v-if="
                                    transactionForm.errors
                                        .notes
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    transactionForm.errors
                                        .notes
                                }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="
                                transactionForm.processing
                            "
                            class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{
                                transactionForm.processing
                                    ? 'Recording...'
                                    : 'Record Transaction'
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </template>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
            >
                <div
                    class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Register Transactions
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Recorded and voided ledger
                            transactions.
                        </p>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-3 sm:grid-cols-4"
                    >
                        <div
                            class="rounded-lg bg-gray-50 px-4 py-3 dark:bg-white/[0.03]"
                        >
                            <p
                                class="text-xs text-gray-500 dark:text-gray-400"
                            >
                                Recorded
                            </p>

                            <p
                                class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    transactionSummary
                                        .recorded_count
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-lg bg-success-50 px-4 py-3 dark:bg-success-500/10"
                        >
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
                                        transactionSummary
                                            .cash_in_total,
                                    )
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-lg bg-error-50 px-4 py-3 dark:bg-error-500/10"
                        >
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
                                        transactionSummary
                                            .cash_out_total,
                                    )
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-lg bg-gray-50 px-4 py-3 dark:bg-white/[0.03]"
                        >
                            <p
                                class="text-xs text-gray-500 dark:text-gray-400"
                            >
                                Voided
                            </p>

                            <p
                                class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    transactionSummary
                                        .voided_count
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <form
                    class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-7"
                    @submit.prevent="applyFilters"
                >
                    <div class="xl:col-span-2">
                        <input
                            v-model="filters.search"
                            type="search"
                            placeholder="Search transactions..."
                            class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <select
                        v-model="filters.status"
                        class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All statuses
                        </option>

                        <option
                            v-for="status in transactionStatuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>

                    <select
                        v-model="filters.direction"
                        class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All directions
                        </option>

                        <option
                            v-for="direction in directions"
                            :key="direction.value"
                            :value="direction.value"
                        >
                            {{ direction.label }}
                        </option>
                    </select>

                    <select
                        v-model="filters.source"
                        class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All sources
                        </option>

                        <option
                            v-for="source in sources"
                            :key="source.value"
                            :value="source.value"
                        >
                            {{ source.label }}
                        </option>
                    </select>

                    <input
                        v-model="filters.date_from"
                        type="date"
                        aria-label="Date from"
                        class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >

                    <input
                        v-model="filters.date_to"
                        type="date"
                        aria-label="Date to"
                        class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >

                    <div
                        class="flex gap-2 md:col-span-2 xl:col-span-7 xl:justify-end"
                    >
                        <select
                            v-model.number="filters.per_page"
                            aria-label="Items per page"
                            class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="10">
                                10 per page
                            </option>

                            <option :value="25">
                                25 per page
                            </option>

                            <option :value="50">
                                50 per page
                            </option>

                            <option :value="100">
                                100 per page
                            </option>
                        </select>

                        <button
                            type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                        >
                            Filter
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </div>
                </form>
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
                                Transaction
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Source
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Date
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Amount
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
                            v-for="transaction in transactions.data"
                            :key="transaction.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <p
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        transaction
                                            .transaction_number
                                    }}
                                </p>

                                <p
                                    class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        transaction.description
                                    }}
                                </p>

                                <p
                                    v-if="transaction.notes"
                                    class="mt-1 max-w-sm text-xs text-gray-400 dark:text-gray-500"
                                >
                                    Notes:
                                    {{ transaction.notes }}
                                </p>

                                <div
                                    v-if="transaction.is_voided"
                                    class="mt-2"
                                >
                                    <p
                                        v-if="
                                            transaction
                                                .void_reason
                                        "
                                        class="text-xs text-error-500"
                                    >
                                        Void reason:
                                        {{
                                            transaction
                                                .void_reason
                                        }}
                                    </p>

                                    <p
                                        v-if="
                                            transaction
                                                .voided_at
                                        "
                                        class="mt-1 text-xs text-gray-400"
                                    >
                                        Voided
                                        {{
                                            transaction
                                                .voided_at
                                        }}

                                        <template
                                            v-if="
                                                transaction
                                                    .voider
                                            "
                                        >
                                            by
                                            {{
                                                transaction
                                                    .voider
                                                    .name
                                            }}
                                        </template>
                                    </p>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <p
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        transaction
                                            .source_label
                                    }}
                                </p>

                                <p
                                    v-if="
                                        transactionReference(
                                            transaction,
                                        )
                                    "
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        transactionReference(
                                            transaction,
                                        )
                                    }}
                                </p>

                                <p
                                    v-if="transaction.creator"
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    By
                                    {{
                                        transaction
                                            .creator.name
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300"
                            >
                                {{
                                    transaction.occurred_at
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        transactionStatusClass(
                                            transaction.status,
                                        )
                                    "
                                >
                                    {{
                                        transaction
                                            .status_label
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right font-semibold"
                                :class="
                                    transaction.is_voided
                                        ? 'text-gray-400 line-through dark:text-gray-500'
                                        : directionClass(
                                            transaction.direction,
                                        )
                                "
                            >
                                {{
                                    directionAmountPrefix(
                                        transaction.direction,
                                    )
                                }}
                                {{
                                    formatAmount(
                                        transaction.amount,
                                        transaction.currency,
                                    )
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex justify-end"
                                >
                                    <button
                                        v-if="
                                            transaction.is_voidable &&
                                            canVoidTransaction
                                        "
                                        type="button"
                                        :disabled="
                                            voidingTransactionId ===
                                            transaction.id
                                        "
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        @click="
                                            voidTransaction(
                                                transaction,
                                            )
                                        "
                                    >
                                        {{
                                            voidingTransactionId ===
                                            transaction.id
                                                ? 'Voiding...'
                                                : 'Void'
                                        }}
                                    </button>

                                    <span
                                        v-else
                                        class="text-sm text-gray-400 dark:text-gray-500"
                                    >
                                        —
                                    </span>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                transactions.data.length ===
                                0
                            "
                        >
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center"
                            >
                                <p
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No register transactions
                                    found.
                                </p>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Transactions will appear
                                    here after they are
                                    recorded.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="transactions.meta.total > 0"
                class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ transactions.meta.from }}
                    to
                    {{ transactions.meta.to }}
                    of
                    {{ transactions.meta.total }}
                    transactions
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="transactions.links.previous"
                        :href="
                            transactions.links.previous
                        "
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-3 text-sm text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Previous
                    </span>

                    <span
                        class="text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{ transactions.meta.current_page }}
                        of
                        {{ transactions.meta.last_page }}
                    </span>

                    <Link
                        v-if="transactions.links.next"
                        :href="
                            transactions.links.next
                        "
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-3 text-sm text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Next
                    </span>
                </div>
            </div>
        </div>

        <div
            v-if="
                openSession &&
                canCloseRegister
            "
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div class="mb-5">
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Close Register
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Count the physical cash and enter
                    the actual closing balance.
                </p>
            </div>

            <form
                class="space-y-5"
                @submit.prevent="submitCloseSession"
            >
                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="actual_closing_balance"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Actual closing balance

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="actual_closing_balance"
                            v-model="
                                closeForm
                                    .actual_closing_balance
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                closeForm.errors
                                    .actual_closing_balance
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Expected balance:
                            {{
                                formatAmount(
                                    openSession
                                        .expected_closing_balance,
                                )
                            }}
                        </p>

                        <p
                            v-if="
                                closeForm.errors
                                    .actual_closing_balance
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                closeForm.errors
                                    .actual_closing_balance
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="closed_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Closing date and time

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="closed_at"
                            v-model="closeForm.closed_at"
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                closeForm.errors.closed_at
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                closeForm.errors.closed_at
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                closeForm.errors.closed_at
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="closing_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Closing notes
                        </label>

                        <textarea
                            id="closing_notes"
                            v-model="
                                closeForm.closing_notes
                            "
                            rows="3"
                            maxlength="2000"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                closeForm.errors
                                    .closing_notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                closeForm.errors
                                    .closing_notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                closeForm.errors
                                    .closing_notes
                            }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="closeForm.processing"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-error-500 px-5 text-sm font-medium text-white transition hover:bg-error-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            closeForm.processing
                                ? 'Closing...'
                                : 'Close Register'
                        }}
                    </button>
                </div>
            </form>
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
                    Recent Register Sessions
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Recently opened and closed cash
                    register sessions.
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
                                Session
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Opened
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Closed
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Expected
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actual
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Variance
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="session in recentSessions"
                            :key="session.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <p
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        session
                                            .session_number
                                    }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        session
                                            .transactions_count
                                    }}
                                    transactions
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300"
                            >
                                {{ session.opened_at }}

                                <p
                                    v-if="session.opener"
                                    class="mt-1 text-xs text-gray-400"
                                >
                                    {{ session.opener.name }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300"
                            >
                                {{
                                    session.closed_at ??
                                    '—'
                                }}

                                <p
                                    v-if="session.closer"
                                    class="mt-1 text-xs text-gray-400"
                                >
                                    {{ session.closer.name }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        sessionStatusClass(
                                            session.status,
                                        )
                                    "
                                >
                                    {{
                                        session.status_label
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        session
                                            .expected_closing_balance,
                                        session.currency,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    session
                                        .actual_closing_balance !==
                                    null
                                        ? formatAmount(
                                            session
                                                .actual_closing_balance,
                                            session.currency,
                                        )
                                        : '—'
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium"
                                :class="
                                    session.closing_variance ===
                                        null ||
                                    Number(
                                        session.closing_variance,
                                    ) === 0
                                        ? 'text-gray-700 dark:text-gray-300'
                                        : Number(
                                            session.closing_variance,
                                        ) > 0
                                            ? 'text-success-600 dark:text-success-400'
                                            : 'text-error-600 dark:text-error-400'
                                "
                            >
                                {{
                                    session
                                        .closing_variance !==
                                    null
                                        ? formatAmount(
                                            session
                                                .closing_variance,
                                            session.currency,
                                        )
                                        : '—'
                                }}
                            </td>
                        </tr>

                        <tr
                            v-if="
                                recentSessions.length ===
                                0
                            "
                        >
                            <td
                                colspan="7"
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No cash register sessions
                                have been created yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>