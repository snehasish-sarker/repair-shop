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
    reactive,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    InvoiceCustomerOption,
    InvoiceEditForm,
    InvoiceEditPageProps,
    InvoiceItemForm,
    InvoiceItemLine,
    InvoiceItemType,
    InvoicePaymentForm,
    InvoicePaymentLine,
    InvoicePaymentMethod,
    InvoiceRepairJobOption,
    InvoiceRepairJobPartOption,
    InvoiceRepairJobServiceOption,
    InvoiceStatus,
} from '@/types/invoice'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<InvoiceEditPageProps>()

const page = usePage()

const editingItemId =
    ref<number | null>(null)

const deletingItemId =
    ref<number | null>(null)

const issuingInvoice =
    ref<boolean>(false)

const voidingInvoice =
    ref<boolean>(false)

const voidingPaymentId =
    ref<number | null>(null)

const showingVoidPaymentId =
    ref<number | null>(null)

const voidReasons = reactive<
    Record<number, string>
>({})

const invoiceForm =
    useForm<InvoiceEditForm>({
        customer_id:
            props.invoice.customer_id,

        repair_job_id:
            props.invoice.repair_job_id,

        invoice_date:
            props.invoice.invoice_date,

        due_date:
            props.invoice.due_date ?? '',

        discount:
            props.invoice.discount,

        notes:
            props.invoice.notes ?? '',

        terms:
            props.invoice.terms ?? '',
    })

const itemForm =
    useForm<InvoiceItemForm>({
        type: 'custom',
        repair_job_service_id: null,
        repair_job_part_id: null,
        name: '',
        description: '',
        sku: '',
        unit: '',
        quantity: '1.000',
        unit_price: '0.00',
        discount: '0.00',
        tax: '0.00',
        notes: '',
    })

const paymentForm =
    useForm<InvoicePaymentForm>({
        payment_method: 'cash',
        amount: props.invoice.balance_due,
        transaction_reference: '',
        paid_at: localDateTime(),
        notes: '',
    })

const permissions =
    computed<string[]>(() => {
        const authPermissions =
            page.props.auth.permissions

        return Array.isArray(
            authPermissions,
        )
            ? authPermissions
            : []
    })

const isOwner =
    computed<boolean>(() => {
        return Boolean(
            page.props.auth.is_owner,
        )
    })

const canUpdate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'invoices.update',
            )
        )
    })

const actionError =
    computed<string | null>(() => {
        const errors = page.props.errors as Record<
            string,
            string | undefined
        >

        return (
            errors.invoice ??
            errors.payment ??
            null
        )
    })

const selectedCustomer =
    computed<InvoiceCustomerOption | null>(() => {
        if (
            invoiceForm.customer_id ===
            null
        ) {
            return null
        }

        return props.customers.find(
            (customer) =>
                customer.id ===
                invoiceForm.customer_id,
        ) ?? null
    })

const selectedRepairJob =
    computed<InvoiceRepairJobOption | null>(() => {
        if (
            invoiceForm.repair_job_id ===
            null
        ) {
            return null
        }

        return props.repairJobs.find(
            (repairJob) =>
                repairJob.id ===
                invoiceForm.repair_job_id,
        ) ?? null
    })

const availableRepairJobs =
    computed<InvoiceRepairJobOption[]>(() => {
        if (
            invoiceForm.customer_id ===
            null
        ) {
            return []
        }

        return props.repairJobs.filter(
            (repairJob) =>
                repairJob.customer_id ===
                invoiceForm.customer_id,
        )
    })

const selectedService =
    computed<InvoiceRepairJobServiceOption | null>(
        () => {
            if (
                itemForm
                    .repair_job_service_id ===
                null
            ) {
                return null
            }

            return props.repairJobServices.find(
                (service) =>
                    service.id ===
                    itemForm
                        .repair_job_service_id,
            ) ?? null
        },
    )

const selectedPart =
    computed<InvoiceRepairJobPartOption | null>(
        () => {
            if (
                itemForm.repair_job_part_id ===
                null
            ) {
                return null
            }

            return props.repairJobParts.find(
                (part) =>
                    part.id ===
                    itemForm.repair_job_part_id,
            ) ?? null
        },
    )

const addedServiceIds =
    computed<number[]>(() => {
        return props.invoiceItems
            .map(
                (item) =>
                    item.repair_job_service_id,
            )
            .filter(
                (
                    serviceId,
                ): serviceId is number =>
                    serviceId !== null,
            )
    })

const addedPartIds =
    computed<number[]>(() => {
        return props.invoiceItems
            .map(
                (item) =>
                    item.repair_job_part_id,
            )
            .filter(
                (
                    partId,
                ): partId is number =>
                    partId !== null,
            )
    })

const availableServices =
    computed<
        InvoiceRepairJobServiceOption[]
    >(() => {
        return props.repairJobServices.filter(
            (service) =>
                !addedServiceIds.value.includes(
                    service.id,
                ) ||
                service.id ===
                    itemForm
                        .repair_job_service_id,
        )
    })

const availableParts =
    computed<
        InvoiceRepairJobPartOption[]
    >(() => {
        return props.repairJobParts.filter(
            (part) =>
                !addedPartIds.value.includes(
                    part.id,
                ) ||
                part.id ===
                    itemForm
                        .repair_job_part_id,
        )
    })

const hasLinkedRepairItems =
    computed<boolean>(() => {
        return props.invoiceItems.some(
            (item) =>
                item.repair_job_service_id !==
                    null ||
                item.repair_job_part_id !==
                    null,
        )
    })

const completedPayments =
    computed<InvoicePaymentLine[]>(() => {
        return props.payments.filter(
            (payment) =>
                payment.status ===
                'completed',
        )
    })

const itemDiscountTotal =
    computed<number>(() => {
        return props.invoiceItems.reduce(
            (total, item) =>
                total +
                safeNumber(
                    item.discount,
                ),
            0,
        )
    })

const invoicePreviewTotal =
    computed<number>(() => {
        return Math.max(
            0,
            safeNumber(
                props.invoiceTotals.subtotal,
            ) -
                itemDiscountTotal.value +
                safeNumber(
                    props.invoiceTotals.tax,
                ) -
                safeNumber(
                    invoiceForm.discount,
                ),
        )
    })

const itemSubtotal =
    computed<number>(() => {
        return Math.max(
            0,
            safeNumber(
                itemForm.quantity,
            ) *
                safeNumber(
                    itemForm.unit_price,
                ),
        )
    })

const itemTotal =
    computed<number>(() => {
        return Math.max(
            0,
            itemSubtotal.value -
                safeNumber(
                    itemForm.discount,
                ) +
                safeNumber(
                    itemForm.tax,
                ),
        )
    })

watch(
    () => invoiceForm.repair_job_id,
    (repairJobId) => {
        if (repairJobId === null) {
            return
        }

        const repairJob =
            props.repairJobs.find(
                (item) =>
                    item.id ===
                    repairJobId,
            )

        if (!repairJob) {
            invoiceForm.repair_job_id =
                null

            return
        }

        if (
            invoiceForm.customer_id !==
            repairJob.customer_id
        ) {
            invoiceForm.customer_id =
                repairJob.customer_id
        }
    },
)

watch(
    () => invoiceForm.customer_id,
    (customerId) => {
        if (
            invoiceForm.repair_job_id ===
            null
        ) {
            return
        }

        const repairJob =
            props.repairJobs.find(
                (item) =>
                    item.id ===
                    invoiceForm.repair_job_id,
            )

        if (
            !repairJob ||
            repairJob.customer_id !==
                customerId
        ) {
            invoiceForm.repair_job_id =
                null
        }
    },
)

watch(
    () => itemForm.type,
    (type) => {
        if (
            editingItemId.value !== null
        ) {
            return
        }

        resetSourceFields()

        if (type === 'custom') {
            resetEditableItemFields()
        }
    },
)

watch(
    () => itemForm.repair_job_service_id,
    (serviceId) => {
        if (
            editingItemId.value !== null ||
            serviceId === null
        ) {
            return
        }

        const service =
            props.repairJobServices.find(
                (item) =>
                    item.id === serviceId,
            )

        if (!service) {
            return
        }

        itemForm.name =
            service.name

        itemForm.description =
            service.description ?? ''

        itemForm.sku =
            service.code ?? ''

        itemForm.unit =
            'service'

        itemForm.quantity =
            service.quantity

        itemForm.unit_price =
            service.unit_price

        itemForm.discount =
            service.discount

        itemForm.tax =
            '0.00'

        itemForm.notes =
            service.notes ?? ''
    },
)

watch(
    () => itemForm.repair_job_part_id,
    (partId) => {
        if (
            editingItemId.value !== null ||
            partId === null
        ) {
            return
        }

        const part =
            props.repairJobParts.find(
                (item) =>
                    item.id === partId,
            )

        if (!part) {
            return
        }

        itemForm.name =
            part.name

        itemForm.description =
            part.description ?? ''

        itemForm.sku =
            part.sku ?? ''

        itemForm.unit =
            part.unit ?? ''

        itemForm.quantity =
            part.quantity

        itemForm.unit_price =
            part.unit_price

        itemForm.discount =
            part.discount

        itemForm.tax =
            '0.00'

        itemForm.notes =
            part.notes ?? ''
    },
)

watch(
    () => props.invoice.balance_due,
    (balanceDue) => {
        if (!paymentForm.processing) {
            paymentForm.amount =
                balanceDue
        }
    },
)

function localDateTime(): string {
    const now = new Date()

    const local = new Date(
        now.getTime() -
            now.getTimezoneOffset() *
                60_000,
    )

    return local
        .toISOString()
        .slice(0, 16)
}

function safeNumber(
    value: string | number,
): number {
    const number = Number(value)

    return Number.isFinite(number)
        ? number
        : 0
}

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
    const device =
        repairJob.device?.display_name

    return device
        ? `${repairJob.job_number} — ${device}`
        : repairJob.job_number
}

const serviceLabel = (
    service: InvoiceRepairJobServiceOption,
): string => {
    return service.code
        ? `${service.name} (${service.code})`
        : service.name
}

const partLabel = (
    part: InvoiceRepairJobPartOption,
): string => {
    return part.sku
        ? `${part.name} (${part.sku})`
        : part.name
}

const formatAmount = (
    value: string | number,
): string => {
    const formatted =
        safeNumber(value).toLocaleString(
            undefined,
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            },
        )

    return props.invoice.currency
        ? `${props.invoice.currency} ${formatted}`
        : formatted
}

const formatQuantity = (
    value: string | number,
): string => {
    return safeNumber(
        value,
    ).toLocaleString(
        undefined,
        {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3,
        },
    )
}

const statusClass = (
    status: InvoiceStatus,
): string => {
    const classes: Record<
        InvoiceStatus,
        string
    > = {
        draft:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        issued:
            'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-400',

        partially_paid:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        paid:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        void:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
}

const submitInvoice = (): void => {
    if (
        !props.invoice.is_editable ||
        !canUpdate.value
    ) {
        return
    }

    invoiceForm.put(
        `/business/invoices/${props.invoice.id}`,
        {
            preserveScroll: true,
        },
    )
}

const issueInvoice = (): void => {
    if (
        !props.invoice.is_issuable ||
        !canUpdate.value ||
        issuingInvoice.value
    ) {
        return
    }

    const confirmed = window.confirm(
        `Issue invoice "${props.invoice.invoice_number}"? Issued invoices can no longer be edited.`,
    )

    if (!confirmed) {
        return
    }

    router.post(
        `/business/invoices/${props.invoice.id}/issue`,
        {},
        {
            preserveScroll: true,

            onStart: () => {
                issuingInvoice.value = true
            },

            onFinish: () => {
                issuingInvoice.value = false
            },
        },
    )
}

const voidInvoice = (): void => {
    if (
        !props.invoice.is_voidable ||
        completedPayments.value.length > 0 ||
        !canUpdate.value ||
        voidingInvoice.value
    ) {
        return
    }

    const confirmed = window.confirm(
        `Void invoice "${props.invoice.invoice_number}"? The invoice balance will be closed and it cannot receive further payments.`,
    )

    if (!confirmed) {
        return
    }

    router.post(
        `/business/invoices/${props.invoice.id}/void`,
        {},
        {
            preserveScroll: true,

            onStart: () => {
                voidingInvoice.value = true
            },

            onFinish: () => {
                voidingInvoice.value = false
            },
        },
    )
}

const resetSourceFields = (): void => {
    itemForm.repair_job_service_id =
        null

    itemForm.repair_job_part_id =
        null
}

const resetEditableItemFields = (): void => {
    itemForm.name = ''
    itemForm.description = ''
    itemForm.sku = ''
    itemForm.unit = ''
    itemForm.quantity = '1.000'
    itemForm.unit_price = '0.00'
    itemForm.discount = '0.00'
    itemForm.tax = '0.00'
    itemForm.notes = ''
}

const resetItemForm = (): void => {
    editingItemId.value = null

    itemForm.reset()
    itemForm.clearErrors()

    itemForm.type = 'custom'
    itemForm.repair_job_service_id =
        null
    itemForm.repair_job_part_id =
        null

    resetEditableItemFields()
}

const editItem = (
    item: InvoiceItemLine,
): void => {
    editingItemId.value =
        item.id

    itemForm.clearErrors()

    itemForm.type =
        item.type

    itemForm.repair_job_service_id =
        item.repair_job_service_id

    itemForm.repair_job_part_id =
        item.repair_job_part_id

    itemForm.name =
        item.name

    itemForm.description =
        item.description ?? ''

    itemForm.sku =
        item.sku ?? ''

    itemForm.unit =
        item.unit ?? ''

    itemForm.quantity =
        item.quantity

    itemForm.unit_price =
        item.unit_price

    itemForm.discount =
        item.discount

    itemForm.tax =
        item.tax

    itemForm.notes =
        item.notes ?? ''
}

const submitItem = (): void => {
    if (
        !props.invoice.is_editable ||
        !canUpdate.value
    ) {
        return
    }

    if (
        editingItemId.value === null
    ) {
        itemForm.post(
            `/business/invoices/${props.invoice.id}/items`,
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
        `/business/invoices/${props.invoice.id}/items/${editingItemId.value}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                resetItemForm()
            },
        },
    )
}

const deleteItem = (
    item: InvoiceItemLine,
): void => {
    if (
        !props.invoice.is_editable ||
        !canUpdate.value ||
        deletingItemId.value !== null
    ) {
        return
    }

    const confirmed = window.confirm(
        `Remove "${item.name}" from this invoice?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/invoices/${props.invoice.id}/items/${item.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingItemId.value =
                    item.id
            },

            onFinish: () => {
                deletingItemId.value =
                    null
            },

            onSuccess: () => {
                if (
                    editingItemId.value ===
                    item.id
                ) {
                    resetItemForm()
                }
            },
        },
    )
}

const submitPayment = (): void => {
    if (
        !props.invoice.is_payable ||
        !canUpdate.value
    ) {
        return
    }

    paymentForm.post(
        `/business/invoices/${props.invoice.id}/payments`,
        {
            preserveScroll: true,

            onSuccess: () => {
                paymentForm.reset()

                paymentForm.payment_method =
                    'cash'

                paymentForm.amount =
                    props.invoice.balance_due

                paymentForm.paid_at =
                    localDateTime()
            },
        },
    )
}

const showVoidPayment = (
    payment: InvoicePaymentLine,
): void => {
    showingVoidPaymentId.value =
        payment.id

    voidReasons[payment.id] = ''
}

const cancelVoidPayment = (): void => {
    showingVoidPaymentId.value =
        null
}

const voidPayment = (
    payment: InvoicePaymentLine,
): void => {
    const reason =
        voidReasons[payment.id]?.trim()

    if (
        !payment.is_voidable ||
        !canUpdate.value ||
        !reason ||
        voidingPaymentId.value !== null
    ) {
        return
    }

    const confirmed = window.confirm(
        `Void payment "${payment.payment_number}"?`,
    )

    if (!confirmed) {
        return
    }

    router.post(
        `/business/invoices/${props.invoice.id}/payments/${payment.id}/void`,
        {
            void_reason: reason,
        },
        {
            preserveScroll: true,

            onStart: () => {
                voidingPaymentId.value =
                    payment.id
            },

            onFinish: () => {
                voidingPaymentId.value =
                    null
            },

            onSuccess: () => {
                showingVoidPaymentId.value =
                    null
            },
        },
    )
}
</script>

<template>
    <Head
        :title="`Invoice ${invoice.invoice_number}`"
    />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
        >
            <div>
                <div
                    class="flex flex-wrap items-center gap-3"
                >
                    <h1
                        class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                    >
                        Invoice
                        {{ invoice.invoice_number }}
                    </h1>

                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="
                            statusClass(
                                invoice.status,
                            )
                        "
                    >
                        {{ invoice.status_label }}
                    </span>

                    <span
                        v-if="invoice.is_overdue"
                        class="inline-flex rounded-full bg-error-50 px-2.5 py-1 text-xs font-medium text-error-600 dark:bg-error-500/15 dark:text-error-400"
                    >
                        Overdue
                    </span>
                </div>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    {{ invoice.customer_name }}

                    <span v-if="invoice.repair_job">
                        ·
                        {{ invoice.repair_job.job_number }}
                    </span>
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <button
                    v-if="
                        invoice.is_issuable &&
                        canUpdate
                    "
                    type="button"
                    :disabled="issuingInvoice"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-success-500 px-4 text-sm font-medium text-white transition hover:bg-success-600 disabled:cursor-not-allowed disabled:opacity-60"
                    @click="issueInvoice"
                >
                    {{
                        issuingInvoice
                            ? 'Issuing...'
                            : 'Issue Invoice'
                    }}
                </button>

                <button
                    v-if="
                        invoice.is_voidable &&
                        canUpdate
                    "
                    type="button"
                    :disabled="
                        voidingInvoice ||
                        completedPayments.length > 0
                    "
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-error-300 px-4 text-sm font-medium text-error-600 transition hover:bg-error-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-error-500/40 dark:text-error-400 dark:hover:bg-error-500/10"
                    @click="voidInvoice"
                >
                    {{
                        voidingInvoice
                            ? 'Voiding...'
                            : 'Void Invoice'
                    }}
                </button>

                <Link
                    href="/business/invoices"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Back to Invoices
                </Link>
            </div>
        </div>

        <div
            v-if="actionError"
            class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
            {{ actionError }}
        </div>

        <div
            v-if="
                invoice.is_voidable &&
                completedPayments.length > 0
            "
            class="rounded-xl border border-warning-200 bg-warning-50 px-4 py-3 text-sm text-warning-700 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-400"
        >
            Void all completed payments before voiding
            this invoice.
        </div>

        <div
            v-if="!invoice.is_editable"
            class="rounded-xl border border-blue-light-200 bg-blue-light-50 px-4 py-3 text-sm text-blue-light-700 dark:border-blue-light-500/20 dark:bg-blue-light-500/10 dark:text-blue-light-400"
        >
            Issued, paid, and void invoices cannot be
            edited. Their customer, dates, prices, and
            invoice items are preserved as historical
            records.
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submitInvoice"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Customer and Invoice Details
                </h2>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="invoice_customer"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Customer
                        </label>

                        <select
                            id="invoice_customer"
                            v-model.number="
                                invoiceForm.customer_id
                            "
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate ||
                                hasLinkedRepairItems
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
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
                            v-if="invoiceForm.errors.customer_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.customer_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_repair_job"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Repair Job
                        </label>

                        <select
                            id="invoice_repair_job"
                            v-model.number="
                                invoiceForm.repair_job_id
                            "
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate ||
                                hasLinkedRepairItems
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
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
                                hasLinkedRepairItems &&
                                invoice.is_editable
                            "
                            class="mt-1.5 text-xs text-warning-600 dark:text-warning-400"
                        >
                            Remove linked service and part
                            lines before changing the
                            customer or repair job.
                        </p>

                        <p
                            v-if="
                                invoiceForm.errors.repair_job_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.repair_job_id
                            }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="invoice_date"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Invoice Date
                        </label>

                        <input
                            id="invoice_date"
                            v-model="
                                invoiceForm.invoice_date
                            "
                            type="date"
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-white"
                        >

                        <p
                            v-if="
                                invoiceForm.errors.invoice_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.invoice_date
                            }}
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
                            v-model="
                                invoiceForm.due_date
                            "
                            type="date"
                            :min="
                                invoiceForm.invoice_date ||
                                undefined
                            "
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-white"
                        >

                        <p
                            v-if="
                                invoiceForm.errors.due_date
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.due_date
                            }}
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
                            v-model="
                                invoiceForm.discount
                            "
                            type="number"
                            min="0"
                            step="0.01"
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-white"
                        >

                        <p
                            v-if="
                                invoiceForm.errors.discount
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.discount
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="invoice_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="invoice_notes"
                            v-model="invoiceForm.notes"
                            rows="3"
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate
                            "
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-white"
                        />

                        <p
                            v-if="
                                invoiceForm.errors.notes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.notes
                            }}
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
                            v-model="invoiceForm.terms"
                            rows="3"
                            :disabled="
                                !invoice.is_editable ||
                                !canUpdate
                            "
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:text-white"
                        />

                        <p
                            v-if="
                                invoiceForm.errors.terms
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                invoiceForm.errors.terms
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="
                        invoice.is_editable &&
                        canUpdate
                    "
                    class="mt-6 flex justify-end"
                >
                    <button
                        type="submit"
                        :disabled="
                            invoiceForm.processing
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            invoiceForm.processing
                                ? 'Updating...'
                                : 'Update Invoice'
                        }}
                    </button>
                </div>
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
                        Invoice Items
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Add repair services, parts, or
                        custom invoice lines.
                    </p>
                </div>

                <button
                    v-if="
                        editingItemId !== null
                    "
                    type="button"
                    class="text-sm font-medium text-gray-600 transition hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
                    @click="resetItemForm"
                >
                    Cancel Editing
                </button>
            </div>

            <form
                v-if="
                    invoice.is_editable &&
                    canUpdate
                "
                class="mt-6 space-y-5 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                @submit.prevent="submitItem"
            >
                <div
                    class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                >
                    <div>
                        <label
                            for="invoice_item_type"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Item Type
                        </label>

                        <select
                            id="invoice_item_type"
                            v-model="itemForm.type"
                            :disabled="
                                editingItemId !== null
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option
                                v-for="type in itemTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>
                    </div>

                    <div
                        v-if="
                            itemForm.type ===
                            'service'
                        "
                        class="md:col-span-2"
                    >
                        <label
                            for="repair_job_service"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Repair Service
                        </label>

                        <select
                            id="repair_job_service"
                            v-model.number="
                                itemForm.repair_job_service_id
                            "
                            :disabled="
                                editingItemId !== null
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                itemForm.errors
                                    .repair_job_service_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select repair service
                            </option>

                            <option
                                v-for="service in availableServices"
                                :key="service.id"
                                :value="service.id"
                            >
                                {{
                                    serviceLabel(
                                        service,
                                    )
                                }}
                            </option>
                        </select>

                        <p
                            v-if="
                                itemForm.errors
                                    .repair_job_service_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors
                                    .repair_job_service_id
                            }}
                        </p>
                    </div>

                    <div
                        v-if="
                            itemForm.type === 'part'
                        "
                        class="md:col-span-2"
                    >
                        <label
                            for="repair_job_part"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Repair Part
                        </label>

                        <select
                            id="repair_job_part"
                            v-model.number="
                                itemForm.repair_job_part_id
                            "
                            :disabled="
                                editingItemId !== null
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gray-900 dark:text-white"
                            :class="
                                itemForm.errors
                                    .repair_job_part_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select repair part
                            </option>

                            <option
                                v-for="part in availableParts"
                                :key="part.id"
                                :value="part.id"
                            >
                                {{ partLabel(part) }}
                            </option>
                        </select>

                        <p
                            v-if="
                                itemForm.errors
                                    .repair_job_part_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                itemForm.errors
                                    .repair_job_part_id
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="invoice_item_name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Item Name
                        </label>

                        <input
                            id="invoice_item_name"
                            v-model="itemForm.name"
                            type="text"
                            maxlength="255"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                itemForm.errors.name
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_sku"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Code / SKU
                        </label>

                        <input
                            id="invoice_item_sku"
                            v-model="itemForm.sku"
                            type="text"
                            maxlength="255"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_unit"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit
                        </label>

                        <input
                            id="invoice_item_unit"
                            v-model="itemForm.unit"
                            type="text"
                            maxlength="50"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_quantity"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Quantity
                        </label>

                        <input
                            id="invoice_item_quantity"
                            v-model="itemForm.quantity"
                            type="number"
                            min="0.001"
                            step="0.001"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_price"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Unit Price
                        </label>

                        <input
                            id="invoice_item_price"
                            v-model="itemForm.unit_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_discount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Discount
                        </label>

                        <input
                            id="invoice_item_discount"
                            v-model="itemForm.discount"
                            type="number"
                            min="0"
                            :max="itemSubtotal"
                            step="0.01"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="invoice_item_tax"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Tax
                        </label>

                        <input
                            id="invoice_item_tax"
                            v-model="itemForm.tax"
                            type="number"
                            min="0"
                            step="0.01"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="invoice_item_description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description
                        </label>

                        <textarea
                            id="invoice_item_description"
                            v-model="
                                itemForm.description
                            "
                            rows="3"
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="invoice_item_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="invoice_item_notes"
                            v-model="itemForm.notes"
                            rows="3"
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        />
                    </div>
                </div>

                <div
                    class="flex flex-col gap-4 rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        class="flex flex-wrap gap-6 text-sm"
                    >
                        <p>
                            Subtotal:
                            <strong>
                                {{
                                    formatAmount(
                                        itemSubtotal,
                                    )
                                }}
                            </strong>
                        </p>

                        <p>
                            Total:
                            <strong>
                                {{
                                    formatAmount(
                                        itemTotal,
                                    )
                                }}
                            </strong>
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="
                            itemForm.processing
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            itemForm.processing
                                ? 'Saving...'
                                : editingItemId ===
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
                                Item
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Quantity
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Unit Price
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Discount
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Tax
                            </th>

                            <th
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Total
                            </th>

                            <th
                                v-if="
                                    invoice.is_editable &&
                                    canUpdate
                                "
                                class="px-4 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in invoiceItems"
                            :key="item.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-4 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ item.name }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ item.type_label }}

                                    <span v-if="item.sku">
                                        · {{ item.sku }}
                                    </span>
                                </div>

                                <p
                                    v-if="item.description"
                                    class="mt-2 max-w-md text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ item.description }}
                                </p>
                            </td>

                            <td
                                class="px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatQuantity(
                                        item.quantity,
                                    )
                                }}
                                {{ item.unit ?? '' }}
                            </td>

                            <td
                                class="px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        item.unit_price,
                                    )
                                }}
                            </td>

                            <td
                                class="px-4 py-4 text-right text-sm text-error-500"
                            >
                                -
                                {{
                                    formatAmount(
                                        item.discount,
                                    )
                                }}
                            </td>

                            <td
                                class="px-4 py-4 text-right text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    formatAmount(
                                        item.tax,
                                    )
                                }}
                            </td>

                            <td
                                class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        item.total,
                                    )
                                }}
                            </td>

                            <td
                                v-if="
                                    invoice.is_editable &&
                                    canUpdate
                                "
                                class="px-4 py-4"
                            >
                                <div
                                    class="flex justify-end gap-3"
                                >
                                    <button
                                        type="button"
                                        class="text-sm font-medium text-brand-500"
                                        @click="editItem(item)"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        :disabled="
                                            deletingItemId ===
                                            item.id
                                        "
                                        class="text-sm font-medium text-error-500 disabled:opacity-50"
                                        @click="
                                            deleteItem(item)
                                        "
                                    >
                                        {{
                                            deletingItemId ===
                                            item.id
                                                ? 'Removing...'
                                                : 'Remove'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                invoiceItems.length === 0
                            "
                        >
                            <td
                                :colspan="
                                    invoice.is_editable &&
                                    canUpdate
                                        ? 7
                                        : 6
                                "
                                class="px-4 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No invoice items have been
                                added.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="mt-6 ml-auto max-w-lg space-y-3 rounded-xl bg-gray-50 p-5 dark:bg-white/[0.03]"
            >
                <div
                    class="flex justify-between text-sm"
                >
                    <span>Item Subtotal</span>

                    <span>
                        {{
                            formatAmount(
                                invoiceTotals.subtotal,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between text-sm"
                >
                    <span>Item Discounts</span>

                    <span class="text-error-500">
                        -
                        {{
                            formatAmount(
                                itemDiscountTotal,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between text-sm"
                >
                    <span>Tax</span>

                    <span>
                        {{
                            formatAmount(
                                invoiceTotals.tax,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between text-sm"
                >
                    <span>Invoice Discount</span>

                    <span class="text-error-500">
                        -
                        {{
                            formatAmount(
                                invoiceForm.discount,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between border-t border-gray-200 pt-3 text-lg font-semibold dark:border-gray-800"
                >
                    <span>Total</span>

                    <span>
                        {{
                            formatAmount(
                                invoice.is_editable
                                    ? invoicePreviewTotal
                                    : invoiceTotals.total,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between text-sm text-success-600 dark:text-success-400"
                >
                    <span>Paid</span>

                    <span>
                        {{
                            formatAmount(
                                invoiceTotals.paid_amount,
                            )
                        }}
                    </span>
                </div>

                <div
                    class="flex justify-between text-base font-semibold text-warning-600 dark:text-warning-400"
                >
                    <span>Balance Due</span>

                    <span>
                        {{
                            formatAmount(
                                invoiceTotals.balance_due,
                            )
                        }}
                    </span>
                </div>
            </div>
        </div>

        <div
            id="payments"
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <h2
                class="text-lg font-medium text-gray-800 dark:text-white/90"
            >
                Payments
            </h2>

            <form
                v-if="
                    invoice.is_payable &&
                    canUpdate
                "
                class="mt-6 space-y-5 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                @submit.prevent="submitPayment"
            >
                <div
                    class="grid gap-5 md:grid-cols-2 xl:grid-cols-4"
                >
                    <div>
                        <label
                            for="payment_method"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Payment Method
                        </label>

                        <select
                            id="payment_method"
                            v-model="
                                paymentForm.payment_method
                            "
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option
                                v-for="method in paymentMethods"
                                :key="method.value"
                                :value="method.value"
                            >
                                {{ method.label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="payment_amount"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Amount
                        </label>

                        <input
                            id="payment_amount"
                            v-model="paymentForm.amount"
                            type="number"
                            min="0.01"
                            :max="
                                invoice.balance_due
                            "
                            step="0.01"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                paymentForm.errors.amount
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                    </div>

                    <div>
                        <label
                            for="payment_paid_at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Paid At
                        </label>

                        <input
                            id="payment_paid_at"
                            v-model="
                                paymentForm.paid_at
                            "
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div>
                        <label
                            for="payment_reference"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Reference
                        </label>

                        <input
                            id="payment_reference"
                            v-model="
                                paymentForm.transaction_reference
                            "
                            type="text"
                            maxlength="255"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>

                    <div class="md:col-span-2 xl:col-span-4">
                        <label
                            for="payment_notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="payment_notes"
                            v-model="paymentForm.notes"
                            rows="3"
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="
                            paymentForm.processing
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-success-500 px-5 text-sm font-medium text-white transition hover:bg-success-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            paymentForm.processing
                                ? 'Recording...'
                                : 'Record Payment'
                        }}
                    </button>
                </div>
            </form>

            <div class="mt-6 space-y-4">
                <div
                    v-for="payment in payments"
                    :key="payment.id"
                    class="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                >
                    <div
                        class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"
                    >
                        <div>
                            <div
                                class="flex flex-wrap items-center gap-3"
                            >
                                <p
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        payment.payment_number
                                    }}
                                </p>

                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        payment.status ===
                                        'completed'
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                            : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                                    "
                                >
                                    {{
                                        payment.status_label
                                    }}
                                </span>
                            </div>

                            <p
                                class="mt-2 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    payment.payment_method_label
                                }}
                                ·
                                {{ payment.paid_at ?? '—' }}
                            </p>

                            <p
                                v-if="
                                    payment.transaction_reference
                                "
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Reference:
                                {{
                                    payment.transaction_reference
                                }}
                            </p>

                            <p
                                v-if="payment.void_reason"
                                class="mt-2 text-sm text-error-500"
                            >
                                Void reason:
                                {{ payment.void_reason }}
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-4"
                        >
                            <p
                                class="text-lg font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{
                                    formatAmount(
                                        payment.amount,
                                    )
                                }}
                            </p>

                            <button
                                v-if="
                                    payment.is_voidable &&
                                    canUpdate
                                "
                                type="button"
                                class="text-sm font-medium text-error-500"
                                @click="
                                    showVoidPayment(
                                        payment,
                                    )
                                "
                            >
                                Void
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="
                            showingVoidPaymentId ===
                            payment.id
                        "
                        class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-800"
                    >
                        <textarea
                            v-model="
                                voidReasons[
                                    payment.id
                                ]
                            "
                            rows="3"
                            maxlength="5000"
                            placeholder="Reason for voiding this payment"
                            class="w-full resize-y rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        />

                        <div
                            class="mt-3 flex justify-end gap-3"
                        >
                            <button
                                type="button"
                                class="h-10 rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                @click="
                                    cancelVoidPayment
                                "
                            >
                                Cancel
                            </button>

                            <button
                                type="button"
                                :disabled="
                                    !voidReasons[
                                        payment.id
                                    ]?.trim() ||
                                    voidingPaymentId ===
                                        payment.id
                                "
                                class="h-10 rounded-lg bg-error-500 px-4 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50"
                                @click="
                                    voidPayment(
                                        payment,
                                    )
                                "
                            >
                                {{
                                    voidingPaymentId ===
                                    payment.id
                                        ? 'Voiding...'
                                        : 'Confirm Void'
                                }}
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="payments.length === 0"
                    class="rounded-xl border border-gray-200 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400"
                >
                    No payments have been recorded.
                </div>
            </div>
        </div>
    </div>
</template>