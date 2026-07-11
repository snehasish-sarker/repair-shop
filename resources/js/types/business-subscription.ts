import type { PaginatedData } from '@/types/pagination'

export type BusinessSubscriptionStatus =
    | 'pending'
    | 'active'
    | 'expired'
    | 'cancelled'

export interface BusinessSubscriptionStatusOption {
    label: string
    value: BusinessSubscriptionStatus
}

export interface BusinessOption {
    id: number
    name: string
}

export interface SubscriptionPlanOption {
    id: number
    name: string
    price: string
    validity_days: number
    max_branches: number | null
    max_staff: number | null
    max_monthly_repairs: number | null
    max_inventory_items: number | null
}

export interface BusinessSubscription {
    id: number
    business_id: number
    business_name: string | null
    subscription_plan_id: number | null
    plan_name: string
    price: string
    validity_days: number
    starts_at: string | null
    ends_at: string | null
    status: BusinessSubscriptionStatus
    created_at: string | null
}

export interface BusinessSubscriptionDetails {
    id: number
    business_id: number
    subscription_plan_id: number | null
    plan_name: string
    price: string
    validity_days: number
    starts_at: string
    ends_at: string
    status: BusinessSubscriptionStatus
    notes: string | null
}

export interface BusinessSubscriptionFormData {
    business_id: number | ''
    subscription_plan_id: number | ''
    starts_at: string
    status: BusinessSubscriptionStatus
    notes: string
}

export interface BusinessSubscriptionFilters {
    search: string
    status: BusinessSubscriptionStatus | null
    per_page: number
}

export type PaginatedBusinessSubscriptions =
    PaginatedData<BusinessSubscription>