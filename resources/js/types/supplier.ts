import type {
    PaginatedData,
} from '@/types/pagination'

export type SupplierStatus =
    | 'active'
    | 'inactive'

export interface SupplierStatusOption {
    label: string
    value: SupplierStatus
}

export interface SupplierListItem {
    id: number
    name: string
    contact_person: string | null
    email: string | null
    phone: string | null
    alternate_phone: string | null
    full_address: string | null
    tax_number: string | null
    status: SupplierStatus
    created_at: string | null
}

export interface SupplierDetails {
    id: number
    name: string
    contact_person: string | null
    email: string | null
    phone: string | null
    alternate_phone: string | null
    address_line_1: string | null
    address_line_2: string | null
    city: string | null
    state: string | null
    postal_code: string | null
    country: string | null
    tax_number: string | null
    notes: string | null
    status: SupplierStatus
}

export interface SupplierForm {
    name: string
    contact_person: string
    email: string
    phone: string
    alternate_phone: string
    address_line_1: string
    address_line_2: string
    city: string
    state: string
    postal_code: string
    country: string
    tax_number: string
    notes: string
    status: SupplierStatus
}

export interface SupplierFilters {
    search: string
    status: SupplierStatus | null
    per_page: number
}

export interface SupplierIndexPageProps {
    suppliers: PaginatedData<SupplierListItem>
    statuses: SupplierStatusOption[]
    filters: SupplierFilters
}

export interface SupplierCreatePageProps {
    statuses: SupplierStatusOption[]
}

export interface SupplierEditPageProps {
    supplier: SupplierDetails
    statuses: SupplierStatusOption[]
}