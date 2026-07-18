import type {
    BusinessPageProps,
} from '@/types/business-auth'

import type {
    PaginatedData,
} from '@/types/pagination'

export type ExpenseCategoryStatus =
    | 'active'
    | 'inactive'

export type ExpenseStatus =
    | 'recorded'
    | 'voided'

export type ExpensePaymentMethod =
    | 'cash'
    | 'card'
    | 'bank_transfer'
    | 'mobile_banking'
    | 'cheque'
    | 'other'

export interface ExpenseOption<
    TValue extends string = string,
> {
    value: TValue
    label: string
}

export type ExpenseCategoryStatusOption =
    ExpenseOption<ExpenseCategoryStatus>

export type ExpenseStatusOption =
    ExpenseOption<ExpenseStatus>

export type ExpensePaymentMethodOption =
    ExpenseOption<ExpensePaymentMethod>

export interface ExpenseUser {
    id: number
    name: string
    email: string
}

export interface ExpenseCategoryOption {
    id: number
    name: string
    status: ExpenseCategoryStatus
    status_label: string
}

export interface ExpenseSupplierOption {
    id: number
    name: string
}

export interface ExpenseCategoryListItem {
    id: number
    name: string
    status: ExpenseCategoryStatus
    status_label: string
    description: string | null
    expenses_count: number
    created_at: string | null
    updated_at: string | null
}

export interface ExpenseCategoryDetails {
    id: number
    name: string
    status: ExpenseCategoryStatus
    status_label: string
    description: string | null
    expenses_count: number
    created_at: string | null
    updated_at: string | null
}

export interface ExpenseCategoryForm {
    name: string
    status: ExpenseCategoryStatus
    description: string
}

export interface ExpenseCategoryFilters {
    search: string
    status: ExpenseCategoryStatus | null
    per_page: number
}

export interface ExpenseListItem {
    id: number
    expense_category_id: number
    supplier_id: number | null
    expense_number: string
    status: ExpenseStatus
    status_label: string
    currency: string
    amount: string
    expense_date: string
    category_name: string
    supplier_name: string | null
    payee_name: string | null
    payment_method: ExpensePaymentMethod
    payment_method_label: string
    transaction_reference: string | null
    description: string
    notes: string | null
    receipt_url: string | null
    receipt_original_name: string | null
    has_receipt: boolean
    voided_at: string | null
    void_reason: string | null
    is_editable: boolean
    is_voidable: boolean
    creator: ExpenseUser | null
    voider: ExpenseUser | null
    created_at: string | null
    updated_at: string | null
}

export type ExpenseDetails =
    ExpenseListItem

export interface ExpenseSummary {
    recorded_count: number
    recorded_total: string
    voided_count: number
    voided_total: string
}

export interface ExpenseForm {
    expense_category_id: number | null
    supplier_id: number | null
    amount: string
    expense_date: string
    payee_name: string
    payment_method: ExpensePaymentMethod
    transaction_reference: string
    description: string
    notes: string
    receipt: File | null
    remove_receipt: boolean
}

export interface ExpenseDefaults {
    expense_category_id: number | null
    supplier_id: number | null
    amount: string
    expense_date: string
    payee_name: string
    payment_method: ExpensePaymentMethod
    transaction_reference: string
    description: string
    notes: string
}

export interface ExpenseFilters {
    search: string
    status: ExpenseStatus | null
    expense_category_id: number | null
    supplier_id: number | null
    payment_method: ExpensePaymentMethod | null
    date_from: string | null
    date_to: string | null
    per_page: number
}

export interface ExpenseVoidForm {
    void_reason: string
}

export interface ExpenseCategoryIndexPageProps
    extends BusinessPageProps {
    categories:
        PaginatedData<ExpenseCategoryListItem>

    statuses:
        ExpenseCategoryStatusOption[]

    filters:
        ExpenseCategoryFilters
}

export interface ExpenseCategoryCreatePageProps
    extends BusinessPageProps {
    statuses:
        ExpenseCategoryStatusOption[]

    defaults:
        ExpenseCategoryForm
}

export interface ExpenseCategoryEditPageProps
    extends BusinessPageProps {
    category:
        ExpenseCategoryDetails

    statuses:
        ExpenseCategoryStatusOption[]
}

export interface ExpenseIndexPageProps
    extends BusinessPageProps {
    expenses:
        PaginatedData<ExpenseListItem>

    summary:
        ExpenseSummary

    categories:
        ExpenseCategoryOption[]

    suppliers:
        ExpenseSupplierOption[]

    statuses:
        ExpenseStatusOption[]

    paymentMethods:
        ExpensePaymentMethodOption[]

    filters:
        ExpenseFilters
}

export interface ExpenseCreatePageProps
    extends BusinessPageProps {
    categories:
        ExpenseCategoryOption[]

    suppliers:
        ExpenseSupplierOption[]

    paymentMethods:
        ExpensePaymentMethodOption[]

    defaults:
        ExpenseDefaults
}

export interface ExpenseEditPageProps
    extends BusinessPageProps {
    expense:
        ExpenseDetails

    categories:
        ExpenseCategoryOption[]

    suppliers:
        ExpenseSupplierOption[]

    paymentMethods:
        ExpensePaymentMethodOption[]
}