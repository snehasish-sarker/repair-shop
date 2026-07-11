import type { PaginatedData } from '@/types/pagination'

export type BusinessStatus = 'active' | 'inactive'

export interface StatusOption {
    label: string
    value: BusinessStatus
}

export interface Business {
    id: number
    name: string
    slug: string
    email: string | null
    phone: string | null
    status: BusinessStatus
    created_at: string | null
}

export interface BusinessDetails {
    id: number
    name: string
    slug: string
    email: string | null
    phone: string | null
    address: string | null
    status: BusinessStatus
    logo: string | null
    logo_url: string | null
}

export interface BusinessFormData {
    name: string
    slug: string
    email: string
    phone: string
    address: string
    status: BusinessStatus
    logo: File | null
}

export type PaginatedBusinesses = PaginatedData<Business>

export interface BusinessFilters {
    search: string
    status: BusinessStatus | null
    per_page: number
}