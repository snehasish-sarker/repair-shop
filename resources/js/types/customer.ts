import type {
    PaginatedData,
} from './pagination'

export type CustomerStatus =
    | 'active'
    | 'inactive'

export interface CustomerStatusOption {
    label: string
    value: CustomerStatus
}

export interface CustomerListItem {
    id: number
    name: string
    phone: string | null
    email: string | null
    address: string | null
    status: CustomerStatus
    created_at: string | null
}

export interface CustomerDetail {
    id: number
    name: string
    phone: string | null
    email: string | null
    address: string | null
    notes: string | null
    status: CustomerStatus
}

export interface CustomerForm {
    name: string
    phone: string
    email: string
    address: string
    notes: string
    status: CustomerStatus
}

export interface CustomerFilters {
    search: string
    status: CustomerStatus | null
    per_page: number
}

export type PaginatedCustomers =
    PaginatedData<CustomerListItem>