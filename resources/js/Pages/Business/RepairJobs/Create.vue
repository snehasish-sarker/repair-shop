<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'
import {
    computed,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    RepairJobCreatePageProps,
    RepairJobDeviceOption,
    RepairJobForm,
} from '@/types/repair-job'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<RepairJobCreatePageProps>()

const form = useForm<RepairJobForm>({
    customer_id: null,
    device_id: null,
    assigned_to: null,
    status: 'pending',
    priority: 'normal',
    reported_issue: '',
    diagnosis: '',
    work_notes: '',
    completion_notes: '',
    estimated_cost: '',
    final_cost: '',
    expected_completion_at: '',
})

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

const customerLabel = (
    customer: RepairJobCreatePageProps[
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

const submit = (): void => {
    form.post('/business/repair-jobs', {
        preserveScroll: true,
    })
}
</script>

<template>
    <Head title="Create Repair Job" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Create Repair Job
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Register a customer device and start
                tracking the repair workflow.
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
                                form.customer_id === null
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
                            an active device.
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

                <div class="grid gap-5 md:grid-cols-2">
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
                                :key="
                                    statusOption.value
                                "
                                :value="
                                    statusOption.value
                                "
                            >
                                {{
                                    statusOption.label
                                }}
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
                                :key="
                                    priorityOption.value
                                "
                                :value="
                                    priorityOption.value
                                "
                            >
                                {{
                                    priorityOption.label
                                }}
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
                            placeholder="Describe the issue reported by the customer"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .reported_issue
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                form.errors
                                    .reported_issue
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .reported_issue
                            }}
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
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
                                placeholder="Initial or confirmed diagnosis"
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
                                v-model="
                                    form.work_notes
                                "
                                rows="4"
                                placeholder="Internal technician notes"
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
                            placeholder="Work completed, testing results, or delivery notes"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .completion_notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="
                                form.errors
                                    .completion_notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .completion_notes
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
                    Cost estimate
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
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
                            inputmode="decimal"
                            placeholder="0.00"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors
                                    .estimated_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors
                                    .estimated_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .estimated_cost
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
                            inputmode="decimal"
                            placeholder="0.00"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.final_cost
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="
                                form.errors.final_cost
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.final_cost
                            }}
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
                            ? 'Creating...'
                            : 'Create Repair Job'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>