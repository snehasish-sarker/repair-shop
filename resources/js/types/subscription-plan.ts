import type { PaginatedData } from '@/types/pagination'

export type SubscriptionPlanStatus =
    | 'active'
    | 'inactive'

export type SubscriptionPlanFeatureKey =
    | 'inventory'
    | 'suppliers'
    | 'purchases'
    | 'warranties'
    | 'advanced_reports'
    | 'sms_notifications'
    | 'custom_branding'
    | 'data_export'
    | 'api_access'
    | 'priority_support'

export type SubscriptionPlanFeatures = Record<
    SubscriptionPlanFeatureKey,
    boolean
>

export interface SubscriptionPlanStatusOption {
    label: string
    value: SubscriptionPlanStatus
}

export interface SubscriptionPlanFeatureOption {
    key: SubscriptionPlanFeatureKey
    label: string
}

export interface SubscriptionPlan {
    id: number
    name: string
    slug: string
    price: number
    validity_days: number
    max_branches: number | null
    max_staff: number | null
    max_monthly_repairs: number | null
    max_inventory_items: number | null
    status: SubscriptionPlanStatus
    sort_order: number
    created_at: string | null
}

export interface SubscriptionPlanDetails {
    id: number
    name: string
    slug: string
    description: string | null
    price: number
    validity_days: number
    max_branches: number | null
    max_staff: number | null
    max_monthly_repairs: number | null
    max_inventory_items: number | null
    features: SubscriptionPlanFeatures
    status: SubscriptionPlanStatus
    sort_order: number
}

export interface SubscriptionPlanFormData {
    name: string
    slug: string
    description: string
    price: number | null
    validity_days: number | null
    max_branches: number | null
    max_staff: number | null
    max_monthly_repairs: number | null
    max_inventory_items: number | null
    features: SubscriptionPlanFeatures
    status: SubscriptionPlanStatus
    sort_order: number
}

export interface SubscriptionPlanFilters {
    search: string
    status: SubscriptionPlanStatus | ''
    per_page: number
}

export type PaginatedSubscriptionPlans =
    PaginatedData<SubscriptionPlan>