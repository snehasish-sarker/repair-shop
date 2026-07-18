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
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'
import InventoryPurchaseReceivingSection from './Partials/InventoryPurchaseReceivingSection.vue'

import type {
    InventoryPurchaseEditForm,
    InventoryPurchaseEditPageProps,
    InventoryPurchaseInventoryItemOption,
    InventoryPurchaseItemForm,
    InventoryPurchaseItemLine,
    InventoryPurchaseSupplierOption,
    InventoryPurchaseStatus,
} from '@/types/inventory-purchase'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InventoryPurchaseEditPageProps>()

const page = usePage()

const purchaseForm =
    useForm<InventoryPurchaseEditForm>({
        supplier_id:
            props.purchase.supplier_id,

        invoice_number:
            props.purchase.invoice_number ?? '',

        status:
            props.purchase.status,

        purchase_date:
            props.purchase.purchase_date,

        expected_delivery_date:
            props.purchase
                .expected_delivery_date ?? '',

        discount:
            props.purchase.discount,

        tax:
            props.purchase.tax,

        shipping_cost:
            props.purchase.shipping_cost,

        notes:
            props.purchase.notes ?? '',
    })

const itemForm =
    useForm<InventoryPurchaseItemForm>({
        inventory_item_id: null,
        quantity: '1.000',
        unit_cost: '',
        discount: '0.00',
        notes: '',
    })

const editingPurchaseItemId =
    ref<number | null>(null)

const deletingPurchaseItemId =
    ref<number | null>(null)

const cancellingPurchase =
    ref<boolean>(false)

const businessCurrency =
    computed<string>(() => {
        const currency =
            page.props.auth.business?.currency

        return typeof currency === 'string'
            ? currency
            : ''
    })

const selectedSupplier = computed<
    InventoryPurchaseSupplierOption | null
>(() => {
    if (
        purchaseForm.supplier_id === null
    ) {
        return null
    }

    return props.suppliers.find(
        (supplier) =>
            supplier.id ===
            purchaseForm.supplier_id,
    ) ?? null
})

const selectedInventoryItem = computed<
    InventoryPurchaseInventoryItemOption | null
>(() => {
    if (
        itemForm.inventory_item_id === null
    ) {
        return null
    }

    return props.inventoryItems.find(
        (inventoryItem) =>
            inventoryItem.id ===
            itemForm.inventory_item_id,
    ) ?? null
})

const addedInventoryItemIds =
    computed<number[]>(() => {
        return props.purchaseItems
            .map(
                (item) =>
                    item.inventory_item_id,
            )
            .filter(
                (inventoryItemId):
                    inventoryItemId is number =>
                    inventoryItemId !== null,
            )
    })

const itemsDiscountTotal =
    computed<number>(() => {
        return props.purchaseItems.reduce(
            (
                total,
                item,
            ) => {
                const discount = Number(
                    item.discount,
                )

                return total + (
                    Number.isFinite(discount)
                        ? discount
                        : 0
                )
            },
            0,
        )
    })

const purchasePreviewTotal =
    computed<number>(() => {
        const subtotal = Number(
            props.purchaseTotals.subtotal,
        )

        const purchaseDiscount = Number(
            purchaseForm.discount,
        )

        const tax = Number(
            purchaseForm.tax,
        )

        const shippingCost = Number(
            purchaseForm.shipping_cost,
        )

        const safeSubtotal =
            Number.isFinite(subtotal)
                ? subtotal
                : 0

        const safePurchaseDiscount =
            Number.isFinite(
                purchaseDiscount,
            )
                ? Math.max(
                    0,
                    purchaseDiscount,
                )
                : 0

        const safeTax =
            Number.isFinite(tax)
                ? Math.max(0, tax)
                : 0

        const safeShippingCost =
            Number.isFinite(
                shippingCost,
            )
                ? Math.max(
                    0,
                    shippingCost,
                )
                : 0

        return Math.max(
            0,
            safeSubtotal -
                itemsDiscountTotal.value -
                safePurchaseDiscount +
                safeTax +
                safeShippingCost,
        )
    })

const itemSubtotal =
    computed<number>(() => {
        const quantity = Number(
            itemForm.quantity,
        )

        const unitCost = Number(
            itemForm.unit_cost,
        )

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

const itemDiscount =
    computed<number>(() => {
        const discount = Number(
            itemForm.discount,
        )

        if (
            !Number.isFinite(discount)
        ) {
            return 0
        }

        return Math.min(
            Math.max(
                0,
                discount,
            ),
            itemSubtotal.value,
        )
    })

const itemTotal = computed<number>(() => {
    return Math.max(
        0,
        itemSubtotal.value -
            itemDiscount.value,
    )
})

watch(
    () => itemForm.inventory_item_id,
    (inventoryItemId) => {
        if (
            editingPurchaseItemId.value
            !== null
        ) {
            return
        }

        if (inventoryItemId === null) {
            itemForm.unit_cost = ''

            return
        }

        const inventoryItem =
            props.inventoryItems.find(
                (item) =>
                    item.id ===
                    inventoryItemId,
            )

        if (!inventoryItem) {
            return
        }

        itemForm.quantity = '1.000'

        itemForm.unit_cost =
            inventoryItem.cost_price

        itemForm.discount = '0.00'
    },
)

const supplierLabel = (
    supplier: InventoryPurchaseSupplierOption,
): string => {
    const contact =
        supplier.phone ??
        supplier.email ??
        supplier.contact_person

    return contact
        ? `${supplier.name} — ${contact}`
        : supplier.name
}

const inventoryItemLabel = (
    item: InventoryPurchaseInventoryItemOption,
): string => {
    const identifiers = [
        item.sku,
        item.brand,
    ].filter(Boolean)

    if (identifiers.length === 0) {
        return item.name
    }

    return `${item.name} (${identifiers.join(' · ')})`
}

const formatAmount = (
    amount: string | number,
): string => {
    const numericAmount = Number(amount)

    if (
        !Number.isFinite(
            numericAmount,
        )
    ) {
        return businessCurrency.value
            ? `${businessCurrency.value} 0.00`
            : '0.00'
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

const submitPurchase = (): void => {
    if (!props.purchase.is_editable) {
        return
    }

    purchaseForm.put(
        `/business/inventory-purchases/${props.purchase.id}`,
        {
            preserveScroll: true,
        },
    )
}

const cancelPurchase = (): void => {
    if (
        !props.purchase.is_cancellable ||
        cancellingPurchase.value
    ) {
        return
    }

    const confirmed = window.confirm(
        `Cancel purchase "${props.purchase.purchase_number}"? This purchase can no longer be edited or received afterward.`,
    )

    if (!confirmed) {
        return
    }

    router.post(
        `/business/inventory-purchases/${props.purchase.id}/cancel`,
        {},
        {
            preserveScroll: true,

            onStart: (): void => {
                cancellingPurchase.value = true
            },

            onFinish: (): void => {
                cancellingPurchase.value = false
            },
        },
    )
}

const resetItemForm = (): void => {
    editingPurchaseItemId.value = null

    itemForm.reset()

    itemForm.inventory_item_id = null
    itemForm.quantity = '1.000'
    itemForm.unit_cost = ''
    itemForm.discount = '0.00'
    itemForm.notes = ''

    itemForm.clearErrors()
}

const editPurchaseItem = (
    item: InventoryPurchaseItemLine,
): void => {
    editingPurchaseItemId.value =
        item.id

    itemForm.clearErrors()

    itemForm.inventory_item_id =
        item.inventory_item_id

    itemForm.quantity =
        item.quantity

    itemForm.unit_cost =
        item.unit_cost

    itemForm.discount =
        item.discount

    itemForm.notes =
        item.notes ?? ''
}

const submitPurchaseItem = (): void => {
    if (!props.purchase.is_editable) {
        return
    }

    if (
        editingPurchaseItemId.value ===
        null
    ) {
        itemForm.post(
            `/business/inventory-purchases/${props.purchase.id}/items`,
            {
                preserveScroll: true,

                onSuccess: () => {
                    resetItemForm()
                },
            },
        )

        return
    }

    itemForm.put(
        `/business/inventory-purchases/${props.purchase.id}/items/${editingPurchaseItemId.value}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                resetItemForm()
            },
        },
    )
}

const deletePurchaseItem = (
    item: InventoryPurchaseItemLine,
): void => {
    if (
        !props.purchase.is_editable ||
        Number(item.received_quantity) > 0
    ) {
        return
    }

    const confirmed = window.confirm(
        `Remove "${item.item_name}" from this purchase?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/inventory-purchases/${props.purchase.id}/items/${item.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingPurchaseItemId.value =
                    item.id
            },

            onFinish: () => {
                deletingPurchaseItemId.value =
                    null
            },

            onSuccess: () => {
                if (
                    editingPurchaseItemId.value ===
                    item.id
                ) {
                    resetItemForm()
                }
            },
        },
    )
}
</script>

<template>
    <Head
        :title="`Edit ${purchase.purchase_number}`"
    />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <div
                    class="flex flex-wrap items-center gap-3"
                >
                    <h1
                        class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        Inventory Purchase
                    </h1>

                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            statusClass(
                                purchase.status,
                            )
                        "
                    >
                        {{ purchase.status_label }}
                    </span>
                </div>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    {{ purchase.purchase_number }}
                    · {{ purchase.supplier_name }}
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <button
                    v-if="purchase.is_cancellable"
                    type="button"
                    :disabled="cancellingPurchase"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-error-300 px-4 text-sm font-medium text-error-600 transition hover:bg-error-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-error-500/40 dark:text-error-400 dark:hover:bg-error-500/10"
                    @click="cancelPurchase"
                >
                    {{
                        cancellingPurchase
                            ? 'Cancelling...'
                            : 'Cancel Purchase'
                    }}
                </button>

                <Link
                    href="/business/inventory-purchases"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Back to Purchases
                </Link>
            </div>
        </div>

        <div
            v-if="!purchase.is_editable"
            class="rounded-2xl border border-blue-light-200 bg-blue-light-50 p-5 dark:border-blue-light-500/20 dark:bg-blue-light-500/10"
        >
            <h2
                class="font-medium text-blue-light-800 dark:text-blue-light-300"
            >
                Purchase details are locked
            </h2>

            <p
                class="mt-1 text-sm text-blue-light-700 dark:text-blue-light-400"
            >
                This purchase can no longer be edited
                because it has been received, partially
                received, or cancelled.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submitPurchase"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h2
                            class="text-lg font-medium text-gray-800 dark:text-white/90"
                        >
                            Purchase information
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Update the supplier, status,
                            invoice and purchase dates.
                        </p>
                    </div>

                    <span
                        class="text-sm font-medium text-gray-500 dark:text-gray-400"
                    >
                        {{ purchase.purchase_number }}
                    </span>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="supplier_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Supplier

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="supplier_id"
                            v-model.number="
                                purchaseForm.supplier_id
                            "
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                purchaseForm.errors
                                    .supplier_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select supplier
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

                        <p
                            v-if="
                                purchaseForm.errors
                                    .supplier_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors
                                    .supplier_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_number"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Supplier invoice number
                        </label>

                        <input
                            id="invoice_number"
                            v-model="
                                purchaseForm.invoice_number
                            "
                            type="text"
                            maxlength="255"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors
                                    .invoice_number
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                purchaseForm.errors
                                    .invoice_number
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors
                                    .invoice_number
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_status"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Status

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            v-if="purchase.is_editable"
                            id="purchase_status"
                            v-model="
                                purchaseForm.status
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                purchaseForm.errors.status
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="status in statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </option>
                        </select>

                        <div
                            v-else
                            class="flex h-11 items-center rounded-lg border border-gray-300 bg-gray-50 px-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-white/[0.03] dark:text-gray-300"
                        >
                            {{ purchase.status_label }}
                        </div>

                        <p
                            v-if="
                                purchaseForm.errors.status
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors.status
                            }}
                        </p>

                        <p
                            v-if="
                                purchase.is_editable &&
                                purchaseItems.length === 0
                            "
                            class="mt-1.5 text-xs text-warning-600 dark:text-warning-400"
                        >
                            Add at least one item before
                            marking this purchase as ordered.
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Purchase date

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="purchase_date"
                            v-model="
                                purchaseForm.purchase_date
                            "
                            type="date"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors
                                    .purchase_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                purchaseForm.errors
                                    .purchase_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors
                                    .purchase_date
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expected_delivery_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Expected delivery date
                        </label>

                        <input
                            id="expected_delivery_date"
                            v-model="
                                purchaseForm
                                    .expected_delivery_date
                            "
                            type="date"
                            :min="
                                purchaseForm.purchase_date ||
                                undefined
                            "
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors
                                    .expected_delivery_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                purchaseForm.errors
                                    .expected_delivery_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors
                                    .expected_delivery_date
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="selectedSupplier"
                    class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <div
                        class="grid gap-3 text-sm sm:grid-cols-3"
                    >
                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Contact
                            </span>

                            <span
                                class="mt-1 block text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    selectedSupplier
                                        .contact_person ??
                                    '—'
                                }}
                            </span>
                        </div>

                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Phone
                            </span>

                            <span
                                class="mt-1 block text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    selectedSupplier
                                        .phone ??
                                    '—'
                                }}
                            </span>
                        </div>

                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Email
                            </span>

                            <span
                                class="mt-1 block text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    selectedSupplier
                                        .email ??
                                    '—'
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Costs and notes
                </h2>

                <div
                    class="mt-5 grid gap-5 md:grid-cols-3"
                >
                    <div>
                        <label
                            for="purchase_discount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Purchase discount
                        </label>

                        <input
                            id="purchase_discount"
                            v-model="
                                purchaseForm.discount
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors.discount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                purchaseForm.errors.discount
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors.discount
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_tax"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Tax
                        </label>

                        <input
                            id="purchase_tax"
                            v-model="purchaseForm.tax"
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors.tax
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="purchaseForm.errors.tax"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors.tax
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_shipping"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Shipping cost
                        </label>

                        <input
                            id="purchase_shipping"
                            v-model="
                                purchaseForm.shipping_cost
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors
                                    .shipping_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                purchaseForm.errors
                                    .shipping_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors
                                    .shipping_cost
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-3">
                        <label
                            for="purchase_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="purchase_notes"
                            v-model="purchaseForm.notes"
                            rows="4"
                            maxlength="10000"
                            :disabled="
                                !purchase.is_editable
                            "
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                            :class="
                                purchaseForm.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                purchaseForm.errors.notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                purchaseForm.errors.notes
                            }}
                        </p>
                    </div>
                </div>

                <div
                    class="mt-6 grid gap-4 rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03] sm:grid-cols-2 xl:grid-cols-6"
                >
                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Item subtotal
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    purchaseTotals.subtotal,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Item discounts
                        </p>

                        <p
                            class="mt-1 font-medium text-error-500"
                        >
                            -
                            {{
                                formatAmount(
                                    itemsDiscountTotal,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Purchase discount
                        </p>

                        <p
                            class="mt-1 font-medium text-error-500"
                        >
                            -
                            {{
                                formatAmount(
                                    purchaseForm.discount,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Tax
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    purchaseForm.tax,
                                )
                            }}
                        </p>
                    </div>

                    <div>
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400"
                        >
                            Shipping
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    purchaseForm
                                        .shipping_cost,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-lg bg-gray-900 px-4 py-3 dark:bg-white"
                    >
                        <p
                            class="text-xs text-gray-300 dark:text-gray-600"
                        >
                            Purchase total
                        </p>

                        <p
                            class="mt-1 text-lg font-semibold text-white dark:text-gray-900"
                        >
                            {{
                                formatAmount(
                                    purchasePreviewTotal,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="purchase.is_editable"
                class="flex justify-end"
            >
                <button
                    type="submit"
                    :disabled="
                        purchaseForm.processing
                    "
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        purchaseForm.processing
                            ? 'Updating...'
                            : 'Update Purchase'
                    }}
                </button>
            </div>
        </form>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Purchase items
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Add inventory items and their
                        ordered quantities and costs.
                    </p>
                </div>

                <button
                    v-if="
                        purchase.is_editable &&
                        editingPurchaseItemId !==
                            null
                    "
                    type="button"
                    class="text-sm font-medium text-gray-600 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                    @click="resetItemForm"
                >
                    Cancel editing
                </button>
            </div>

            <form
                v-if="purchase.is_editable"
                class="mt-6 space-y-5 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                @submit.prevent="submitPurchaseItem"
            >
                <h3
                    class="font-medium text-gray-800 dark:text-white/90"
                >
                    {{
                        editingPurchaseItemId ===
                        null
                            ? 'Add purchase item'
                            : 'Edit purchase item'
                    }}
                </h3>

                <div
                    class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                >
                    <div class="xl:col-span-2">
                        <label
                            for="inventory_item_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Inventory item

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="inventory_item_id"
                            v-model.number="
                                itemForm.inventory_item_id
                            "
                            :disabled="
                                editingPurchaseItemId !==
                                null
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                itemForm.errors
                                    .inventory_item_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select inventory item
                            </option>

                            <option
                                v-for="inventoryItem in inventoryItems"
                                :key="inventoryItem.id"
                                :value="inventoryItem.id"
                                :disabled="
                                    addedInventoryItemIds.includes(
                                        inventoryItem.id,
                                    ) &&
                                    inventoryItem.id !==
                                        itemForm.inventory_item_id
                                "
                            >
                                {{
                                    inventoryItemLabel(
                                        inventoryItem,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                itemForm.errors
                                    .inventory_item_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors
                                    .inventory_item_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_item_quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Quantity

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="purchase_item_quantity"
                            v-model="itemForm.quantity"
                            type="number"
                            min="0.001"
                            step="0.001"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                itemForm.errors.quantity
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                itemForm.errors.quantity
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors.quantity
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_item_unit_cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit cost

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="purchase_item_unit_cost"
                            v-model="itemForm.unit_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                itemForm.errors.unit_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                itemForm.errors.unit_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors.unit_cost
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="purchase_item_discount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Item discount
                        </label>

                        <input
                            id="purchase_item_discount"
                            v-model="itemForm.discount"
                            type="number"
                            min="0"
                            :max="itemSubtotal"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                itemForm.errors.discount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                itemForm.errors.discount
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors.discount
                            }}
                        </p>
                    </div>

                    <div
                        class="md:col-span-2 xl:col-span-3"
                    >
                        <label
                            for="purchase_item_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="purchase_item_notes"
                            v-model="itemForm.notes"
                            rows="3"
                            maxlength="5000"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                itemForm.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="itemForm.errors.notes"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ itemForm.errors.notes }}
                        </p>
                    </div>

                    <div
                        v-if="selectedInventoryItem"
                        class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]"
                    >
                        <p
                            class="text-xs uppercase text-gray-400 dark:text-gray-500"
                        >
                            Current stock
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatQuantity(
                                    selectedInventoryItem
                                        .quantity,
                                )
                            }}
                            {{
                                selectedInventoryItem
                                    .unit
                            }}
                        </p>

                        <p
                            class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Current cost:
                            {{
                                formatAmount(
                                    selectedInventoryItem
                                        .cost_price,
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-4 rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        class="grid grid-cols-3 gap-6 text-sm"
                    >
                        <div>
                            <p
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Subtotal
                            </p>

                            <p
                                class="mt-1 font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        itemSubtotal,
                                    )
                                }}
                            </p>
                        </div>

                        <div>
                            <p
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Discount
                            </p>

                            <p
                                class="mt-1 font-medium text-error-500"
                            >
                                -
                                {{
                                    formatAmount(
                                        itemDiscount,
                                    )
                                }}
                            </p>
                        </div>

                        <div>
                            <p
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </p>

                            <p
                                class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        itemTotal,
                                    )
                                }}
                            </p>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="
                            itemForm.processing ||
                            itemForm.inventory_item_id ===
                                null
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            itemForm.processing
                                ? 'Saving...'
                                : editingPurchaseItemId ===
                                    null
                                    ? 'Add Item'
                                    : 'Update Item'
                        }}
                    </button>
                </div>
            </form>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Inventory item
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Ordered
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Received
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Remaining
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Unit cost
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Discount
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </th>

                            <th
                                v-if="purchase.is_editable"
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in purchaseItems"
                            :key="item.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-4 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ item.item_name }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        item.item_sku ??
                                        'No SKU'
                                    }}

                                    <span
                                        v-if="item.item_brand"
                                    >
                                        · {{ item.item_brand }}
                                    </span>
                                </div>

                                <p
                                    v-if="item.notes"
                                    class="mt-2 max-w-sm text-xs text-gray-400 dark:text-gray-500"
                                >
                                    Notes: {{ item.notes }}
                                </p>

                                <p
                                    v-if="
                                        !item.inventory_item_exists
                                    "
                                    class="mt-1 text-xs font-medium text-warning-600 dark:text-warning-400"
                                >
                                    Original inventory item
                                    has been deleted.
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatQuantity(
                                        item.quantity,
                                    )
                                }}
                                {{ item.item_unit }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatQuantity(
                                        item.received_quantity,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatQuantity(
                                        item.remaining_quantity,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        item.unit_cost,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-error-500"
                            >
                                -
                                {{
                                    formatAmount(
                                        item.discount,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        item.total,
                                    )
                                }}
                            </td>

                            <td
                                v-if="purchase.is_editable"
                                class="px-4 py-4"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <button
                                        type="button"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                        @click="
                                            editPurchaseItem(
                                                item,
                                            )
                                        "
                                    >
                                        Edit
                                    </button>

                                    <button
                                        v-if="
                                            Number(
                                                item.received_quantity,
                                            ) === 0
                                        "
                                        type="button"
                                        :disabled="
                                            deletingPurchaseItemId ===
                                            item.id
                                        "
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        @click="
                                            deletePurchaseItem(
                                                item,
                                            )
                                        "
                                    >
                                        {{
                                            deletingPurchaseItemId ===
                                            item.id
                                                ? 'Removing...'
                                                : 'Remove'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="purchaseItems.length === 0"
                        >
                            <td
                                :colspan="
                                    purchase.is_editable
                                        ? 8
                                        : 7
                                "
                                class="px-4 py-12 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No purchase items have
                                    been added.
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Add at least one item
                                    before marking this
                                    purchase as ordered.
                                </p>
                            </td>
                        </tr>
                    </tbody>

                    <tfoot
                        v-if="purchaseItems.length > 0"
                    >
                        <tr
                            class="border-t border-gray-200 dark:border-gray-800"
                        >
                            <td
                                colspan="5"
                                class="px-4 py-3 text-right text-sm text-gray-500 dark:text-gray-400"
                            >
                                Items subtotal
                            </td>

                            <td
                                :colspan="
                                    purchase.is_editable
                                        ? 3
                                        : 2
                                "
                                class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        purchaseTotals.subtotal,
                                    )
                                }}
                            </td>
                        </tr>

                        <tr>
                            <td
                                colspan="5"
                                class="px-4 py-3 text-right text-sm text-gray-500 dark:text-gray-400"
                            >
                                Item discounts
                            </td>

                            <td
                                :colspan="
                                    purchase.is_editable
                                        ? 3
                                        : 2
                                "
                                class="px-4 py-3 text-right font-medium text-error-500"
                            >
                                -
                                {{
                                    formatAmount(
                                        itemsDiscountTotal,
                                    )
                                }}
                            </td>
                        </tr>

                        <tr
                            class="border-t border-gray-200 dark:border-gray-800"
                        >
                            <td
                                colspan="5"
                                class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                Current purchase total
                            </td>

                            <td
                                :colspan="
                                    purchase.is_editable
                                        ? 3
                                        : 2
                                "
                                class="px-4 py-4 text-right text-lg font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        purchaseTotals.total,
                                    )
                                }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <InventoryPurchaseReceivingSection
            :purchase-id="purchase.id"
            :purchase-number="purchase.purchase_number"
            :is-receivable="purchase.is_receivable"
            :purchase-items="purchaseItems"
        />
    </div>
</template>