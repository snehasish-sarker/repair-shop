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
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InventoryFilters,
    InventoryIndexPageProps,
    InventoryItemListItem,
    InventoryItemStatus,
} from '@/types/inventory'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<InventoryIndexPageProps>()

interface AuthenticatedUser {
    user_type?: string
    permissions?: string[]
}

interface BusinessAuthPageProps {
    auth?: {
        user?: AuthenticatedUser

        business?: {
            currency?: string
        }
    }
}

const page = usePage<BusinessAuthPageProps>()

const deletingItemId = ref<number | null>(
    null,
)

const filters = reactive<InventoryFilters>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? null,
    category:
        props.filters.category ?? null,
    stock: props.filters.stock ?? null,
    per_page:
        props.filters.per_page ?? 10,
})

const businessCurrency = computed<string>(() => {
    return (
        page.props.auth?.business?.currency ??
        ''
    )
})

const isOwner = computed<boolean>(() => {
    return (
        page.props.auth?.user?.user_type ===
        'owner'
    )
})

const userPermissions = computed<string[]>(() => {
    return (
        page.props.auth?.user?.permissions ??
        []
    )
})

const can = (
    permission: string,
): boolean => {
    return (
        isOwner.value ||
        userPermissions.value.includes(
            permission,
        )
    )
}

const hasActions = computed<boolean>(() => {
    return (
        can('inventory.adjust') ||
        can('inventory.update') ||
        can('inventory.delete')
    )
})

const hasActiveFilters = computed<boolean>(() => {
    return (
        filters.search.trim() !== '' ||
        filters.status !== null ||
        filters.category !== null ||
        filters.stock !== null
    )
})

const filterRequest = (): void => {
    router.get(
        '/business/inventory',
        {
            search:
                filters.search.trim() ||
                undefined,

            status:
                filters.status ?? undefined,

            category:
                filters.category ??
                undefined,

            stock:
                filters.stock ?? undefined,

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

let searchTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

watch(
    () => filters.search,
    () => {
        if (searchTimeout !== null) {
            clearTimeout(searchTimeout)
        }

        searchTimeout = setTimeout(
            filterRequest,
            400,
        )
    },
)

watch(
    [
        () => filters.status,
        () => filters.category,
        () => filters.stock,
        () => filters.per_page,
    ],
    () => {
        filterRequest()
    },
)

const clearFilters = (): void => {
    if (searchTimeout !== null) {
        clearTimeout(searchTimeout)

        searchTimeout = null
    }

    filters.search = ''
    filters.status = null
    filters.category = null
    filters.stock = null
    filters.per_page = 10

    router.get(
        '/business/inventory',
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const formatAmount = (
    amount: string | number,
): string => {
    const numericAmount = Number(amount)

    if (!Number.isFinite(numericAmount)) {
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
    const numericQuantity = Number(quantity)

    if (!Number.isFinite(numericQuantity)) {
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

const statusLabel = (
    status: InventoryItemStatus,
): string => {
    return status === 'active'
        ? 'Active'
        : 'Inactive'
}

const statusClass = (
    status: InventoryItemStatus,
): string => {
    return status === 'active'
        ? 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
        : 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-400'
}

const stockLabel = (
    item: InventoryItemListItem,
): string => {
    if (item.is_out_of_stock) {
        return 'Out of stock'
    }

    if (item.is_low_stock) {
        return 'Low stock'
    }

    return 'In stock'
}

const stockClass = (
    item: InventoryItemListItem,
): string => {
    if (item.is_out_of_stock) {
        return 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-400'
    }

    if (item.is_low_stock) {
        return 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400'
    }

    return 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
}

const deleteItem = (
    item: InventoryItemListItem,
): void => {
    const confirmed = window.confirm(
        `Delete "${item.name}" from inventory?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/inventory/${item.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingItemId.value =
                    item.id
            },

            onFinish: () => {
                deletingItemId.value =
                    null
            },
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
    <Head title="Inventory" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Inventory
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage repair parts,
                    accessories, stock quantities,
                    and pricing.
                </p>
            </div>

            <Link
                v-if="can('inventory.create')"
                href="/business/inventory/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Inventory Item
            </Link>
        </div>

        <div
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Total items
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ summary.total_items }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Active items
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ summary.active_items }}
                </p>
            </div>

            <button
                type="button"
                class="rounded-2xl border border-gray-200 bg-white p-5 text-left transition hover:border-warning-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-warning-500/50"
                @click="
                    filters.stock = 'low_stock'
                "
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Low stock
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-warning-600 dark:text-warning-400"
                >
                    {{ summary.low_stock_items }}
                </p>
            </button>

            <button
                type="button"
                class="rounded-2xl border border-gray-200 bg-white p-5 text-left transition hover:border-error-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-error-500/50"
                @click="
                    filters.stock =
                        'out_of_stock'
                "
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Out of stock
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-error-600 dark:text-error-400"
                >
                    {{
                        summary.out_of_stock_items
                    }}
                </p>
            </button>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Stock value
                </p>

                <p
                    class="mt-2 text-xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{
                        formatAmount(
                            summary.stock_value,
                        )
                    }}
                </p>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
            >
                <div
                    class="grid gap-4 md:grid-cols-2 xl:grid-cols-6"
                >
                    <div
                        class="md:col-span-2 xl:col-span-2"
                    >
                        <label
                            for="inventory-search"
                            class="sr-only"
                        >
                            Search inventory
                        </label>

                        <input
                            id="inventory-search"
                            v-model="filters.search"
                            type="search"
                            autocomplete="off"
                            placeholder="Search name, SKU, barcode, brand..."
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="inventory-status"
                            class="sr-only"
                        >
                            Filter by status
                        </label>

                        <select
                            id="inventory-status"
                            v-model="filters.status"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="null">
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
                            for="inventory-category"
                            class="sr-only"
                        >
                            Filter by category
                        </label>

                        <select
                            id="inventory-category"
                            v-model="
                                filters.category
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="null">
                                All categories
                            </option>

                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            >
                                {{ category }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="inventory-stock"
                            class="sr-only"
                        >
                            Filter by stock
                        </label>

                        <select
                            id="inventory-stock"
                            v-model="filters.stock"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="null">
                                All stock
                            </option>

                            <option
                                v-for="stockOption in stockOptions"
                                :key="
                                    stockOption.value
                                "
                                :value="
                                    stockOption.value
                                "
                            >
                                {{
                                    stockOption.label
                                }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="inventory-per-page"
                            class="sr-only"
                        >
                            Items per page
                        </label>

                        <select
                            id="inventory-per-page"
                            v-model.number="
                                filters.per_page
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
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
                    </div>
                </div>

                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="mt-4 text-sm font-medium text-brand-500 hover:text-brand-600"
                    @click="clearFilters"
                >
                    Clear all filters
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Item
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Category
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Stock
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Cost
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Selling price
                            </th>

                            <th
                                class="px-5 py-3 text-center text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Status
                            </th>

                            <th
                                v-if="hasActions"
                                class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:px-6"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in inventoryItems.data"
                            :key="item.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td
                                class="px-5 py-4 sm:px-6"
                            >
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ item.name }}
                                </div>

                                <div
                                    class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    <span
                                        v-if="item.sku"
                                    >
                                        SKU:
                                        {{ item.sku }}
                                    </span>

                                    <span
                                        v-if="
                                            item.barcode
                                        "
                                    >
                                        Barcode:
                                        {{ item.barcode }}
                                    </span>

                                    <span
                                        v-if="item.brand"
                                    >
                                        Brand:
                                        {{ item.brand }}
                                    </span>
                                </div>

                                <p
                                    v-if="
                                        item.description
                                    "
                                    class="mt-2 max-w-md text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        item.description
                                    }}
                                </p>
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300 sm:px-6"
                            >
                                {{
                                    item.category ??
                                    '—'
                                }}
                            </td>

                            <td
                                class="px-5 py-4 text-right sm:px-6"
                            >
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        formatQuantity(
                                            item.quantity,
                                        )
                                    }}
                                    {{ item.unit }}
                                </div>

                                <span
                                    class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        stockClass(item)
                                    "
                                >
                                    {{
                                        stockLabel(item)
                                    }}
                                </span>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Reorder:
                                    {{
                                        formatQuantity(
                                            item.reorder_level,
                                        )
                                    }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-700 dark:text-gray-300 sm:px-6"
                            >
                                {{
                                    formatAmount(
                                        item.cost_price,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium text-gray-800 dark:text-white/90 sm:px-6"
                            >
                                {{
                                    formatAmount(
                                        item.selling_price,
                                    )
                                }}
                            </td>

                            <td
                                class="px-5 py-4 text-center sm:px-6"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClass(
                                            item.status,
                                        )
                                    "
                                >
                                    {{
                                        statusLabel(
                                            item.status,
                                        )
                                    }}
                                </span>
                            </td>

                            <td
                                v-if="hasActions"
                                class="px-5 py-4 sm:px-6"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="
                                            can(
                                                'inventory.adjust',
                                            )
                                        "
                                        :href="`/business/inventory/${item.id}/movements`"
                                        class="text-sm font-medium text-success-600 hover:text-success-700 dark:text-success-400 dark:hover:text-success-300"
                                    >
                                        Stock
                                    </Link>

                                    <Link
                                        v-if="
                                            can(
                                                'inventory.update',
                                            )
                                        "
                                        :href="`/business/inventory/${item.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        v-if="
                                            can(
                                                'inventory.delete',
                                            )
                                        "
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingItemId ===
                                            item.id
                                        "
                                        @click="
                                            deleteItem(
                                                item,
                                            )
                                        "
                                    >
                                        {{
                                            deletingItemId ===
                                            item.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                inventoryItems.data
                                    .length === 0
                            "
                        >
                            <td
                                :colspan="
                                    hasActions
                                        ? 7
                                        : 6
                                "
                                class="px-5 py-12 text-center sm:px-6"
                            >
                                <p
                                    class="text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No inventory items
                                    found.
                                </p>

                                <Link
                                    v-if="
                                        can(
                                            'inventory.create',
                                        )
                                    "
                                    href="/business/inventory/create"
                                    class="mt-3 inline-flex text-sm font-medium text-brand-500 hover:text-brand-600"
                                >
                                    Add your first item
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="
                    inventoryItems.meta.total >
                    0
                "
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ inventoryItems.meta.from }}
                    to
                    {{ inventoryItems.meta.to }}
                    of
                    {{ inventoryItems.meta.total }}
                    items
                </p>

                <div
                    class="flex items-center gap-2"
                >
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                        :disabled="
                            !inventoryItems.links
                                .prev
                        "
                        @click="
                            visitPaginationLink(
                                inventoryItems.links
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
                            inventoryItems.meta
                                .current_page
                        }}
                        of
                        {{
                            inventoryItems.meta
                                .last_page
                        }}
                    </span>

                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                        :disabled="
                            !inventoryItems.links
                                .next
                        "
                        @click="
                            visitPaginationLink(
                                inventoryItems.links
                                    .next,
                            )
                        "
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>