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
import RepairJobPartsSection from './Partials/RepairJobPartsSection.vue'

import type {
    RepairJobDeviceOption,
    RepairJobEditPageProps,
    RepairJobForm,
    RepairJobServiceForm,
    RepairJobServiceLine,
} from '@/types/repair-job'

import type {
    RepairJobInventoryItemOption,
    RepairJobPart,
    RepairJobTotals,
} from '@/types/repair-job-part'

type RepairJobEditWithPartsPageProps =
    RepairJobEditPageProps & {
        inventoryItems: RepairJobInventoryItemOption[]
        repairJobParts: RepairJobPart[]
        repairTotals: RepairJobTotals
    }

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<RepairJobEditWithPartsPageProps>()

const page = usePage()

const form = useForm<RepairJobForm>({
    customer_id: props.repairJob.customer_id,
    device_id: props.repairJob.device_id,
    assigned_to: props.repairJob.assigned_to,
    status: props.repairJob.status,
    priority: props.repairJob.priority,
    reported_issue: props.repairJob.reported_issue,
    diagnosis: props.repairJob.diagnosis ?? '',
    work_notes: props.repairJob.work_notes ?? '',
    completion_notes:
        props.repairJob.completion_notes ?? '',
    estimated_cost:
        props.repairJob.estimated_cost ?? '',
    final_cost:
        props.repairJob.final_cost ?? '',
    expected_completion_at:
        props.repairJob.expected_completion_at ?? '',
})

const serviceForm = useForm<RepairJobServiceForm>({
    service_id: null,
    quantity: 1,
    unit_price: '',
    discount_amount: '0.00',
    description: '',
    notes: '',
})

const editingServiceLineId = ref<number | null>(
    null,
)

const deletingServiceLineId = ref<number | null>(
    null,
)

const filteredDevices = computed<
    RepairJobDeviceOption[]
>(() => {
    if (form.customer_id === null) {
        return []
    }

    return props.devices.filter(
        (device) =>
            device.customer_id ===
            form.customer_id,
    )
})

const selectedService = computed(() => {
    if (serviceForm.service_id === null) {
        return null
    }

    return props.services.find(
        (service) =>
            service.id ===
            serviceForm.service_id,
    ) ?? null
})

const businessCurrency = computed<string>(() => {
    const currency =
        page.props.auth.business?.currency

    return typeof currency === 'string'
        ? currency
        : ''
})

const serviceSubtotal = computed<number>(() => {
    const quantity = Number(
        serviceForm.quantity,
    )

    const unitPrice = Number(
        serviceForm.unit_price,
    )

    if (
        !Number.isFinite(quantity) ||
        !Number.isFinite(unitPrice)
    ) {
        return 0
    }

    return Math.max(
        0,
        quantity * unitPrice,
    )
})

const serviceDiscount = computed<number>(() => {
    const discount = Number(
        serviceForm.discount_amount,
    )

    if (!Number.isFinite(discount)) {
        return 0
    }

    return Math.min(
        Math.max(0, discount),
        serviceSubtotal.value,
    )
})

const serviceTotal = computed<number>(() => {
    return Math.max(
        0,
        serviceSubtotal.value -
            serviceDiscount.value,
    )
})

watch(
    () => form.customer_id,
    () => {
        if (form.device_id === null) {
            return
        }

        const selectedDeviceIsValid =
            filteredDevices.value.some(
                (device) =>
                    device.id ===
                    form.device_id,
            )

        if (!selectedDeviceIsValid) {
            form.device_id = null
        }
    },
)

watch(
    () => serviceForm.service_id,
    (serviceId) => {
        if (serviceId === null) {
            return
        }

        const service = props.services.find(
            (item) => item.id === serviceId,
        )

        if (!service) {
            return
        }

        serviceForm.unit_price =
            service.default_price

        serviceForm.description =
            service.description ?? ''
    },
)

const customerLabel = (
    customer: RepairJobEditPageProps[
        'customers'
    ][number],
): string => {
    const contact =
        customer.phone ??
        customer.email

    return contact
        ? `${customer.name} — ${contact}`
        : customer.name
}

const deviceLabel = (
    device: RepairJobDeviceOption,
): string => {
    const identifier =
        device.serial_number ??
        device.imei

    return identifier
        ? `${device.display_name} — ${identifier}`
        : device.display_name
}

const serviceOptionLabel = (
    service: RepairJobEditPageProps[
        'services'
    ][number],
): string => {
    return service.code
        ? `${service.name} (${service.code})`
        : service.name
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

const submit = (): void => {
    form.put(
        `/business/repair-jobs/${props.repairJob.id}`,
        {
            preserveScroll: true,
        },
    )
}

const resetServiceForm = (): void => {
    editingServiceLineId.value = null

    serviceForm.reset()
    serviceForm.clearErrors()
}

const editServiceLine = (
    line: RepairJobServiceLine,
): void => {
    editingServiceLineId.value = line.id

    serviceForm.clearErrors()

    serviceForm.service_id =
        line.service_id

    serviceForm.quantity =
        line.quantity

    serviceForm.unit_price =
        line.unit_price

    serviceForm.discount_amount =
        line.discount_amount

    serviceForm.description =
        line.description ?? ''

    serviceForm.notes =
        line.notes ?? ''
}

const submitService = (): void => {
    if (editingServiceLineId.value === null) {
        serviceForm.post(
            `/business/repair-jobs/${props.repairJob.id}/services`,
            {
                preserveScroll: true,

                onSuccess: () => {
                    resetServiceForm()
                },
            },
        )

        return
    }

    serviceForm.put(
        `/business/repair-jobs/${props.repairJob.id}/services/${editingServiceLineId.value}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                resetServiceForm()
            },
        },
    )
}

const deleteServiceLine = (
    line: RepairJobServiceLine,
): void => {
    const confirmed = window.confirm(
        `Remove "${line.service_name}" from this repair job?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/repair-jobs/${props.repairJob.id}/services/${line.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingServiceLineId.value =
                    line.id
            },

            onFinish: () => {
                deletingServiceLineId.value =
                    null
            },

            onSuccess: () => {
                if (
                    editingServiceLineId.value ===
                    line.id
                ) {
                    resetServiceForm()
                }
            },
        },
    )
}
</script>

<template>
    <Head
        :title="`Edit ${repairJob.job_number}`"
    />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Repair Job
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update repair job
                {{ repairJob.job_number }}.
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

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="customer_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Customer
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="customer_id"
                            v-model.number="
                                form.customer_id
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.customer_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select customer
                            </option>

                            <option
                                v-for="customer in customers"
                                :key="customer.id"
                                :value="customer.id"
                            >
                                {{
                                    customerLabel(
                                        customer,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors.customer_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.customer_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="device_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Device
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="device_id"
                            v-model.number="
                                form.device_id
                            "
                            :disabled="
                                form.customer_id ===
                                null
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.device_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                {{
                                    form.customer_id ===
                                    null
                                        ? 'Select a customer first'
                                        : 'Select device'
                                }}
                            </option>

                            <option
                                v-for="device in filteredDevices"
                                :key="device.id"
                                :value="device.id"
                            >
                                {{
                                    deviceLabel(
                                        device,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.customer_id !==
                                    null &&
                                filteredDevices.length ===
                                    0
                            "
                            class="mt-1.5 text-sm text-warning-600 dark:text-warning-400"
                        >
                            This customer does not have
                            an available device.
                        </p>

                        <p
                            v-if="form.errors.device_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.device_id }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="assigned_to"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Assigned staff
                        </label>

                        <select
                            id="assigned_to"
                            v-model.number="
                                form.assigned_to
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.assigned_to
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Unassigned
                            </option>

                            <option
                                v-for="staffMember in staff"
                                :key="staffMember.id"
                                :value="staffMember.id"
                            >
                                {{ staffMember.name }}
                                — {{ staffMember.email }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors.assigned_to
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.assigned_to
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="expected_completion_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Expected completion
                        </label>

                        <input
                            id="expected_completion_at"
                            v-model="
                                form.expected_completion_at
                            "
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .expected_completion_at
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors
                                    .expected_completion_at
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .expected_completion_at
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
                    Job status and priority
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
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
                                v-for="statusOption in statuses"
                                :key="statusOption.value"
                                :value="statusOption.value"
                            >
                                {{ statusOption.label }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.status"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="priority"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Priority
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="priority"
                            v-model="form.priority"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.priority
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="priorityOption in priorities"
                                :key="priorityOption.value"
                                :value="priorityOption.value"
                            >
                                {{ priorityOption.label }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.priority"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.priority }}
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
                    Repair details
                </h2>

                <div class="space-y-5">
                    <div>
                        <label
                            for="reported_issue"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Reported issue
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <textarea
                            id="reported_issue"
                            v-model="
                                form.reported_issue
                            "
                            rows="4"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.reported_issue
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                form.errors.reported_issue
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.reported_issue
                            }}
                        </p>
                    </div>

                    <div
                        class="grid gap-5 md:grid-cols-2"
                    >
                        <div>
                            <label
                                for="diagnosis"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Diagnosis
                            </label>

                            <textarea
                                id="diagnosis"
                                v-model="form.diagnosis"
                                rows="4"
                                class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    form.errors.diagnosis
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            />

                            <p
                                v-if="
                                    form.errors.diagnosis
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    form.errors.diagnosis
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="work_notes"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Work notes
                            </label>

                            <textarea
                                id="work_notes"
                                v-model="form.work_notes"
                                rows="4"
                                class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    form.errors.work_notes
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            />

                            <p
                                v-if="
                                    form.errors.work_notes
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    form.errors.work_notes
                                }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label
                            for="completion_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Completion notes
                        </label>

                        <textarea
                            id="completion_notes"
                            v-model="
                                form.completion_notes
                            "
                            rows="4"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.completion_notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                form.errors.completion_notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.completion_notes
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
                    Repair cost
                </h2>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="estimated_cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Estimated cost
                        </label>

                        <input
                            id="estimated_cost"
                            v-model="
                                form.estimated_cost
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.estimated_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.estimated_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.estimated_cost
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="final_cost"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Final cost
                        </label>

                        <input
                            id="final_cost"
                            v-model="form.final_cost"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.final_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.final_cost"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.final_cost }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/repair-jobs"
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
                            : 'Update Repair Job'
                    }}
                </button>
            </div>
        </form>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Repair services
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Add service charges, quantities,
                        prices, and discounts.
                    </p>
                </div>

                <button
                    v-if="
                        editingServiceLineId !==
                        null
                    "
                    type="button"
                    class="text-sm font-medium text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"
                    @click="resetServiceForm"
                >
                    Cancel editing
                </button>
            </div>

            <form
                class="mt-6 space-y-5 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                @submit.prevent="submitService"
            >
                <h3
                    class="font-medium text-gray-800 dark:text-white/90"
                >
                    {{
                        editingServiceLineId ===
                        null
                            ? 'Add service'
                            : 'Edit service'
                    }}
                </h3>

                <div
                    class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                >
                    <div class="xl:col-span-2">
                        <label
                            for="service_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Service
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="service_id"
                            v-model.number="
                                serviceForm.service_id
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                serviceForm.errors.service_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select service
                            </option>

                            <option
                                v-for="service in services"
                                :key="service.id"
                                :value="service.id"
                            >
                                {{
                                    serviceOptionLabel(
                                        service,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                serviceForm.errors.service_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors.service_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="service_quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Quantity
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="service_quantity"
                            v-model.number="
                                serviceForm.quantity
                            "
                            type="number"
                            min="1"
                            step="1"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                serviceForm.errors.quantity
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                serviceForm.errors.quantity
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors.quantity
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="service_unit_price"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit price
                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="service_unit_price"
                            v-model="
                                serviceForm.unit_price
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                serviceForm.errors.unit_price
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                serviceForm.errors.unit_price
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors.unit_price
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="service_discount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Discount amount
                        </label>

                        <input
                            id="service_discount"
                            v-model="
                                serviceForm.discount_amount
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                serviceForm.errors.discount_amount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                serviceForm.errors.discount_amount
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors
                                    .discount_amount
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2 xl:col-span-3">
                        <label
                            for="service_description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description
                        </label>

                        <textarea
                            id="service_description"
                            v-model="
                                serviceForm.description
                            "
                            rows="3"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                serviceForm.errors.description
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                serviceForm.errors.description
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors.description
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2 xl:col-span-4">
                        <label
                            for="service_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="service_notes"
                            v-model="serviceForm.notes"
                            rows="2"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                serviceForm.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                serviceForm.errors.notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                serviceForm.errors.notes
                            }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-4 rounded-lg bg-gray-50 p-4 dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        class="grid grid-cols-3 gap-6 text-sm"
                    >
                        <div>
                            <div
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Subtotal
                            </div>

                            <div
                                class="mt-1 font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        serviceSubtotal,
                                    )
                                }}
                            </div>
                        </div>

                        <div>
                            <div
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Discount
                            </div>

                            <div
                                class="mt-1 font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        serviceDiscount,
                                    )
                                }}
                            </div>
                        </div>

                        <div>
                            <div
                                class="text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </div>

                            <div
                                class="mt-1 font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        serviceTotal,
                                    )
                                }}
                            </div>
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="
                            serviceForm.processing ||
                            selectedService === null
                        "
                    >
                        {{
                            serviceForm.processing
                                ? 'Saving...'
                                : editingServiceLineId ===
                                    null
                                    ? 'Add Service'
                                    : 'Update Service'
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
                                Service
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Quantity
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Unit price
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Subtotal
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
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="line in repairJobServices"
                            :key="line.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-4 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ line.service_name }}
                                </div>

                                <div
                                    v-if="line.service_code"
                                    class="mt-1 text-xs uppercase text-gray-500 dark:text-gray-400"
                                >
                                    {{ line.service_code }}
                                </div>

                                <p
                                    v-if="line.description"
                                    class="mt-2 max-w-md text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ line.description }}
                                </p>

                                <p
                                    v-if="line.notes"
                                    class="mt-1 text-xs text-gray-400 dark:text-gray-500"
                                >
                                    Notes: {{ line.notes }}
                                </p>
                            </td>

                            <td
                                class="px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{ line.quantity }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        line.unit_price,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        line.subtotal,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        line.discount_amount,
                                    )
                                }}
                            </td>

                            <td
                                class="whitespace-nowrap px-4 py-4 text-right text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        line.total_amount,
                                    )
                                }}
                            </td>

                            <td class="px-4 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <button
                                        type="button"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                        @click="
                                            editServiceLine(
                                                line,
                                            )
                                        "
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingServiceLineId ===
                                            line.id
                                        "
                                        @click="
                                            deleteServiceLine(
                                                line,
                                            )
                                        "
                                    >
                                        {{
                                            deletingServiceLineId ===
                                            line.id
                                                ? 'Removing...'
                                                : 'Remove'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                repairJobServices.length ===
                                0
                            "
                        >
                            <td
                                colspan="7"
                                class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No services have been added
                                to this repair job.
                            </td>
                        </tr>
                    </tbody>

                    <tfoot
                        v-if="
                            repairJobServices.length >
                            0
                        "
                    >
                        <tr
                            class="border-t border-gray-200 dark:border-gray-800"
                        >
                            <td
                                colspan="3"
                                class="px-4 py-3 text-right text-sm text-gray-500 dark:text-gray-400"
                            >
                                Service subtotal
                            </td>

                            <td
                                colspan="4"
                                class="px-4 py-3 text-right text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        serviceTotals.subtotal,
                                    )
                                }}
                            </td>
                        </tr>

                        <tr>
                            <td
                                colspan="3"
                                class="px-4 py-3 text-right text-sm text-gray-500 dark:text-gray-400"
                            >
                                Service discount
                            </td>

                            <td
                                colspan="4"
                                class="px-4 py-3 text-right text-sm font-medium text-error-500"
                            >
                                -
                                {{
                                    formatAmount(
                                        serviceTotals.discount,
                                    )
                                }}
                            </td>
                        </tr>

                        <tr
                            class="border-t border-gray-200 dark:border-gray-800"
                        >
                            <td
                                colspan="3"
                                class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                Service total
                            </td>

                            <td
                                colspan="4"
                                class="px-4 py-4 text-right text-lg font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        serviceTotals.total,
                                    )
                                }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <RepairJobPartsSection
            :repair-job-id="repairJob.id"
            :inventory-items="inventoryItems"
            :repair-job-parts="repairJobParts"
            :repair-totals="repairTotals"
        />
    </div>
</template>