<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InventoryEditPageProps,
    InventoryItemForm,
} from '@/types/inventory'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<InventoryEditPageProps>()

const form = useForm<InventoryItemForm>({
    name: props.inventoryItem.name,
    sku: props.inventoryItem.sku ?? '',
    barcode: props.inventoryItem.barcode ?? '',
    category: props.inventoryItem.category ?? '',
    brand: props.inventoryItem.brand ?? '',
    unit: props.inventoryItem.unit,
    description:
        props.inventoryItem.description ?? '',
    cost_price:
        props.inventoryItem.cost_price,
    selling_price:
        props.inventoryItem.selling_price,
    quantity:
        props.inventoryItem.quantity,
    reorder_level:
        props.inventoryItem.reorder_level,
    status:
        props.inventoryItem.status,
})

const submit = (): void => {
    form.put(
        `/business/inventory/${props.inventoryItem.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head
        :title="`Edit ${inventoryItem.name}`"
    />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Inventory Item
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update {{ inventoryItem.name }}.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="mb-5 text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Item information
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div class="md:col-span-2">
                        <label
                            for="name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Item name
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="off"
                            placeholder="Example: iPhone 14 display"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.name
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.name"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="sku"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            SKU
                        </label>

                        <input
                            id="sku"
                            v-model="form.sku"
                            type="text"
                            autocomplete="off"
                            placeholder="Example: IP14-DSP-BLK"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm uppercase text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.sku
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.sku"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.sku }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="barcode"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Barcode
                        </label>

                        <input
                            id="barcode"
                            v-model="form.barcode"
                            type="text"
                            autocomplete="off"
                            placeholder="Scan or enter barcode"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.barcode
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.barcode"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.barcode }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="category"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Category
                        </label>

                        <input
                            id="category"
                            v-model="form.category"
                            type="text"
                            list="inventory-categories"
                            autocomplete="off"
                            placeholder="Example: Displays"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.category
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <datalist id="inventory-categories">
                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            />
                        </datalist>

                        <p
                            v-if="form.errors.category"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.category }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="brand"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Brand
                        </label>

                        <input
                            id="brand"
                            v-model="form.brand"
                            type="text"
                            autocomplete="off"
                            placeholder="Example: Apple"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.brand
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.brand"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.brand }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="unit"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="unit"
                            v-model="form.unit"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.unit
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option value="piece">
                                Piece
                            </option>

                            <option value="set">
                                Set
                            </option>

                            <option value="box">
                                Box
                            </option>

                            <option value="pack">
                                Pack
                            </option>

                            <option value="meter">
                                Meter
                            </option>

                            <option value="gram">
                                Gram
                            </option>

                            <option value="kilogram">
                                Kilogram
                            </option>

                            <option value="liter">
                                Liter
                            </option>

                            <option value="milliliter">
                                Milliliter
                            </option>
                        </select>

                        <p
                            v-if="form.errors.unit"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.unit }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="status"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Status
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="status"
                            v-model="form.status"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.status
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

                        <p
                            v-if="form.errors.status"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description
                        </label>

                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="4"
                            placeholder="Write item details, compatibility, color, model, or other notes."
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.description
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.description"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="mb-5 text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Pricing and stock
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="cost_price"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Cost price
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="cost_price"
                            v-model="form.cost_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.cost_price
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.cost_price"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.cost_price }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="selling_price"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Selling price
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="selling_price"
                            v-model="form.selling_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.selling_price
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.selling_price"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.selling_price }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Current quantity
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="quantity"
                            v-model="form.quantity"
                            type="number"
                            min="0"
                            step="0.001"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.quantity
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.quantity"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.quantity }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="reorder_level"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Reorder level
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="reorder_level"
                            v-model="form.reorder_level"
                            type="number"
                            min="0"
                            step="0.001"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.reorder_level
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.reorder_level"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.reorder_level }}
                        </p>

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Low-stock warning appears when
                            the current quantity reaches this
                            level.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/inventory"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? 'Updating...'
                            : 'Update Inventory Item'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>