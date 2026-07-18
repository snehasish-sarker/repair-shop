import type {
    BusinessCurrency,
    BusinessStatus,
} from '@/types/business'

import type {
    BusinessSubscriptionStatus,
} from '@/types/business-subscription'

import type {
    BusinessUserType,
} from '@/types/business-auth'

export interface DashboardBusiness {
    id: number
    name: string
    slug: string
    email: string | null
    phone: string | null
    address: string | null
    currency: BusinessCurrency
    status: BusinessStatus
}

export interface DashboardUser {
    id: number
    name: string
    email: string
    user_type: BusinessUserType
    is_owner: boolean
}

export interface DashboardSubscriptionLimits {
    branches: number | null
    staff: number | null
    monthly_repairs: number | null
    inventory_items: number | null
}

export interface DashboardSubscription {
    id: number
    plan_name: string
    price: string
    status: BusinessSubscriptionStatus
    starts_at: string | null
    ends_at: string | null
    days_remaining: number | null
    limits: DashboardSubscriptionLimits
    features: Record<string, boolean>
}

export interface DashboardUsageItem {
    used: number
    limit: number | null
}

export interface DashboardUsage {
    staff: DashboardUsageItem
}