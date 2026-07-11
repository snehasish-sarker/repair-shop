import type { PaginatedData } from '@/types/pagination'

export type BusinessOwnerStatus =
    | 'active'
    | 'inactive'
    | 'suspended'

export interface BusinessOwnerBusiness {
    id: number
    name: string
    status: string
}

export interface BusinessOwner {
    id: number
    business_id?: number | null
    name: string
    email: string
    phone: string | null
    status: BusinessOwnerStatus
    created_at?: string | null
    business?: BusinessOwnerBusiness | null
}

export interface BusinessOwnerBusinessOption {
    id: number
    name: string
    status: string
}

export interface BusinessOwnerFilters {
    search: string
    status: BusinessOwnerStatus | ''
    per_page: number
}

export interface BusinessOwnerFormData {
    business_id: number | null
    name: string
    email: string
    phone: string
    password: string
    password_confirmation: string
    status: BusinessOwnerStatus
}

export type PaginatedBusinessOwners =
    PaginatedData<BusinessOwner>