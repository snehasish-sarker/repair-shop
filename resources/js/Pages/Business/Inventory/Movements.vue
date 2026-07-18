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
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InventoryMovementFilters,
    InventoryMovementForm,
    InventoryMovementListItem,
    InventoryMovementsPageProps,
} from '@/types/inventory-movement'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InventoryMovementsPageProps>()

interface BusinessMovementPageProps {
    auth?: {
        business?: {
            currency?: string
        }
    }
}

const page =
    usePage<BusinessMovementPageProps>()

const currentDateTime = (): string => {
    const date = new Date()

    const localDate = new Date(
        date.getTime() -
        date.getTimezoneOffset() * 60000,
    )

    return localDate
        .toISOString()
        .slice(0, 16)
}

const form = useForm<InventoryMovementForm>({
    movement_type: null,
    quantity: '',
    unit_cost:
        props.inventoryItem.cost_price,
    reason: '',
    notes: '',
    occurred_at: currentDateTime(),
})

const filters =
    reactive<InventoryMovementFilters>({
        movement_type:
            props.filters.movement_type ??
            null,

        direction:
            props.filters.direction ??
            null,

        date_from:
            props.filters.date_from ?? '',

        date_to:
            props.filters.date_to ?? '',

        per_page:
            props.filters.per_page ?? 25,
    })

const businessCurrency =
    computed<string>(() => {
        return (
            page.props.auth
                ?.business
                ?.currency ??
            ''
        )
    })

const selectedMovementType =
    computed(() => {
        if (
            form.movement_type === null
        ) {
            return null
        }

        return (
            props.manualMovementTypes.find(
                (type) =>
                    type.value ===
                    form.movement_type,
            ) ?? null
        )
    })

const isStockOutMovement =
    computed<boolean>(() => {
        return [
            'stock_out',
            'adjustment_out',
        ].includes(
            form.movement_type ?? '',
        )
    })

const quantityAfterAdjustment =
    computed<number>(() => {
        const currentQuantity =
            Number(
                props.inventoryItem
                    .quantity,
            )

        const adjustmentQuantity =
            Number(form.quantity)

        if (
            !Number.isFinite(
                currentQuantity,
            ) ||
            !Number.isFinite(
                adjustmentQuantity,
            )
        ) {
            return currentQuantity || 0
        }

        if (
            isStockOutMovement.value
        ) {
            return (
                currentQuantity -
                adjustmentQuantity
            )
        }

        return (
            currentQuantity +
            adjustmentQuantity
        )
    })

const adjustmentTotalCost =
    computed<number>(() => {
        const quantity =
            Number(form.quantity)

        const unitCost =
            Number(form.unit_cost)

        if (
            !Number.isFinite(quantity) ||
            !Number.isFinite(unitCost)
        ) {
            return 0
        }

        return Math.max(
            0,
            quantity * unitCost,
        )
    })

const hasActiveFilters =
    computed<boolean>(() => {
        return (
            filters.movement_type !==
                null ||
            filters.direction !== null ||
            filters.date_from !== '' ||
            filters.date_to !== ''
        )
    })

const formatAmount = (
    amount: string | number | null,
): string => {
    if (
        amount === null ||
        amount === ''
    ) {
        return '—'
    }

    const numericAmount =
        Number(amount)

    if (
        !Number.isFinite(
            numericAmount,
        )
    ) {
        return String(amount)
    }

    const formatted =
        numericAmount.toLocaleString(
            undefined,
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            },
        )

    return businessCurrency.value
        ? `${businessCurrency.value} ${formatted}`
        : formatted
}

const formatQuantity = (
    quantity: string | number,
): string => {
    const numericQuantity =
        Number(quantity)

    if (
        !Number.isFinite(
            numericQuantity,
        )
    ) {
        return String(quantity)
    }

    return numericQuantity.toLocaleString(
        undefined,
        {
            minimumFractionDigits:
                Number.isInteger(
                    numericQuantity,
                )
                    ? 0
                    : 2,

            maximumFractionDigits: 2,
        },
    )
}

const stockStatusLabel =
    computed<string>(() => {
        if (
            props.inventoryItem
                .is_out_of_stock
        ) {
            return 'Out of stock'
        }

        if (
            props.inventoryItem
                .is_low_stock
        ) {
            return 'Low stock'
        }

        return 'In stock'
    })

const stockStatusClass =
    computed<string>(() => {
        if (
            props.inventoryItem
                .is_out_of_stock
        ) {
            return 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-400'
        }

        if (
            props.inventoryItem
                .is_low_stock
        ) {
            return 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400'
        }

        return 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
    })

const movementDirectionClass = (
    movement:
        InventoryMovementListItem,
): string => {
    if (
        movement.direction === 'in'
    ) {
        return 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
    }

    if (
        movement.direction === 'out'
    ) {
        return 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-400'
    }

    return 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-400'
}

const movementDirectionLabel = (
    movement:
        InventoryMovementListItem,
): string => {
    if (
        movement.direction === 'in'
    ) {
        return 'Stock In'
    }

    if (
        movement.direction === 'out'
    ) {
        return 'Stock Out'
    }

    return 'No Change'
}

const submitAdjustment =
    (): void => {
        form.post(
            `/business/inventory/${props.inventoryItem.id}/adjust`,
            {
                preserveScroll: true,

                onSuccess: () => {
                    form.reset()

                    form.unit_cost =
                        props.inventoryItem
                            .cost_price

                    form.occurred_at =
                        currentDateTime()
                },
            },
        )
    }

const applyFilters = (): void => {
    router.get(
        `/business/inventory/${props.inventoryItem.id}/movements`,
        {
            movement_type:
                filters.movement_type ??
                undefined,

            direction:
                filters.direction ??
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

const clearFilters = (): void => {
    filters.movement_type = null
    filters.direction = null
    filters.date_from = ''
    filters.date_to = ''
    filters.per_page = 25

    router.get(
        `/business/inventory/${props.inventoryItem.id}/movements`,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const visitPaginationLink = (
    url: string | null,
): void => {
    if (!url) {
        return
    }

    router.get(
        url,
        {},
        {
            preserveState: true,
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head
        :title="`${inventoryItem.name} Stock Movements`"
    />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <div
                    class="flex flex-wrap items-center gap-3"
                >
                    <h1
                        class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        Stock Movements
                    </h1>

                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            stockStatusClass
                        "
                    >
                        {{ stockStatusLabel }}
                    </span>
                </div>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    View and adjust stock for
                    {{ inventoryItem.name }}.
                </p>
            </div>

            <div
                class="flex flex-wrap gap-3"
            >
                <Link
                    :href="`/business/inventory/${inventoryItem.id}/edit`"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Edit Item
                </Link>

                <Link
                    href="/business/inventory"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Back to Inventory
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
                    Current quantity
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatQuantity(
                            inventoryItem.quantity,
                        )
                    }}
                    {{ inventoryItem.unit }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Reorder level
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatQuantity(
                            inventoryItem.reorder_level,
                        )
                    }}
                    {{ inventoryItem.unit }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Cost price
                </p>

                <p
                    class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            inventoryItem.cost_price,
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
                    Selling price
                </p>

                <p
                    class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            inventoryItem.selling_price,
                        )
                    }}
                </p>
            </div>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(340px,1fr)]"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Movement History
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Complete stock change audit
                        history for this item.
                    </p>
                </div>

                <form
                    class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                    @submit.prevent="
                        applyFilters
                    "
                >
                    <div
                        class="grid gap-4 md:grid-cols-2 xl:grid-cols-5"
                    >
                        <div>
                            <label
                                for="movement-filter-type"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Movement type
                            </label>

                            <select
                                id="movement-filter-type"
                                v-model="
                                    filters.movement_type
                                "
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            >
                                <option
                                    :value="null"
                                >
                                    All types
                                </option>

                                <option
                                    v-for="type in movementTypes"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label
                                for="movement-filter-direction"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Direction
                            </label>

                            <select
                                id="movement-filter-direction"
                                v-model="
                                    filters.direction
                                "
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            >
                                <option
                                    :value="null"
                                >
                                    All directions
                                </option>

                                <option
                                    v-for="option in directionOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label
                                for="movement-date-from"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Date from
                            </label>

                            <input
                                id="movement-date-from"
                                v-model="
                                    filters.date_from
                                "
                                type="date"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                            >
                        </div>

                        <div>
                            <label
                                for="movement-date-to"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Date to
                            </label>

                            <input
                                id="movement-date-to"
                                v-model="
                                    filters.date_to
                                "
                                type="date"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                            >
                        </div>

                        <div>
                            <label
                                for="movement-per-page"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Per page
                            </label>

                            <select
                                id="movement-per-page"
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
                        class="mt-4 flex flex-wrap justify-end gap-3"
                    >
                        <button
                            v-if="
                                hasActiveFilters
                            "
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            @click="
                                clearFilters
                            "
                        >
                            Clear
                        </button>

                        <button
                            type="submit"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                        >
                            Apply Filters
                        </button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr
                                class="border-b border-gray-200 dark:border-gray-800"
                            >
                                <th
                                    class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    Movement
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    Quantity
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    Before
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    After
                                </th>

                                <th
                                    class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    Cost
                                </th>

                                <th
                                    class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    Details
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="movement in movements.data"
                                :key="movement.id"
                                class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                            >
                                <td
                                    class="px-5 py-4 sm:px-6"
                                >
                                    <div
                                        class="font-medium text-gray-800 dark:text-white/90"
                                    >
                                        {{
                                            movement.movement_type_label
                                        }}
                                    </div>

                                    <span
                                        class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="
                                            movementDirectionClass(
                                                movement,
                                            )
                                        "
                                    >
                                        {{
                                            movementDirectionLabel(
                                                movement,
                                            )
                                        }}
                                    </span>

                                    <p
                                        class="mt-2 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            movement.occurred_at ??
                                            '—'
                                        }}
                                    </p>
                                </td>

                                <td
                                    class="px-5 py-4 text-right sm:px-6"
                                >
                                    <span
                                        class="font-semibold"
                                        :class="
                                            movement.direction ===
                                            'in'
                                                ? 'text-success-600 dark:text-success-400'
                                                : movement.direction ===
                                                    'out'
                                                    ? 'text-error-600 dark:text-error-400'
                                                    : 'text-gray-700 dark:text-gray-300'
                                        "
                                    >
                                        {{
                                            movement.direction ===
                                            'in'
                                                ? '+'
                                                : movement.direction ===
                                                    'out'
                                                    ? '-'
                                                    : ''
                                        }}{{
                                            formatQuantity(
                                                movement.absolute_quantity,
                                            )
                                        }}
                                    </span>

                                    <span
                                        class="ml-1 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            inventoryItem.unit
                                        }}
                                    </span>
                                </td>

                                <td
                                    class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300 sm:px-6"
                                >
                                    {{
                                        formatQuantity(
                                            movement.quantity_before,
                                        )
                                    }}
                                </td>

                                <td
                                    class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium text-gray-800 dark:text-white/90 sm:px-6"
                                >
                                    {{
                                        formatQuantity(
                                            movement.quantity_after,
                                        )
                                    }}
                                </td>

                                <td
                                    class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300 sm:px-6"
                                >
                                    <div>
                                        {{
                                            formatAmount(
                                                movement.total_cost,
                                            )
                                        }}
                                    </div>

                                    <p
                                        v-if="
                                            movement.unit_cost !==
                                            null
                                        "
                                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            formatAmount(
                                                movement.unit_cost,
                                            )
                                        }}
                                        each
                                    </p>
                                </td>

                                <td
                                    class="px-5 py-4 sm:px-6"
                                >
                                    <p
                                        v-if="
                                            movement.reason
                                        "
                                        class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        {{
                                            movement.reason
                                        }}
                                    </p>

                                    <p
                                        v-if="
                                            movement.notes
                                        "
                                        class="mt-1 max-w-xs text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            movement.notes
                                        }}
                                    </p>

                                    <p
                                        v-if="
                                            movement.created_by
                                        "
                                        class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        By
                                        {{
                                            movement.created_by
                                                .name
                                        }}
                                    </p>

                                    <p
                                        v-if="
                                            !movement.reason &&
                                            !movement.notes &&
                                            !movement.created_by
                                        "
                                        class="text-sm text-gray-400"
                                    >
                                        —
                                    </p>
                                </td>
                            </tr>

                            <tr
                                v-if="
                                    movements.data
                                        .length === 0
                                "
                            >
                                <td
                                    colspan="6"
                                    class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400 sm:px-6"
                                >
                                    No stock movements
                                    found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="
                        movements.meta.total > 0
                    "
                    class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                >
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400"
                    >
                        Showing
                        {{ movements.meta.from }}
                        to
                        {{ movements.meta.to }}
                        of
                        {{ movements.meta.total }}
                        movements
                    </p>

                    <div
                        class="flex items-center gap-2"
                    >
                        <button
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            :disabled="
                                !movements.links
                                    .prev
                            "
                            @click="
                                visitPaginationLink(
                                    movements.links
                                        .prev,
                                )
                            "
                        >
                            Previous
                        </button>

                        <span
                            class="px-2 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Page
                            {{
                                movements.meta
                                    .current_page
                            }}
                            of
                            {{
                                movements.meta
                                    .last_page
                            }}
                        </span>

                        <button
                            type="button"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            :disabled="
                                !movements.links
                                    .next
                            "
                            @click="
                                visitPaginationLink(
                                    movements.links
                                        .next,
                                )
                            "
                        >
                            Next
                        </button>
                    </div>
                </div>
            </div>

            <div>
                <form
                    class="sticky top-6 space-y-5 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
                    @submit.prevent="
                        submitAdjustment
                    "
                >
                    <div>
                        <h2
                            class="text-lg font-medium text-gray-800 dark:text-white/90"
                        >
                            Adjust Stock
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Add or remove inventory
                            quantity manually.
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_type"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Movement type
                            <span
                                class="text-error-500"
                            >
                                *
                            </span>
                        </label>

                        <select
                            id="movement_type"
                            v-model="
                                form.movement_type
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.movement_type
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                :value="null"
                            >
                                Select movement
                            </option>

                            <option
                                v-for="type in manualMovementTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors
                                    .movement_type
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .movement_type
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Quantity
                            <span
                                class="text-error-500"
                            >
                                *
                            </span>
                        </label>

                        <input
                            id="movement_quantity"
                            v-model="form.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            :placeholder="`Quantity in ${inventoryItem.unit}`"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.quantity
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.quantity
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.quantity
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_unit_cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit cost
                        </label>

                        <input
                            id="movement_unit_cost"
                            v-model="form.unit_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.unit_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.unit_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.unit_cost
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_occurred_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Movement date
                        </label>

                        <input
                            id="movement_occurred_at"
                            v-model="
                                form.occurred_at
                            "
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.occurred_at
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors
                                    .occurred_at
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .occurred_at
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_reason"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Reason
                        </label>

                        <input
                            id="movement_reason"
                            v-model="form.reason"
                            type="text"
                            maxlength="255"
                            placeholder="Example: Physical stock correction"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.reason
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.reason
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.reason
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="movement_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="movement_notes"
                            v-model="form.notes"
                            rows="3"
                            placeholder="Additional movement details"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                form.errors.notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.notes }}
                        </p>
                    </div>

                    <div
                        class="space-y-3 rounded-xl bg-gray-50 p-4 text-sm dark:bg-white/[0.03]"
                    >
                        <div
                            class="flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Movement
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    selectedMovementType
                                        ?.label ??
                                    'Not selected'
                                }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Quantity after
                            </span>

                            <span
                                class="font-medium"
                                :class="
                                    quantityAfterAdjustment <
                                    0
                                        ? 'text-error-500'
                                        : 'text-gray-800 dark:text-white/90'
                                "
                            >
                                {{
                                    formatQuantity(
                                        quantityAfterAdjustment,
                                    )
                                }}
                                {{ inventoryItem.unit }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Total cost
                            </span>

                            <span
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        adjustmentTotalCost,
                                    )
                                }}
                            </span>
                        </div>
                    </div>

                    <p
                        v-if="
                            quantityAfterAdjustment <
                            0
                        "
                        class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-700 dark:bg-error-500/10 dark:text-error-400"
                    >
                        This adjustment would reduce
                        stock below zero.
                    </p>

                    <button
                        type="submit"
                        class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="
                            form.processing ||
                            form.movement_type ===
                                null ||
                            quantityAfterAdjustment <
                                0
                        "
                    >
                        {{
                            form.processing
                                ? 'Saving...'
                                : 'Save Stock Adjustment'
                        }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>