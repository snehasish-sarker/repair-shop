<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    DeviceCustomerOption,
    DeviceDetail,
    DeviceForm,
} from '@/types/device'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<{
    device: DeviceDetail
    customers: DeviceCustomerOption[]
}>()

const form = useForm<DeviceForm>({
    customer_id: props.device.customer_id,
    device_type: props.device.device_type,
    brand: props.device.brand ?? '',
    model: props.device.model ?? '',
    serial_number:
        props.device.serial_number ?? '',
    imei: props.device.imei ?? '',
    color: props.device.color ?? '',
    condition_notes:
        props.device.condition_notes ?? '',
    accessories:
        props.device.accessories ?? '',
    notes: props.device.notes ?? '',
    status: props.device.status,
})

const submit = (): void => {
    form.put(
        `/business/devices/${props.device.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head title="Edit Device" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Device
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update the customer, identification,
                intake details, and status of this device.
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
                    Customer and device
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label
                            for="customer_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Customer
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="customer_id"
                            v-model.number="form.customer_id"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.customer_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select a customer
                            </option>

                            <option
                                v-for="customer in customers"
                                :key="customer.id"
                                :value="customer.id"
                            >
                                {{ customer.name }}
                                {{
                                    customer.phone
                                        ? `— ${customer.phone}`
                                        : ''
                                }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.customer_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.customer_id }}
                        </p>

                        <p
                            v-if="customers.length === 0"
                            class="mt-2 text-sm text-warning-600 dark:text-warning-400"
                        >
                            No active customers are available.
                        </p>
                    </div>

                    <div>
                        <label
                            for="device_type"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Device type
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="device_type"
                            v-model="form.device_type"
                            type="text"
                            placeholder="Phone, laptop, tablet"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.device_type
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.device_type"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.device_type }}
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
                            placeholder="Samsung, Apple, Dell"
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
                            for="model"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Model
                        </label>

                        <input
                            id="model"
                            v-model="form.model"
                            type="text"
                            placeholder="Enter device model"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.model
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.model"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.model }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="color"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Color
                        </label>

                        <input
                            id="color"
                            v-model="form.color"
                            type="text"
                            placeholder="Enter device color"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.color
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.color"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.color }}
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
                    Identification
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label
                            for="serial_number"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Serial number
                        </label>

                        <input
                            id="serial_number"
                            v-model="form.serial_number"
                            type="text"
                            placeholder="Enter serial number"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.serial_number
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.serial_number"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.serial_number }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="imei"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            IMEI
                        </label>

                        <input
                            id="imei"
                            v-model="form.imei"
                            type="text"
                            placeholder="Enter IMEI"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.imei
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.imei"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.imei }}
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
                    Intake details
                </h2>

                <div class="grid gap-5">
                    <div>
                        <label
                            for="condition_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Device condition
                        </label>

                        <textarea
                            id="condition_notes"
                            v-model="form.condition_notes"
                            rows="3"
                            placeholder="Describe scratches, damage, missing parts, or current condition"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.condition_notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.condition_notes"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.condition_notes }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="accessories"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Accessories received
                        </label>

                        <textarea
                            id="accessories"
                            v-model="form.accessories"
                            rows="3"
                            placeholder="Charger, case, battery, SIM tray, cables"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.accessories
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.accessories"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.accessories }}
                        </p>
                    </div>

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
                            rows="4"
                            placeholder="Add any additional device notes"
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
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div
                    class="flex items-center justify-between gap-4"
                >
                    <div>
                        <h2
                            class="font-medium text-gray-800 dark:text-white/90"
                        >
                            Device status
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Inactive devices remain stored but can be
                            excluded from active device selections.
                        </p>
                    </div>

                    <label
                        class="relative inline-flex cursor-pointer items-center"
                    >
                        <input
                            v-model="form.status"
                            type="checkbox"
                            true-value="active"
                            false-value="inactive"
                            class="peer sr-only"
                        >

                        <span
                            class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-500/20 dark:bg-gray-700"
                        />

                        <span
                            class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-5"
                        />
                    </label>
                </div>

                <p
                    v-if="form.errors.status"
                    class="mt-2 text-sm text-error-500"
                >
                    {{ form.errors.status }}
                </p>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/devices"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="
                        form.processing ||
                        customers.length === 0
                    "
                >
                    {{
                        form.processing
                            ? 'Updating...'
                            : 'Update Device'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>