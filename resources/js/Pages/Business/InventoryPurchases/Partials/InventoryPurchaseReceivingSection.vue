<script setup lang="ts">
import {
    useForm,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    reactive,
    watch,
} from 'vue'

import type {
    InventoryPurchaseItemLine,
} from '@/types/inventory-purchase'

interface Props {
    purchaseId: number
    purchaseNumber: string
    isReceivable: boolean
    purchaseItems: InventoryPurchaseItemLine[]
}

interface ReceiveItemPayload {
    purchase_item_id: number
    quantity: string
}

interface ReceiveForm {
    items: ReceiveItemPayload[]
    notes: string
}

const props = defineProps<Props>()

const page = usePage()

const selectedItems = reactive<
    Record<number, boolean>
>({})

const receiveQuantities = reactive<
    Record<number, string>
>({})

const form = useForm<ReceiveForm>({
    items: [],
    notes: '',
})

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

const canAdjustInventory =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'inventory.adjust',
            )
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

const receivableItems = computed<
    InventoryPurchaseItemLine[]
>(() => {
    return props.purchaseItems.filter(
        (item) =>
            Number(item.remaining_quantity) > 0,
    )
})

const availableReceivableItems = computed<
    InventoryPurchaseItemLine[]
>(() => {
    return receivableItems.value.filter(
        (item) =>
            item.inventory_item_exists,
    )
})

const selectedPayload = computed<
    ReceiveItemPayload[]
>(() => {
    return availableReceivableItems.value
        .filter(
            (item) =>
                selectedItems[item.id] === true,
        )
        .map(
            (item): ReceiveItemPayload => ({
                purchase_item_id: item.id,

                quantity:
                    receiveQuantities[item.id] ??
                    item.remaining_quantity,
            }),
        )
})

const allItemsSelected =
    computed<boolean>(() => {
        return (
            availableReceivableItems.value.length >
                0 &&
            availableReceivableItems.value.every(
                (item) =>
                    selectedItems[item.id] ===
                    true,
            )
        )
    })

const canSubmit = computed<boolean>(() => {
    if (
        form.processing ||
        !props.isReceivable ||
        !canAdjustInventory.value ||
        selectedPayload.value.length === 0
    ) {
        return false
    }

    return selectedPayload.value.every(
        (item) => {
            const quantity = Number(
                item.quantity,
            )

            const purchaseItem =
                props.purchaseItems.find(
                    (line) =>
                        line.id ===
                        item.purchase_item_id,
                )

            const remainingQuantity =
                Number(
                    purchaseItem
                        ?.remaining_quantity ??
                    0,
                )

            return (
                Number.isFinite(quantity) &&
                quantity > 0 &&
                quantity <= remainingQuantity
            )
        },
    )
})

watch(
    () => props.purchaseItems,
    (items) => {
        const currentItemIds = new Set(
            items.map((item) => item.id),
        )

        Object.keys(selectedItems).forEach(
            (itemId) => {
                const numericItemId =
                    Number(itemId)

                if (
                    !currentItemIds.has(
                        numericItemId,
                    )
                ) {
                    delete selectedItems[
                        numericItemId
                    ]

                    delete receiveQuantities[
                        numericItemId
                    ]
                }
            },
        )

        items.forEach((item) => {
            const remainingQuantity =
                Number(
                    item.remaining_quantity,
                )

            if (
                remainingQuantity <= 0 ||
                !item.inventory_item_exists
            ) {
                selectedItems[item.id] =
                    false

                receiveQuantities[item.id] =
                    '0.000'

                return
            }

            if (
                selectedItems[item.id] ===
                undefined
            ) {
                selectedItems[item.id] =
                    false
            }

            if (
                receiveQuantities[item.id] ===
                    undefined ||
                Number(
                    receiveQuantities[item.id],
                ) > remainingQuantity
            ) {
                receiveQuantities[item.id] =
                    item.remaining_quantity
            }
        })
    },
    {
        immediate: true,
        deep: true,
    },
)

const toggleAllItems = (): void => {
    const shouldSelect =
        !allItemsSelected.value

    availableReceivableItems.value.forEach(
        (item) => {
            selectedItems[item.id] =
                shouldSelect

            if (shouldSelect) {
                receiveQuantities[item.id] =
                    item.remaining_quantity
            }
        },
    )

    form.clearErrors()
}

const toggleItem = (
    item: InventoryPurchaseItemLine,
): void => {
    selectedItems[item.id] =
        !selectedItems[item.id]

    if (selectedItems[item.id]) {
        receiveQuantities[item.id] =
            item.remaining_quantity
    }

    form.clearErrors()
}

const receiveAllRemaining = (
    item: InventoryPurchaseItemLine,
): void => {
    selectedItems[item.id] = true

    receiveQuantities[item.id] =
        item.remaining_quantity

    form.clearErrors()
}

const quantityError = (
    itemId: number,
): string | undefined => {
    const selectedIndex =
        selectedPayload.value.findIndex(
            (item) =>
                item.purchase_item_id ===
                itemId,
        )

    if (selectedIndex < 0) {
        return undefined
    }

    const errors = form.errors as Record<
        string,
        string
    >

    return errors[
        `items.${selectedIndex}.quantity`
    ]
}

const resetForm = (): void => {
    form.reset()
    form.clearErrors()

    availableReceivableItems.value.forEach(
        (item) => {
            selectedItems[item.id] = false

            receiveQuantities[item.id] =
                item.remaining_quantity
        },
    )
}

const submit = (): void => {
    form.items = selectedPayload.value

    form.post(
        `/business/inventory-purchases/${props.purchaseId}/receive`,
        {
            preserveScroll: true,

            onSuccess: (): void => {
                resetForm()
            },
        },
    )
}

const formatQuantity = (
    value: string | number,
): string => {
    const quantity = Number(value)

    if (!Number.isFinite(quantity)) {
        return String(value)
    }

    return quantity.toLocaleString(
        undefined,
        {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3,
        },
    )
}

const formatAmount = (
    value: string | number,
): string => {
    const amount = Number(value)

    const formattedAmount =
        Number.isFinite(amount)
            ? amount.toLocaleString(
                undefined,
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                },
            )
            : '0.00'

    return businessCurrency.value
        ? `${businessCurrency.value} ${formattedAmount}`
        : formattedAmount
}
</script>

<template>
    <section
        v-if="
            isReceivable &&
            canAdjustInventory
        "
        class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
    >
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h2
                    class="text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Receive Inventory
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Receive partial or complete stock
                    for purchase
                    {{ purchaseNumber }}.
                </p>
            </div>

            <button
                v-if="
                    availableReceivableItems.length >
                    0
                "
                type="button"
                class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                @click="toggleAllItems"
            >
                {{
                    allItemsSelected
                        ? 'Clear Selection'
                        : 'Select All Remaining'
                }}
            </button>
        </div>

        <div
            v-if="receivableItems.length === 0"
            class="mt-6 rounded-xl border border-gray-200 bg-gray-50 px-5 py-8 text-center dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <p
                class="text-sm font-medium text-gray-700 dark:text-gray-300"
            >
                All purchase items have been received.
            </p>
        </div>

        <form
            v-else
            class="mt-6 space-y-6"
            @submit.prevent="submit"
        >
            <div
                v-if="form.errors.items"
                class="rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
            >
                {{ form.errors.items }}
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="w-12 px-4 py-3 text-left"
                            >
                                <span
                                    class="sr-only"
                                >
                                    Select
                                </span>
                            </th>

                            <th
                                class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Inventory Item
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Ordered
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Already Received
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Remaining
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Unit Cost
                            </th>

                            <th
                                class="min-w-52 px-4 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Receive Now
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in receivableItems"
                            :key="item.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-4 py-4">
                                <input
                                    type="checkbox"
                                    :checked="
                                        selectedItems[
                                            item.id
                                        ] === true
                                    "
                                    :disabled="
                                        !item.inventory_item_exists
                                    "
                                    class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700"
                                    @change="
                                        toggleItem(item)
                                    "
                                >
                            </td>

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
                                        v-if="
                                            item.item_brand
                                        "
                                    >
                                        ·
                                        {{ item.item_brand }}
                                    </span>
                                </div>

                                <p
                                    v-if="
                                        !item.inventory_item_exists
                                    "
                                    class="mt-1 text-xs font-medium text-error-500"
                                >
                                    The original inventory
                                    item no longer exists.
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
                                class="whitespace-nowrap px-4 py-4 text-right text-sm font-medium text-gray-800 dark:text-white/90"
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

                            <td class="px-4 py-4">
                                <div
                                    class="flex items-center gap-2"
                                >
                                    <input
                                        v-model="
                                            receiveQuantities[
                                                item.id
                                            ]
                                        "
                                        type="number"
                                        min="0.001"
                                        :max="
                                            item.remaining_quantity
                                        "
                                        step="0.001"
                                        :disabled="
                                            selectedItems[
                                                item.id
                                            ] !== true ||
                                            !item.inventory_item_exists
                                        "
                                        class="h-10 w-32 rounded-lg border bg-transparent px-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:text-white"
                                        :class="
                                            quantityError(
                                                item.id,
                                            )
                                                ? 'border-error-500'
                                                : 'border-gray-300 dark:border-gray-700'
                                        "
                                    >

                                    <button
                                        type="button"
                                        :disabled="
                                            !item.inventory_item_exists
                                        "
                                        class="text-xs font-medium text-brand-500 transition hover:text-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        @click="
                                            receiveAllRemaining(
                                                item,
                                            )
                                        "
                                    >
                                        All
                                    </button>
                                </div>

                                <p
                                    v-if="
                                        quantityError(
                                            item.id,
                                        )
                                    "
                                    class="mt-1.5 text-xs text-error-500"
                                >
                                    {{
                                        quantityError(
                                            item.id,
                                        )
                                    }}
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <label
                    for="receiving_notes"
                    class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                >
                    Receiving Notes
                </label>

                <textarea
                    id="receiving_notes"
                    v-model="form.notes"
                    rows="3"
                    maxlength="5000"
                    placeholder="Optional delivery, condition, or receiving notes"
                    class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                    :class="
                        form.errors.notes
                            ? 'border-error-500'
                            : 'border-gray-300 dark:border-gray-700'
                    "
                />

                <p
                    v-if="form.errors.notes"
                    class="mt-1.5 text-sm text-error-500"
                >
                    {{ form.errors.notes }}
                </p>
            </div>

            <div
                class="flex flex-col gap-4 rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p
                        class="text-sm font-medium text-gray-800 dark:text-white/90"
                    >
                        {{
                            selectedPayload.length
                        }}
                        item{{
                            selectedPayload.length === 1
                                ? ''
                                : 's'
                        }}
                        selected
                    </p>

                    <p
                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                    >
                        Stock and inventory movement
                        records will be updated
                        immediately.
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-success-500 px-5 text-sm font-medium text-white transition hover:bg-success-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Receiving...'
                            : 'Receive Selected Stock'
                    }}
                </button>
            </div>
        </form>
    </section>
</template>