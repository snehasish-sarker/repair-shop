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
    InventoryPurchaseIndexPageProps,
    InventoryPurchaseListItem,
    InventoryPurchaseStatus,
} from '@/types/inventory-purchase'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InventoryPurchaseIndexPageProps>()

const page = usePage()

interface FilterState {
    search: string
    status: InventoryPurchaseStatus | ''
    supplier_id: number | null
    date_from: string
    date_to: string
    per_page: number
}

const filters = reactive<FilterState>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    supplier_id:
        props.filters.supplier_id ?? null,
    date_from:
        props.filters.date_from ?? '',
    date_to:
        props.filters.date_to ?? '',
    per_page:
        props.filters.per_page ?? 10,
})

const deletingPurchaseId =
    ref<number | null>(null)

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const permissions = computed<string[]>(() => {
    return Array.isArray(
        page.props.auth.permissions,
    )
        ? page.props.auth.permissions
        : []
})

const isOwner = computed<boolean>(() => {
    return Boolean(
        page.props.auth.is_owner,
    )
})

const businessCurrency =
    computed<string>(() => {
        const currency =
            page.props.auth.business?.currency

        return typeof currency === 'string'
            ? currency
            : ''
    })

const hasPermission = (
    permission: string,
): boolean => {
    return (
        isOwner.value ||
        permissions.value.includes(
            permission,
        )
    )
}

const canCreate = computed<boolean>(() => {
    return hasPermission(
        'inventory.create',
    )
})

const canUpdate = computed<boolean>(() => {
    return hasPermission(
        'inventory.update',
    )
})

const canDelete = computed<boolean>(() => {
    return hasPermission(
        'inventory.delete',
    )
})

const hasActions = computed<boolean>(() => {
    return (
        canUpdate.value ||
        canDelete.value
    )
})

const loadPurchases = (): void => {
    router.get(
        '/business/inventory-purchases',
        {
            search:
                filters.search.trim() ||
                undefined,

            status:
                filters.status ||
                undefined,

            supplier_id:
                filters.supplier_id ??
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

watch(
    [
        () => filters.search,
        () => filters.status,
        () => filters.supplier_id,
        () => filters.date_from,
        () => filters.date_to,
        () => filters.per_page,
    ],
    () => {
        if (filterTimeout !== null) {
            clearTimeout(filterTimeout)
        }

        filterTimeout = setTimeout(
            () => {
                loadPurchases()
            },
            filters.search.trim() !== ''
                ? 400
                : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.supplier_id = null
    filters.date_from = ''
    filters.date_to = ''
    filters.per_page = 10
}

const deletePurchase = (
    purchase: InventoryPurchaseListItem,
): void => {
    if (purchase.status !== 'draft') {
        return
    }

    const confirmed = window.confirm(
        `Delete purchase "${purchase.purchase_number}"? This action cannot be undone.`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/inventory-purchases/${purchase.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingPurchaseId.value =
                    purchase.id
            },

            onFinish: () => {
                deletingPurchaseId.value =
                    null
            },
        },
    )
}

const supplierLabel = (
    supplier: InventoryPurchaseIndexPageProps[
        'suppliers'
    ][number],
): string => {
    const contact =
        supplier.phone ??
        supplier.email

    return contact
        ? `${supplier.name} — ${contact}`
        : supplier.name
}

const formatAmount = (
    amount: string | number,
): string => {
    const numericAmount =
        Number(amount)

    if (
        !Number.isFinite(
            numericAmount,
        )
    ) {
        return String(amount)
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
            minimumFractionDigits: 0,
            maximumFractionDigits: 3,
        },
    )
}

const statusClass = (
    status: InventoryPurchaseStatus,
): string => {
    const classes: Record<
        InventoryPurchaseStatus,
        string
    > = {
        draft:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        ordered:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        partially_received:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        received:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        cancelled:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
}

const receivedPercentage = (
    purchase: InventoryPurchaseListItem,
): number => {
    const ordered = Number(
        purchase.ordered_quantity,
    )

    const received = Number(
        purchase.received_quantity,
    )

    if (
        !Number.isFinite(ordered) ||
        !Number.isFinite(received) ||
        ordered <= 0
    ) {
        return 0
    }

    return Math.min(
        100,
        Math.max(
            0,
            (received / ordered) * 100,
        ),
    )
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Inventory Purchases" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Inventory Purchases
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage supplier purchase orders
                    and received inventory.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/inventory-purchases/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Create Purchase
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-2 xl:grid-cols-6"
            >
                <div class="xl:col-span-2">
                    <label
                        for="purchase_search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="purchase_search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Purchase, invoice or supplier"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="purchase_status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="purchase_status"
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
                        for="purchase_supplier"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Supplier
                    </label>

                    <select
                        id="purchase_supplier"
                        v-model.number="
                            filters.supplier_id
                        "
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option :value="null">
                            All suppliers
                        </option>

                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="supplier.id"
                        >
                            {{
                                supplierLabel(
                                    supplier,
                                )
                            }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="purchase_date_from"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date from
                    </label>

                    <input
                        id="purchase_date_from"
                        v-model="filters.date_from"
                        type="date"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="purchase_date_to"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Date to
                    </label>

                    <input
                        id="purchase_date_to"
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
                        for="purchase_per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <select
                        id="purchase_per_page"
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

                <div
                    class="flex items-end xl:col-span-5"
                >
                    <button
                        type="button"
                        class="text-sm font-medium text-gray-600 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                        @click="clearFilters"
                    >
                        Clear filters
                    </button>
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
                                Purchase
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Supplier
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Dates
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Items received
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Created by
                            </th>

                            <th
                                v-if="hasActions"
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="purchase in purchases.data"
                            :key="purchase.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        purchase.purchase_number
                                    }}
                                </div>

                                <div
                                    v-if="
                                        purchase.invoice_number
                                    "
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Invoice:
                                    {{
                                        purchase.invoice_number
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    {{
                                        purchase.items_count
                                    }}
                                    item{{
                                        purchase.items_count ===
                                        1
                                            ? ''
                                            : 's'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        purchase.supplier_name
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClass(
                                            purchase.status,
                                        )
                                    "
                                >
                                    {{
                                        purchase.status_label
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-400"
                            >
                                <div>
                                    Purchase:
                                    {{
                                        purchase.purchase_date ??
                                        '—'
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-500"
                                >
                                    Expected:
                                    {{
                                        purchase.expected_delivery_date ??
                                        '—'
                                    }}
                                </div>
                            </td>

                            <td class="min-w-48 px-5 py-4">
                                <div
                                    class="flex items-center justify-between gap-3 text-sm"
                                >
                                    <span
                                        class="text-gray-700 dark:text-gray-300"
                                    >
                                        {{
                                            formatQuantity(
                                                purchase.received_quantity,
                                            )
                                        }}
                                        /
                                        {{
                                            formatQuantity(
                                                purchase.ordered_quantity,
                                            )
                                        }}
                                    </span>

                                    <span
                                        class="text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            receivedPercentage(
                                                purchase,
                                            ).toFixed(0)
                                        }}%
                                    </span>
                                </div>

                                <div
                                    class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"
                                >
                                    <div
                                        class="h-full rounded-full bg-brand-500 transition-all"
                                        :style="{
                                            width: `${receivedPercentage(
                                                purchase,
                                            )}%`,
                                        }"
                                    />
                                </div>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        purchase.total,
                                    )
                                }}
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-600 dark:text-gray-400"
                            >
                                <div>
                                    {{
                                        purchase.created_by
                                            ?.name ??
                                        '—'
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    {{
                                        purchase.created_at ??
                                        '—'
                                    }}
                                </div>
                            </td>

                            <td
                                v-if="hasActions"
                                class="px-5 py-4"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/inventory-purchases/${purchase.id}/edit`"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                    >
                                        {{
                                            purchase.is_editable
                                                ? 'Edit'
                                                : 'Open'
                                        }}
                                    </Link>

                                    <button
                                        v-if="
                                            canDelete &&
                                            purchase.status ===
                                                'draft'
                                        "
                                        type="button"
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingPurchaseId ===
                                            purchase.id
                                        "
                                        @click="
                                            deletePurchase(
                                                purchase,
                                            )
                                        "
                                    >
                                        {{
                                            deletingPurchaseId ===
                                            purchase.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                purchases.data.length ===
                                0
                            "
                        >
                            <td
                                :colspan="
                                    hasActions ? 8 : 7
                                "
                                class="px-5 py-12 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No inventory purchases
                                    found.
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Create a purchase or
                                    change the current
                                    filters.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ purchases.meta.from ?? 0 }}
                    to
                    {{ purchases.meta.to ?? 0 }}
                    of
                    {{ purchases.meta.total }}
                    purchases
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="purchases.links.previous"
                        :href="
                            purchases.links.previous
                        "
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-4 text-sm font-medium text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Previous
                    </span>

                    <span
                        class="px-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{
                            purchases.meta
                                .current_page
                        }}
                        of
                        {{
                            purchases.meta
                                .last_page
                        }}
                    </span>

                    <Link
                        v-if="purchases.links.next"
                        :href="purchases.links.next"
                        preserve-state
                        preserve-scroll
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <span
                        v-else
                        class="inline-flex h-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-4 text-sm font-medium text-gray-400 dark:border-gray-800 dark:text-gray-600"
                    >
                        Next
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>