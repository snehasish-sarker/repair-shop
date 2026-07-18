import type { PaginatedData } from '@/types/pagination'

export interface BusinessStaffRole {
    id: number
    name: string
}

export interface BusinessStaffMember {
    id: number
    name: string
    email: string
    phone: string | null
    status: boolean
    role: BusinessStaffRole | null
    created_at: string | null
}

export interface BusinessStaffDetails {
    id: number
    name: string
    email: string
    phone: string | null
    status: boolean
    role_id: number | null
}

export interface BusinessStaffFormData {
    name: string
    email: string
    phone: string
    password: string
    password_confirmation: string
    status: boolean
    role_id: number | null
}

export interface BusinessStaffFilters {
    search: string
    status: 'active' | 'inactive' | null
    role_id: number | null
    per_page: number
}

export type PaginatedBusinessStaff =
    PaginatedData<BusinessStaffMember>