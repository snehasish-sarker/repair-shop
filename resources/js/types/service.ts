import type {
    PaginatedData,
} from './pagination'

export type ServiceStatus =
    | 'active'
    | 'inactive'

export interface ServiceListItem {
    id: number
    name: string
    code: string | null
    description: string | null
    default_price: string
    estimated_duration_minutes: number | null
    formatted_duration: string | null
    status: ServiceStatus
    created_at: string | null
}

export interface ServiceDetail {
    id: number
    name: string
    code: string | null
    description: string | null
    default_price: string
    estimated_duration_minutes: number | null
    status: ServiceStatus
}

export interface ServiceForm {
    name: string
    code: string
    description: string
    default_price: string
    estimated_duration_minutes: number | null
    status: ServiceStatus
}

export interface ServiceFilters {
    search: string
    status: ServiceStatus | null
    per_page: number
}

export interface ServiceIndexPageProps {
    services: PaginatedServices
    filters: ServiceFilters
}

export type PaginatedServices =
    PaginatedData<ServiceListItem>