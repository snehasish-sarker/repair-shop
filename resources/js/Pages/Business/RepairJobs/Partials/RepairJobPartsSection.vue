<script setup lang="ts">
import {
    computed,
    ref,
} from 'vue'
import {
    router,
    useForm,
} from '@inertiajs/vue3'
import type {
    RepairJobInventoryItemOption,
    RepairJobPart,
    RepairJobPartForm,
    RepairJobPartUpdateForm,
    RepairJobTotals,
} from '@/types/repair-job-part'

interface Props {
    repairJobId: number
    inventoryItems: RepairJobInventoryItemOption[]
    repairJobParts: RepairJobPart[]
    repairTotals: RepairJobTotals
}

const props = defineProps<Props>()

const editingPartId = ref<number | null>(null)

const addForm = useForm<RepairJobPartForm>({
    inventory_item_id: null,
    quantity: '1.000',
    selling_price: '',
    discount: '0.00',
    notes: '',
})

const editForm = useForm<RepairJobPartUpdateForm>({
    quantity: '',
    selling_price: '',
    discount: '',
    notes: '',
})

const selectedInventoryItem = computed(
    (): RepairJobInventoryItemOption | null => {
        if (addForm.inventory_item_id === null) {
            return null
        }

        return props.inventoryItems.find(
            (item) =>
                item.id === addForm.inventory_item_id,
        ) ?? null
    },
)

const addSubtotal = computed((): number => {
    const quantity = Number(addForm.quantity)
    const sellingPrice = Number(
        addForm.selling_price,
    )

    if (
        ! Number.isFinite(quantity) ||
        ! Number.isFinite(sellingPrice)
    ) {
        return 0
    }

    return Math.max(
        quantity * sellingPrice,
        0,
    )
})

const addTotal = computed((): number => {
    const discount = Number(addForm.discount)

    if (! Number.isFinite(discount)) {
        return addSubtotal.value
    }

    return Math.max(
        addSubtotal.value - discount,
        0,
    )
})

const handleInventoryChange = (
    event: Event,
): void => {
    const target = event.target as HTMLSelectElement
    const value = Number(target.value)

    addForm.inventory_item_id =
        target.value === '' ||
        ! Number.isInteger(value)
            ? null
            : value

    const inventoryItem =
        props.inventoryItems.find(
            (item) =>
                item.id ===
                addForm.inventory_item_id,
        )

    addForm.quantity = '1.000'
    addForm.selling_price =
        inventoryItem?.selling_price ?? ''
    addForm.discount = '0.00'

    addForm.clearErrors()
}

const resetAddForm = (): void => {
    addForm.reset()

    addForm.inventory_item_id = null
    addForm.quantity = '1.000'
    addForm.selling_price = ''
    addForm.discount = '0.00'
    addForm.notes = ''
}

const submitPart = (): void => {
    addForm.post(
        route(
            'business.repair-jobs.parts.store',
            {
                repairJob: props.repairJobId,
            },
        ),
        {
            preserveScroll: true,

            onSuccess: (): void => {
                resetAddForm()
            },
        },
    )
}

const startEditing = (
    part: RepairJobPart,
): void => {
    editingPartId.value = part.id

    editForm.quantity = part.quantity
    editForm.selling_price =
        part.selling_price
    editForm.discount = part.discount
    editForm.notes = part.notes ?? ''

    editForm.clearErrors()
}

const cancelEditing = (): void => {
    editingPartId.value = null

    editForm.reset()
    editForm.clearErrors()
}

const updatePart = (
    part: RepairJobPart,
): void => {
    editForm.put(
        route(
            'business.repair-jobs.parts.update',
            {
                repairJob: props.repairJobId,
                part: part.id,
            },
        ),
        {
            preserveScroll: true,

            onSuccess: (): void => {
                cancelEditing()
            },
        },
    )
}

const removePart = (
    part: RepairJobPart,
): void => {
    const confirmed = window.confirm(
        `Remove "${part.part_name}" and return its quantity to inventory?`,
    )

    if (! confirmed) {
        return
    }

    router.delete(
        route(
            'business.repair-jobs.parts.destroy',
            {
                repairJob: props.repairJobId,
                part: part.id,
            },
        ),
        {
            preserveScroll: true,
        },
    )
}

const maximumEditableQuantity = (
    part: RepairJobPart,
): number | undefined => {
    if (
        part.available_quantity === null ||
        ! part.inventory_item_exists
    ) {
        return undefined
    }

    return (
        Number(part.quantity) +
        Number(part.available_quantity)
    )
}

const inventoryLabel = (
    item: RepairJobInventoryItemOption,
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

const formatMoney = (
    value: string | number,
): string => {
    const number = Number(value)

    if (! Number.isFinite(number)) {
        return '0.00'
    }

    return number.toLocaleString(
        undefined,
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        },
    )
}

const formatQuantity = (
    value: string | number,
): string => {
    const number = Number(value)

    if (! Number.isFinite(number)) {
        return '0'
    }

    return number.toLocaleString(
        undefined,
        {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3,
        },
    )
}
</script>

<template>
    <section
        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
    >
        <div
            class="border-b border-gray-200 px-6 py-5"
        >
            <h2
                class="text-lg font-semibold text-gray-900"
            >
                Repair Parts
            </h2>

            <p
                class="mt-1 text-sm text-gray-500"
            >
                Add inventory items used for this
                repair job. Stock is deducted
                automatically.
            </p>
        </div>

        <form
            class="border-b border-gray-200 bg-gray-50 px-6 py-5"
            @submit.prevent="submitPart"
        >
            <div
                class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
            >
                <div class="xl:col-span-2">
                    <label
                        for="repair-part-inventory"
                        class="mb-1.5 block text-sm font-medium text-gray-700"
                    >
                        Inventory item
                    </label>

                    <select
                        id="repair-part-inventory"
                        :value="
                            addForm.inventory_item_id
                            ?? ''
                        "
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                        @change="
                            handleInventoryChange
                        "
                    >
                        <option value="">
                            Select an inventory item
                        </option>

                        <option
                            v-for="item in inventoryItems"
                            :key="item.id"
                            :value="item.id"
                            :disabled="
                                Number(item.quantity)
                                <= 0
                            "
                        >
                            {{
                                inventoryLabel(item)
                            }}
                            —
                            {{
                                formatQuantity(
                                    item.quantity,
                                )
                            }}
                            {{ item.unit }} available
                        </option>
                    </select>

                    <p
                        v-if="
                            addForm.errors
                                .inventory_item_id
                        "
                        class="mt-1.5 text-sm text-red-600"
                    >
                        {{
                            addForm.errors
                                .inventory_item_id
                        }}
                    </p>
                </div>

                <div>
                    <label
                        for="repair-part-quantity"
                        class="mb-1.5 block text-sm font-medium text-gray-700"
                    >
                        Quantity
                    </label>

                    <input
                        id="repair-part-quantity"
                        v-model="addForm.quantity"
                        type="number"
                        min="0.001"
                        :max="
                            selectedInventoryItem
                                ?.quantity
                        "
                        step="0.001"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >

                    <p
                        v-if="
                            addForm.errors.quantity
                        "
                        class="mt-1.5 text-sm text-red-600"
                    >
                        {{
                            addForm.errors.quantity
                        }}
                    </p>
                </div>

                <div>
                    <label
                        for="repair-part-price"
                        class="mb-1.5 block text-sm font-medium text-gray-700"
                    >
                        Selling price
                    </label>

                    <input
                        id="repair-part-price"
                        v-model="
                            addForm.selling_price
                        "
                        type="number"
                        min="0"
                        step="0.01"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >

                    <p
                        v-if="
                            addForm.errors
                                .selling_price
                        "
                        class="mt-1.5 text-sm text-red-600"
                    >
                        {{
                            addForm.errors
                                .selling_price
                        }}
                    </p>
                </div>

                <div>
                    <label
                        for="repair-part-discount"
                        class="mb-1.5 block text-sm font-medium text-gray-700"
                    >
                        Discount
                    </label>

                    <input
                        id="repair-part-discount"
                        v-model="addForm.discount"
                        type="number"
                        min="0"
                        :max="addSubtotal"
                        step="0.01"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >

                    <p
                        v-if="
                            addForm.errors.discount
                        "
                        class="mt-1.5 text-sm text-red-600"
                    >
                        {{
                            addForm.errors.discount
                        }}
                    </p>
                </div>

                <div class="md:col-span-2">
                    <label
                        for="repair-part-notes"
                        class="mb-1.5 block text-sm font-medium text-gray-700"
                    >
                        Notes
                    </label>

                    <textarea
                        id="repair-part-notes"
                        v-model="addForm.notes"
                        rows="3"
                        class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Optional part notes"
                    />

                    <p
                        v-if="addForm.errors.notes"
                        class="mt-1.5 text-sm text-red-600"
                    >
                        {{ addForm.errors.notes }}
                    </p>
                </div>

                <div
                    class="rounded-lg border border-gray-200 bg-white p-4 md:col-span-2"
                >
                    <div
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-gray-500">
                            Subtotal
                        </span>

                        <span
                            class="font-medium text-gray-900"
                        >
                            {{
                                formatMoney(
                                    addSubtotal,
                                )
                            }}
                        </span>
                    </div>

                    <div
                        class="mt-2 flex items-center justify-between text-sm"
                    >
                        <span class="text-gray-500">
                            Total after discount
                        </span>

                        <span
                            class="font-semibold text-gray-900"
                        >
                            {{
                                formatMoney(
                                    addTotal,
                                )
                            }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                v-if="selectedInventoryItem"
                class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800"
            >
                Available:
                <strong>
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
                </strong>

                <span class="mx-2">·</span>

                Cost price:
                <strong>
                    {{
                        formatMoney(
                            selectedInventoryItem
                                .cost_price,
                        )
                    }}
                </strong>
            </div>

            <div
                class="mt-5 flex justify-end"
            >
                <button
                    type="submit"
                    :disabled="
                        addForm.processing ||
                        selectedInventoryItem
                            === null
                    "
                    class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        addForm.processing
                            ? 'Adding...'
                            : 'Add Part'
                    }}
                </button>
            </div>
        </form>

        <div
            v-if="repairJobParts.length === 0"
            class="px-6 py-12 text-center"
        >
            <p
                class="text-sm font-medium text-gray-700"
            >
                No parts have been added.
            </p>

            <p
                class="mt-1 text-sm text-gray-500"
            >
                Select an inventory item above to
                record a part used for this repair.
            </p>
        </div>

        <div
            v-else
            class="overflow-x-auto"
        >
            <table
                class="min-w-full divide-y divide-gray-200"
            >
                <thead class="bg-gray-50">
                    <tr>
                        <th
                            class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Part
                        </th>

                        <th
                            class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Quantity
                        </th>

                        <th
                            class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Price
                        </th>

                        <th
                            class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Discount
                        </th>

                        <th
                            class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Total
                        </th>

                        <th
                            class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                        >
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody
                    class="divide-y divide-gray-200 bg-white"
                >
                    <tr
                        v-for="part in repairJobParts"
                        :key="part.id"
                    >
                        <td
                            class="whitespace-nowrap px-6 py-4"
                        >
                            <div
                                class="font-medium text-gray-900"
                            >
                                {{ part.part_name }}
                            </div>

                            <div
                                class="mt-1 text-xs text-gray-500"
                            >
                                {{
                                    part.part_sku
                                    ?? 'No SKU'
                                }}

                                <span
                                    v-if="
                                        part.part_brand
                                    "
                                >
                                    ·
                                    {{
                                        part.part_brand
                                    }}
                                </span>
                            </div>

                            <p
                                v-if="
                                    ! part
                                        .inventory_item_exists
                                "
                                class="mt-1 text-xs font-medium text-amber-600"
                            >
                                Original inventory item
                                was deleted.
                            </p>
                        </td>

                        <template
                            v-if="
                                editingPartId
                                === part.id
                            "
                        >
                            <td class="px-6 py-4">
                                <input
                                    v-model="
                                        editForm.quantity
                                    "
                                    type="number"
                                    min="0.001"
                                    :max="
                                        maximumEditableQuantity(
                                            part,
                                        )
                                    "
                                    step="0.001"
                                    class="w-28 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >

                                <p
                                    v-if="
                                        editForm.errors
                                            .quantity
                                    "
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{
                                        editForm.errors
                                            .quantity
                                    }}
                                </p>
                            </td>

                            <td class="px-6 py-4">
                                <input
                                    v-model="
                                        editForm
                                            .selling_price
                                    "
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-28 rounded-lg border-gray-300 text-right text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >

                                <p
                                    v-if="
                                        editForm.errors
                                            .selling_price
                                    "
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{
                                        editForm.errors
                                            .selling_price
                                    }}
                                </p>
                            </td>

                            <td class="px-6 py-4">
                                <input
                                    v-model="
                                        editForm.discount
                                    "
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-28 rounded-lg border-gray-300 text-right text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >

                                <p
                                    v-if="
                                        editForm.errors
                                            .discount
                                    "
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{
                                        editForm.errors
                                            .discount
                                    }}
                                </p>
                            </td>

                            <td
                                class="px-6 py-4 text-right text-sm font-semibold text-gray-900"
                            >
                                {{
                                    formatMoney(
                                        Number(
                                            editForm
                                                .quantity,
                                        ) *
                                        Number(
                                            editForm
                                                .selling_price,
                                        ) -
                                        Number(
                                            editForm
                                                .discount,
                                        ),
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-6 py-4 text-right text-sm"
                            >
                                <button
                                    type="button"
                                    :disabled="
                                        editForm.processing
                                    "
                                    class="font-medium text-indigo-600 hover:text-indigo-800 disabled:opacity-50"
                                    @click="
                                        updatePart(part)
                                    "
                                >
                                    Save
                                </button>

                                <button
                                    type="button"
                                    :disabled="
                                        editForm.processing
                                    "
                                    class="ml-3 font-medium text-gray-600 hover:text-gray-900 disabled:opacity-50"
                                    @click="
                                        cancelEditing
                                    "
                                >
                                    Cancel
                                </button>
                            </td>
                        </template>

                        <template v-else>
                            <td
                                class="whitespace-nowrap px-6 py-4 text-sm text-gray-700"
                            >
                                {{
                                    formatQuantity(
                                        part.quantity,
                                    )
                                }}
                                {{ part.part_unit }}

                                <div
                                    v-if="
                                        part.available_quantity
                                        !== null
                                    "
                                    class="mt-1 text-xs text-gray-500"
                                >
                                    {{
                                        formatQuantity(
                                            part
                                                .available_quantity,
                                        )
                                    }}
                                    currently available
                                </div>
                            </td>

                            <td
                                class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700"
                            >
                                {{
                                    formatMoney(
                                        part.selling_price,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-6 py-4 text-right text-sm text-gray-700"
                            >
                                {{
                                    formatMoney(
                                        part.discount,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold text-gray-900"
                            >
                                {{
                                    formatMoney(
                                        part.total,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-6 py-4 text-right text-sm"
                            >
                                <button
                                    type="button"
                                    class="font-medium text-indigo-600 hover:text-indigo-800"
                                    @click="
                                        startEditing(part)
                                    "
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    class="ml-3 font-medium text-red-600 hover:text-red-800"
                                    @click="
                                        removePart(part)
                                    "
                                >
                                    Remove
                                </button>
                            </td>
                        </template>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="grid gap-4 border-t border-gray-200 bg-gray-50 px-6 py-5 sm:grid-cols-2 xl:grid-cols-5"
        >
            <div>
                <p class="text-xs text-gray-500">
                    Services total
                </p>

                <p
                    class="mt-1 text-base font-semibold text-gray-900"
                >
                    {{
                        formatMoney(
                            repairTotals
                                .services_total,
                        )
                    }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">
                    Parts subtotal
                </p>

                <p
                    class="mt-1 text-base font-semibold text-gray-900"
                >
                    {{
                        formatMoney(
                            repairTotals
                                .parts_subtotal,
                        )
                    }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">
                    Parts discount
                </p>

                <p
                    class="mt-1 text-base font-semibold text-gray-900"
                >
                    {{
                        formatMoney(
                            repairTotals
                                .parts_discount,
                        )
                    }}
                </p>
            </div>

            <div>
                <p class="text-xs text-gray-500">
                    Parts total
                </p>

                <p
                    class="mt-1 text-base font-semibold text-gray-900"
                >
                    {{
                        formatMoney(
                            repairTotals
                                .parts_total,
                        )
                    }}
                </p>
            </div>

            <div
                class="rounded-lg bg-gray-900 px-4 py-3"
            >
                <p class="text-xs text-gray-300">
                    Complete repair total
                </p>

                <p
                    class="mt-1 text-lg font-bold text-white"
                >
                    {{
                        formatMoney(
                            repairTotals
                                .complete_total,
                        )
                    }}
                </p>
            </div>
        </div>
    </section>
</template>