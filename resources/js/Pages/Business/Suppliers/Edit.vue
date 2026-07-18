<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    SupplierEditPageProps,
    SupplierForm,
} from '@/types/supplier'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<SupplierEditPageProps>()

const form = useForm<SupplierForm>({
    name: props.supplier.name,

    contact_person:
        props.supplier.contact_person ?? '',

    email:
        props.supplier.email ?? '',

    phone:
        props.supplier.phone ?? '',

    alternate_phone:
        props.supplier.alternate_phone ?? '',

    address_line_1:
        props.supplier.address_line_1 ?? '',

    address_line_2:
        props.supplier.address_line_2 ?? '',

    city:
        props.supplier.city ?? '',

    state:
        props.supplier.state ?? '',

    postal_code:
        props.supplier.postal_code ?? '',

    country:
        props.supplier.country ?? '',

    tax_number:
        props.supplier.tax_number ?? '',

    notes:
        props.supplier.notes ?? '',

    status:
        props.supplier.status,
})

const submit = (): void => {
    form.put(
        `/business/suppliers/${props.supplier.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head :title="`Edit ${supplier.name}`" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Supplier
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update supplier details and contact
                information.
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
                    Supplier information
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Supplier name

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="organization"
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
                            for="contact_person"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Contact person
                        </label>

                        <input
                            id="contact_person"
                            v-model="
                                form.contact_person
                            "
                            type="text"
                            autocomplete="name"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.contact_person
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.contact_person
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.contact_person
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Email
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.email
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.email"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="phone"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Phone
                        </label>

                        <input
                            id="phone"
                            v-model="form.phone"
                            type="text"
                            autocomplete="tel"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.phone
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.phone"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.phone }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="alternate_phone"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Alternate phone
                        </label>

                        <input
                            id="alternate_phone"
                            v-model="
                                form.alternate_phone
                            "
                            type="text"
                            autocomplete="tel"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.alternate_phone
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.alternate_phone
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.alternate_phone
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="tax_number"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Tax number
                        </label>

                        <input
                            id="tax_number"
                            v-model="form.tax_number"
                            type="text"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.tax_number
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.tax_number
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.tax_number
                            }}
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
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="mb-5 text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Address
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div class="md:col-span-2">
                        <label
                            for="address_line_1"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Address line 1
                        </label>

                        <input
                            id="address_line_1"
                            v-model="
                                form.address_line_1
                            "
                            type="text"
                            autocomplete="address-line1"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.address_line_1
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.address_line_1
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.address_line_1
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="address_line_2"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Address line 2
                        </label>

                        <input
                            id="address_line_2"
                            v-model="
                                form.address_line_2
                            "
                            type="text"
                            autocomplete="address-line2"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.address_line_2
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.address_line_2
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.address_line_2
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="city"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            City
                        </label>

                        <input
                            id="city"
                            v-model="form.city"
                            type="text"
                            autocomplete="address-level2"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.city
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.city"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.city }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="state"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            State or region
                        </label>

                        <input
                            id="state"
                            v-model="form.state"
                            type="text"
                            autocomplete="address-level1"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.state
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.state"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.state }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="postal_code"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Postal code
                        </label>

                        <input
                            id="postal_code"
                            v-model="
                                form.postal_code
                            "
                            type="text"
                            autocomplete="postal-code"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.postal_code
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.postal_code
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.postal_code
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="country"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Country
                        </label>

                        <input
                            id="country"
                            v-model="form.country"
                            type="text"
                            autocomplete="country-name"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.country
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.country"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.country }}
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
                        Internal notes
                    </label>

                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="5"
                        class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                        :class="
                            form.errors.notes
                                ? 'border-error-500'
                                : 'border-gray-300 dark:border-gray-700'
                        "
                        placeholder="Optional information about this supplier"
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
                    href="/business/suppliers"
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
                            : 'Update Supplier'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>