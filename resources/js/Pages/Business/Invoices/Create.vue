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
    InvoiceCreateForm,
    InvoiceCreatePageProps,
    InvoiceCustomerOption,
    InvoiceRepairJobOption,
} from '@/types/invoice'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InvoiceCreatePageProps>()

const form = useForm<InvoiceCreateForm>({
    customer_id:
        props.defaults.customer_id,

    repair_job_id:
        props.defaults.repair_job_id,

    invoice_date:
        props.defaults.invoice_date,

    due_date:
        props.defaults.due_date ?? '',

    discount:
        props.defaults.discount,

    notes:
        props.defaults.notes ?? '',

    terms:
        props.defaults.terms ?? '',
})

const selectedCustomer =
    computed<InvoiceCustomerOption | null>(() => {
        if (form.customer_id === null) {
            return null
        }

        return props.customers.find(
            (customer) =>
                customer.id ===
                form.customer_id,
        ) ?? null
    })

const selectedRepairJob =
    computed<InvoiceRepairJobOption | null>(() => {
        if (form.repair_job_id === null) {
            return null
        }

        return props.repairJobs.find(
            (repairJob) =>
                repairJob.id ===
                form.repair_job_id,
        ) ?? null
    })

const availableRepairJobs =
    computed<InvoiceRepairJobOption[]>(() => {
        if (form.customer_id === null) {
            return []
        }

        return props.repairJobs.filter(
            (repairJob) =>
                repairJob.customer_id ===
                form.customer_id,
        )
    })

watch(
    () => form.repair_job_id,
    (repairJobId) => {
        if (repairJobId === null) {
            return
        }

        const repairJob =
            props.repairJobs.find(
                (item) =>
                    item.id === repairJobId,
            )

        if (!repairJob) {
            form.repair_job_id = null

            return
        }

        if (
            form.customer_id !==
            repairJob.customer_id
        ) {
            form.customer_id =
                repairJob.customer_id
        }
    },
)

watch(
    () => form.customer_id,
    (customerId) => {
        if (
            form.repair_job_id === null
        ) {
            return
        }

        const repairJob =
            props.repairJobs.find(
                (item) =>
                    item.id ===
                    form.repair_job_id,
            )

        if (
            !repairJob ||
            repairJob.customer_id !==
                customerId
        ) {
            form.repair_job_id = null
        }
    },
)

const customerLabel = (
    customer: InvoiceCustomerOption,
): string => {
    const contact =
        customer.phone ??
        customer.email

    return contact
        ? `${customer.name} — ${contact}`
        : customer.name
}

const repairJobLabel = (
    repairJob: InvoiceRepairJobOption,
): string => {
    const deviceName =
        repairJob.device?.display_name

    return deviceName
        ? `${repairJob.job_number} — ${deviceName}`
        : repairJob.job_number
}

const submit = (): void => {
    form.post(
        '/business/invoices',
    )
}
</script>

<template>
    <Head title="Create Invoice" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Create Invoice
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Create a draft invoice and add its
                    services, parts, and custom charges
                    afterward.
                </p>
            </div>

            <Link
                href="/business/invoices"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back to Invoices
            </Link>
        </div>

        <div
            v-if="customers.length === 0"
            class="rounded-2xl border border-warning-200 bg-warning-50 p-5 dark:border-warning-500/20 dark:bg-warning-500/10"
        >
            <h2
                class="font-medium text-warning-800 dark:text-warning-300"
            >
                No active customers available
            </h2>

            <p
                class="mt-1 text-sm text-warning-700 dark:text-warning-400"
            >
                Create or activate a customer before
                creating an invoice.
            </p>

            <Link
                href="/business/customers/create"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-warning-500 px-4 text-sm font-medium text-white transition hover:bg-warning-600"
            >
                Create Customer
            </Link>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Customer and Repair Job
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Select the customer and optionally
                        connect this invoice to a repair job.
                    </p>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="invoice_customer_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Customer

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="invoice_customer_id"
                            v-model.number="
                                form.customer_id
                            "
                            :disabled="
                                customers.length === 0
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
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
                            v-if="form.errors.customer_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.customer_id }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_repair_job_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Repair Job
                        </label>

                        <select
                            id="invoice_repair_job_id"
                            v-model.number="
                                form.repair_job_id
                            "
                            :disabled="
                                form.customer_id === null
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.repair_job_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                No repair job
                            </option>

                            <option
                                v-for="repairJob in availableRepairJobs"
                                :key="repairJob.id"
                                :value="repairJob.id"
                            >
                                {{
                                    repairJobLabel(
                                        repairJob,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.customer_id !== null &&
                                availableRepairJobs.length === 0
                            "
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            This customer does not have any
                            repair jobs.
                        </p>

                        <p
                            v-if="form.errors.repair_job_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors.repair_job_id
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="selectedCustomer"
                    class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <div
                        class="grid gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4"
                    >
                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Customer
                            </span>

                            <span
                                class="mt-1 block font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ selectedCustomer.name }}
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
                                    selectedCustomer.phone ??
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
                                    selectedCustomer.email ??
                                    '—'
                                }}
                            </span>
                        </div>

                        <div>
                            <span
                                class="block text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Address
                            </span>

                            <span
                                class="mt-1 block text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    selectedCustomer.address ??
                                    '—'
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    v-if="selectedRepairJob"
                    class="mt-4 rounded-xl border border-brand-200 bg-brand-50 p-4 dark:border-brand-500/20 dark:bg-brand-500/10"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p
                                class="text-sm font-medium text-brand-800 dark:text-brand-300"
                            >
                                {{
                                    selectedRepairJob.job_number
                                }}
                            </p>

                            <p
                                class="mt-1 text-sm text-brand-700 dark:text-brand-400"
                            >
                                {{
                                    selectedRepairJob.device
                                        ?.display_name ??
                                    'No device information'
                                }}
                            </p>

                            <p
                                class="mt-1 text-xs text-brand-600 dark:text-brand-400"
                            >
                                Status:
                                {{
                                    selectedRepairJob.status_label
                                }}
                            </p>
                        </div>

                        <Link
                            :href="`/business/repair-jobs/${selectedRepairJob.id}/edit`"
                            class="text-sm font-medium text-brand-600 transition hover:text-brand-700 dark:text-brand-400"
                        >
                            View Repair Job
                        </Link>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Invoice Details
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Set the invoice date, due date,
                        discount, notes, and payment terms.
                    </p>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="invoice_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Invoice Date

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="invoice_date"
                            v-model="form.invoice_date"
                            type="date"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.invoice_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.invoice_date"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.invoice_date }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_due_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Due Date
                        </label>

                        <input
                            id="invoice_due_date"
                            v-model="form.due_date"
                            type="date"
                            :min="
                                form.invoice_date ||
                                undefined
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.due_date
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.due_date"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.due_date }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_discount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Invoice Discount
                        </label>

                        <input
                            id="invoice_discount"
                            v-model="form.discount"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.discount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            This discount applies after all
                            invoice-line discounts and taxes.
                        </p>

                        <p
                            v-if="form.errors.discount"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.discount }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="invoice_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Customer Notes
                        </label>

                        <textarea
                            id="invoice_notes"
                            v-model="form.notes"
                            rows="4"
                            maxlength="10000"
                            placeholder="Optional notes displayed with this invoice"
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

                    <div class="md:col-span-2">
                        <label
                            for="invoice_terms"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Terms and Conditions
                        </label>

                        <textarea
                            id="invoice_terms"
                            v-model="form.terms"
                            rows="4"
                            maxlength="10000"
                            placeholder="Optional payment, warranty, or service terms"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.terms
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.terms"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.terms }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
            >
                <Link
                    href="/business/invoices"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="
                        form.processing ||
                        customers.length === 0
                    "
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Creating...'
                            : 'Create Draft Invoice'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>