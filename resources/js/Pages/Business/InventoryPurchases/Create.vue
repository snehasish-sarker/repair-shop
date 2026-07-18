<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InventoryPurchaseCreateForm,
    InventoryPurchaseCreatePageProps,
    InventoryPurchaseSupplierOption,
} from '@/types/inventory-purchase'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InventoryPurchaseCreatePageProps>()

const page = usePage()

const currentDate = (): string => {
    const date = new Date()

    const year = date.getFullYear()

    const month = String(
        date.getMonth() + 1,
    ).padStart(2, '0')

    const day = String(
        date.getDate(),
    ).padStart(2, '0')

    return `${year}-${month}-${day}`
}

const form = useForm<InventoryPurchaseCreateForm>({
    supplier_id: null,
    invoice_number: '',
    purchase_date: currentDate(),
    expected_delivery_date: '',
    tax: '0.00',
    shipping_cost: '0.00',
    notes: '',
})

const selectedSupplier = computed<
    InventoryPurchaseSupplierOption | null
>(() => {
    if (form.supplier_id === null) {
        return null
    }

    return props.suppliers.find(
        (supplier) =>
            supplier.id === form.supplier_id,
    ) ?? null
})

const businessCurrency =
    computed<string>(() => {
        const currency =
            page.props.auth.business?.currency

        return typeof currency === 'string'
            ? currency
            : ''
    })

const initialTotal = computed<number>(() => {
    const tax = Number(form.tax)
    const shippingCost = Number(
        form.shipping_cost,
    )

    return (
        (
            Number.isFinite(tax)
                ? Math.max(0, tax)
                : 0
        ) +
        (
            Number.isFinite(shippingCost)
                ? Math.max(
                    0,
                    shippingCost,
                )
                : 0
        )
    )
})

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

const formatAmount = (
    amount: string | number,
): string => {
    const numericAmount =
        Number(amount)

    if (!Number.isFinite(numericAmount)) {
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

const submit = (): void => {
    form.post(
        '/business/inventory-purchases',
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head title="Create Inventory Purchase" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Create Inventory Purchase
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Create a draft purchase before adding
                inventory items.
            </p>
        </div>

        <div
            v-if="suppliers.length === 0"
            class="rounded-2xl border border-warning-200 bg-warning-50 p-5 dark:border-warning-500/20 dark:bg-warning-500/10"
        >
            <h2
                class="font-medium text-warning-800 dark:text-warning-300"
            >
                No active suppliers available
            </h2>

            <p
                class="mt-1 text-sm text-warning-700 dark:text-warning-400"
            >
                Create or activate a supplier before
                creating an inventory purchase.
            </p>

            <Link
                href="/business/suppliers/create"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-warning-500 px-4 text-sm font-medium text-white transition hover:bg-warning-600"
            >
                Create Supplier
            </Link>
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
                    Supplier and invoice
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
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
                                form.supplier_id
                            "
                            :disabled="
                                suppliers.length === 0
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.supplier_id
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
                            for="invoice_number"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Supplier invoice number
                        </label>

                        <input
                            id="invoice_number"
                            v-model="
                                form.invoice_number
                            "
                            type="text"
                            maxlength="255"
                            placeholder="Optional invoice or reference"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.invoice_number
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.invoice_number
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.invoice_number
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="selectedSupplier"
                    class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <h3
                        class="font-medium text-gray-800 dark:text-white/90"
                    >
                        {{ selectedSupplier.name }}
                    </h3>

                    <div
                        class="mt-3 grid gap-3 text-sm text-gray-600 dark:text-gray-400 sm:grid-cols-3"
                    >
                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Contact person
                            </span>

                            <span
                                class="mt-1 block"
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
                                class="mt-1 block"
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
                                class="mt-1 block"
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
                    class="mb-5 text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Purchase dates
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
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
                                form.purchase_date
                            "
                            type="date"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.purchase_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.purchase_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.purchase_date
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
                                form.expected_delivery_date
                            "
                            type="date"
                            :min="
                                form.purchase_date ||
                                undefined
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .expected_delivery_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors
                                    .expected_delivery_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .expected_delivery_date
                            }}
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
                    Additional costs
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="tax"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Tax
                        </label>

                        <input
                            id="tax"
                            v-model="form.tax"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.tax
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.tax"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.tax }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="shipping_cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Shipping cost
                        </label>

                        <input
                            id="shipping_cost"
                            v-model="
                                form.shipping_cost
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.shipping_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.shipping_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.shipping_cost
                            }}
                        </p>
                    </div>
                </div>

                <div
                    class="mt-5 rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                >
                    <div
                        class="flex items-center justify-between gap-4"
                    >
                        <div>
                            <p
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Initial total
                            </p>

                            <p
                                class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                            >
                                Item costs will be added
                                after the draft is created.
                            </p>
                        </div>

                        <p
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatAmount(
                                    initialTotal,
                                )
                            }}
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
                    Notes
                </h2>

                <div>
                    <label
                        for="notes"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Purchase notes
                    </label>

                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="5"
                        maxlength="10000"
                        placeholder="Optional purchase details or supplier instructions"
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
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/inventory-purchases"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="
                        form.processing ||
                        suppliers.length === 0
                    "
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Creating...'
                            : 'Create Draft Purchase'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>