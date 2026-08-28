export interface AdminDashboardAdmin {
    id: number
    name: string
    email: string
}

export interface AdminDashboardOverview {
    total_businesses_count: number
    active_businesses_count: number
    total_admins_count: number
    active_subscriptions_count: number
    pending_subscriptions_count: number
    expiring_soon_count: number
}

export interface AdminDashboardSubscriptionStatus {
    status: string
    label: string
    count: number
}

export interface AdminDashboardMonthlySignup {
    month: string
    label: string
    count: number
}

export interface AdminDashboardRecentBusiness {
    id: number
    name: string
    slug: string
    email: string | null
    status: string
    created_at: string | null
}

export interface AdminDashboardExpiringSubscription {
    id: number
    business_id: number
    business_name: string | null
    plan_name: string
    ends_at: string | null
    days_remaining: number
}

export interface AdminDashboardPlanDistributionItem {
    plan_name: string
    count: number
}

export interface AdminDashboardPageProps {
    admin: AdminDashboardAdmin
    overview: AdminDashboardOverview
    estimatedMonthlyRevenue: string
    subscriptionStatuses: AdminDashboardSubscriptionStatus[]
    monthlyBusinessSignups: AdminDashboardMonthlySignup[]
    recentBusinesses: AdminDashboardRecentBusiness[]
    expiringSubscriptions: AdminDashboardExpiringSubscription[]
    planDistribution: AdminDashboardPlanDistributionItem[]
}
