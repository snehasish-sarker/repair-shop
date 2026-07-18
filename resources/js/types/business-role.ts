import type { PaginatedData } from '@/types/pagination'

export interface BusinessRole {
    id: number
    name: string
    permissions_count: number
    created_at: string | null
}

export interface BusinessRoleDetails {
    id: number
    name: string
    permission_ids: number[]
}

export interface BusinessPermissionOption {
    id: number
    name: string
    label: string
}

export interface BusinessPermissionGroup {
    group: string
    label: string
    permissions: BusinessPermissionOption[]
}

export interface BusinessRoleFormData {
    name: string
    permissions: number[]
}

export interface BusinessRoleFilters {
    search: string
    per_page: number
}

export type PaginatedBusinessRoles =
    PaginatedData<BusinessRole>

