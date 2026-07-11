import type { PaginatedData } from '@/types/pagination'

export interface Permission {
    id: number
    name: string
    group: string
    roles_count: number
    created_at: string | null
}

export interface PermissionDetails {
    id: number
    name: string
}

export interface PermissionFormData {
    name: string
}

export interface PermissionFilters {
    search: string
    group: string
    per_page: number
}

export type PaginatedPermissions =
    PaginatedData<Permission>