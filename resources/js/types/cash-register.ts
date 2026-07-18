import type {
    PaginatedData,
} from '@/types/pagination'

export type CashRegisterSessionStatus =
    | 'open'
    | 'closed'

export type CashRegisterTransactionStatus =
    | 'recorded'
    | 'voided'

export type CashRegisterTransactionDirection =
    | 'cash_in'
    | 'cash_out'

export type CashRegisterTransactionSource =
    | 'manual'
    | 'invoice_payment'
    | 'expense'

export interface CashRegisterOption<
    TValue extends string,
> {
    value: TValue
    label: string
}

export type CashRegisterTransactionStatusOption =
    CashRegisterOption<
        CashRegisterTransactionStatus
    >

export type CashRegisterTransactionDirectionOption =
    CashRegisterOption<
        CashRegisterTransactionDirection
    >

export type CashRegisterTransactionSourceOption =
    CashRegisterOption<
        CashRegisterTransactionSource
    >

export interface CashRegisterUserSummary {
    id: number
    name: string
    email?: string | null
}

export interface CashRegisterSession {
    id: number
    session_number: string
    status: CashRegisterSessionStatus
    status_label: string
    currency: string
    opening_balance: string
    cash_in_total: string
    cash_out_total: string
    expected_closing_balance: string
    actual_closing_balance: string | null
    closing_variance: string | null
    opened_at: string
    closed_at: string | null
    opening_notes: string | null
    closing_notes: string | null
    is_open: boolean
    is_closed: boolean
    can_receive_transactions: boolean
    can_close: boolean
    transactions_count: number
    opener: CashRegisterUserSummary | null
    closer: CashRegisterUserSummary | null
    created_at: string
    updated_at: string
}

export interface CashRegisterInvoicePaymentReference {
    id: number
    invoice_id: number
    payment_number: string
}

export interface CashRegisterExpenseReference {
    id: number
    expense_number: string
}

export interface CashRegisterTransaction {
    id: number
    cash_register_session_id: number
    invoice_payment_id: number | null
    expense_id: number | null
    transaction_number: string
    status: CashRegisterTransactionStatus
    status_label: string
    direction: CashRegisterTransactionDirection
    direction_label: string
    source: CashRegisterTransactionSource
    source_label: string
    currency: string
    amount: string
    occurred_at: string
    description: string
    reference: string | null
    notes: string | null
    voided_at: string | null
    void_reason: string | null
    is_recorded: boolean
    is_voided: boolean
    is_manual: boolean
    is_cash_in: boolean
    is_cash_out: boolean
    is_voidable: boolean
    creator: CashRegisterUserSummary | null
    voider: CashRegisterUserSummary | null
    invoice_payment:
        | CashRegisterInvoicePaymentReference
        | null
    expense: CashRegisterExpenseReference | null
    created_at: string
    updated_at: string
}

export interface CashRegisterTransactionSummary {
    recorded_count: number
    cash_in_total: string
    cash_out_total: string
    voided_count: number
}

export interface CashRegisterFilters {
    search: string
    status: CashRegisterTransactionStatus | ''
    direction: CashRegisterTransactionDirection | ''
    source: CashRegisterTransactionSource | ''
    date_from: string
    date_to: string
    per_page: number
}

export interface CashRegisterOpenSessionForm {
    opening_balance: string
    opened_at: string
    opening_notes: string
}

export interface CashRegisterTransactionForm {
    direction: CashRegisterTransactionDirection
    amount: string
    occurred_at: string
    description: string
    reference: string
    notes: string
}

export interface CashRegisterCloseSessionForm {
    actual_closing_balance: string
    closed_at: string
    closing_notes: string
}

export interface CashRegisterDefaults {
    openSession: CashRegisterOpenSessionForm
    transaction: CashRegisterTransactionForm
    closeSession: CashRegisterCloseSessionForm
}

export interface CashRegisterPageProps {
    openSession: CashRegisterSession | null
    transactions:
        PaginatedData<CashRegisterTransaction>
    transactionSummary:
        CashRegisterTransactionSummary
    recentSessions: CashRegisterSession[]
    transactionStatuses:
        CashRegisterTransactionStatusOption[]
    directions:
        CashRegisterTransactionDirectionOption[]
    sources:
        CashRegisterTransactionSourceOption[]
    filters: CashRegisterFilters
    defaults: CashRegisterDefaults
}