export type ReportPreset =
    | 'today'
    | 'this_week'
    | 'this_month'
    | 'last_month'
    | 'this_year'
    | 'custom'

export interface ReportPresetOption {
    value: ReportPreset
    label: string
}

export interface ReportFilters {
    preset: ReportPreset
    date_from: string
    date_to: string
}

export interface ReportMethodBreakdown {
    method: string
    label: string
    count: number
    amount: string
}

export interface ReportExpenseCategoryBreakdown {
    category_id: number
    category_name: string
    count: number
    amount: string
}

export interface ReportStatusBreakdown {
    status: string
    label: string
    count: number
}

export interface ReportSalesSummary {
    invoice_count: number
    billable_invoice_count: number
    draft_count: number
    issued_count: number
    partially_paid_count: number
    paid_count: number
    voided_count: number
    billed_amount: string
}

export interface ReportPaymentSummary {
    payment_count: number
    collected_amount: string
    by_method: ReportMethodBreakdown[]
}

export interface ReportExpenseSummary {
    expense_count: number
    expense_amount: string
    by_method: ReportMethodBreakdown[]
    by_category: ReportExpenseCategoryBreakdown[]
}

export interface ReportProfitSummary {
    revenue: string
    expenses: string
    net_profit: string
    is_profit: boolean
}

export interface ReportRepairJobSummary {
    job_count: number
    completed_count: number
    delivered_count: number
    final_cost_total: string
    by_status: ReportStatusBreakdown[]
}

export interface ReportInventorySummary {
    movement_count: number
    item_count: number
    quantity_on_hand: string
    stock_cost_value: string
}

export interface ReportCashRegisterSummary {
    session_count: number
    open_count: number
    closed_count: number
    cash_in_total: string
    cash_out_total: string
    closing_variance_total: string
}

export interface ReportDailyTrendItem {
    date: string
    collected: string
    expenses: string
    net: string
}

export interface ReportPageProps {
    filters: ReportFilters
    presets: ReportPresetOption[]
    salesSummary: ReportSalesSummary
    paymentSummary: ReportPaymentSummary
    expenseSummary: ReportExpenseSummary
    profitSummary: ReportProfitSummary
    repairJobSummary: ReportRepairJobSummary
    inventorySummary: ReportInventorySummary
    cashRegisterSummary: ReportCashRegisterSummary
    dailyTrend: ReportDailyTrendItem[]
}