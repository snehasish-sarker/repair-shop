import type {
    BusinessPageProps,
} from '@/types/business-auth'

import type {
    PaginatedData,
} from '@/types/pagination'

export type InvoiceStatus =
    | 'draft'
    | 'issued'
    | 'partially_paid'
    | 'paid'
    | 'void'

export type InvoiceItemType =
    | 'service'
    | 'part'
    | 'custom'

export type InvoicePaymentStatus =
    | 'completed'
    | 'voided'

export type InvoicePaymentMethod =
    | 'cash'
    | 'card'
    | 'bank_transfer'
    | 'mobile_banking'
    | 'cheque'
    | 'other'

export interface InvoiceOption<
    TValue extends string = string,
> {
    label: string
    value: TValue
}

export type InvoiceStatusOption =
    InvoiceOption<InvoiceStatus>

export type InvoiceItemTypeOption =
    InvoiceOption<InvoiceItemType>

export type InvoicePaymentMethodOption =
    InvoiceOption<InvoicePaymentMethod>

export interface InvoiceUser {
    id: number
    name: string
    email: string
}

export interface InvoiceCustomerOption {
    id: number
    name: string
    phone: string | null
    email: string | null
    address: string | null
}

export interface InvoiceRepairJobDevice {
    id: number
    display_name: string
    serial_number: string | null
    imei: string | null
}

export interface InvoiceRepairJobOption {
    id: number
    customer_id: number
    job_number: string
    status: string
    status_label: string
    customer_name: string | null
    device: InvoiceRepairJobDevice | null
}

export interface InvoiceRepairJobSummary {
    id: number
    job_number: string
    status: string
}

export interface InvoiceCustomerSummary {
    id: number | null
    name: string
    phone: string | null
    email: string | null
}

export interface InvoiceListItem {
    id: number
    invoice_number: string
    repair_job: InvoiceRepairJobSummary | null
    customer: InvoiceCustomerSummary
    status: InvoiceStatus
    status_label: string
    currency: string
    invoice_date: string | null
    due_date: string | null
    subtotal: string
    discount: string
    tax: string
    total: string
    paid_amount: string
    balance_due: string
    is_overdue: boolean
    is_editable: boolean
    is_payable: boolean
    created_by: InvoiceUser | null
    created_at: string | null
}

export interface InvoiceDetails {
    id: number
    repair_job_id: number | null
    customer_id: number | null
    invoice_number: string
    status: InvoiceStatus
    status_label: string
    currency: string
    customer_name: string
    customer_phone: string | null
    customer_email: string | null
    customer_address: string | null
    invoice_date: string
    due_date: string | null
    issued_at: string | null
    paid_at: string | null
    voided_at: string | null
    subtotal: string
    discount: string
    tax: string
    total: string
    paid_amount: string
    balance_due: string
    notes: string | null
    terms: string | null
    is_editable: boolean
    is_issuable: boolean
    is_payable: boolean
    is_voidable: boolean
    is_overdue: boolean
    repair_job: InvoiceRepairJobSummary | null
    creator: InvoiceUser | null
    created_at: string | null
}

export interface InvoiceItemLine {
    id: number
    repair_job_service_id: number | null
    repair_job_part_id: number | null
    type: InvoiceItemType
    type_label: string
    name: string
    description: string | null
    sku: string | null
    unit: string | null
    quantity: string
    unit_price: string
    subtotal: string
    discount: string
    tax: string
    total: string
    sort_order: number
    notes: string | null
}

export interface InvoiceTotals {
    subtotal: string
    discount: string
    tax: string
    total: string
    paid_amount: string
    balance_due: string
}

export interface InvoicePaymentLine {
    id: number
    payment_number: string
    status: InvoicePaymentStatus
    status_label: string
    payment_method: InvoicePaymentMethod
    payment_method_label: string
    currency: string
    amount: string
    transaction_reference: string | null
    paid_at: string | null
    voided_at: string | null
    void_reason: string | null
    notes: string | null
    is_voidable: boolean
    receiver: InvoiceUser | null
    voider: InvoiceUser | null
}

export interface InvoiceRepairJobServiceOption {
    id: number
    service_id: number | null
    name: string
    code: string | null
    description: string | null
    quantity: string
    unit_price: string
    subtotal: string
    discount: string
    total: string
    notes: string | null
}

export interface InvoiceRepairJobPartOption {
    id: number
    inventory_item_id: number | null
    name: string
    sku: string | null
    description: string | null
    unit: string | null
    quantity: string
    unit_price: string
    subtotal: string
    discount: string
    total: string
    notes: string | null
}

export interface InvoiceForm {
    customer_id: number | null
    repair_job_id: number | null
    invoice_date: string
    due_date: string
    discount: string
    notes: string
    terms: string
}

export type InvoiceCreateForm =
    InvoiceForm

export type InvoiceEditForm =
    InvoiceForm

export interface InvoiceItemForm {
    type: InvoiceItemType
    repair_job_service_id: number | null
    repair_job_part_id: number | null
    name: string
    description: string
    sku: string
    unit: string
    quantity: string
    unit_price: string
    discount: string
    tax: string
    notes: string
}

export interface InvoicePaymentForm {
    payment_method: InvoicePaymentMethod
    amount: string
    transaction_reference: string
    paid_at: string
    notes: string
}

export interface InvoicePaymentVoidForm {
    void_reason: string
}

export interface InvoiceFilters {
    search: string
    status: InvoiceStatus | null
    customer_id: number | null
    repair_job_id: number | null
    date_from: string | null
    date_to: string | null
    per_page: number
}

export interface InvoiceCreateDefaults {
    customer_id: number | null
    repair_job_id: number | null
    invoice_date: string
    due_date: string | null
    discount: string
    notes: string | null
    terms: string | null
}

export interface InvoiceIndexPageProps
    extends BusinessPageProps {
    invoices: PaginatedData<InvoiceListItem>
    customers: InvoiceCustomerOption[]
    repairJobs: InvoiceRepairJobOption[]
    statuses: InvoiceStatusOption[]
    filters: InvoiceFilters
}

export interface InvoiceCreatePageProps
    extends BusinessPageProps {
    customers: InvoiceCustomerOption[]
    repairJobs: InvoiceRepairJobOption[]
    defaults: InvoiceCreateDefaults
}

export interface InvoiceEditPageProps
    extends BusinessPageProps {
    invoice: InvoiceDetails
    customers: InvoiceCustomerOption[]
    repairJobs: InvoiceRepairJobOption[]
    invoiceItems: InvoiceItemLine[]
    invoiceTotals: InvoiceTotals
    payments: InvoicePaymentLine[]
    itemTypes: InvoiceItemTypeOption[]
    paymentMethods: InvoicePaymentMethodOption[]
    repairJobServices:
        InvoiceRepairJobServiceOption[]
    repairJobParts:
        InvoiceRepairJobPartOption[]
}