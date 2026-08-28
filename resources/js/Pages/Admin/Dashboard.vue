<script setup lang="ts">
import {
    Head,
    Link,
} from '@inertiajs/vue3'
import {
    computed,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    AdminDashboardPageProps,
} from '@/types/admin-dashboard'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<AdminDashboardPageProps>()

const totalSubscriptions = computed<number>(() => {
    return props.subscriptionStatuses.reduce(
        (total, item) => total + item.count,
        0,
    )
})

const maximumMonthlySignups = computed<number>(() => {
    const maximum = Math.max(
        0,
        ...props.monthlyBusinessSignups.map((item) => item.count),
    )

    return maximum > 0 ? maximum : 1
})

const maximumPlanCount = computed<number>(() => {
    const maximum = Math.max(
        0,
        ...props.planDistribution.map((item) => item.count),
    )

    return maximum > 0 ? maximum : 1
})

const subscriptionStatusPercentage = (count: number): string => {
    if (totalSubscriptions.value <= 0) {
        return '0%'
    }

    const percentage = (count / totalSubscriptions.value) * 100

    return `${Math.min(100, percentage).toFixed(1)}%`
}

const monthlySignupBarWidth = (count: number): string => {
    if (count <= 0) {
        return '0%'
    }

    return `${(count / maximumMonthlySignups.value) * 100}%`
}

const planBarWidth = (count: number): string => {
    if (count <= 0) {
        return '0%'
    }

    return `${(count / maximumPlanCount.value) * 100}%`
}

const subscriptionStatusClass = (status: string): string => {
    const classes: Record<string, string> = {
        pending:
            'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',

        active:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        expired:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',

        cancelled:
            'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
    }

    return classes[status]
        ?? 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'
}

const businessStatusClass = (status: string): string => {
    return status === 'active'
        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
        : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'
}

const daysRemainingClass = (daysRemaining: number): string => {
    if (daysRemaining <= 3) {
        return 'text-error-600 dark:text-error-400'
    }

    if (daysRemaining <= 7) {
        return 'text-warning-600 dark:text-warning-400'
    }

    return 'text-gray-600 dark:text-gray-300'
}
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Admin Dashboard
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Welcome back, {{ admin.name }}. Here's how the platform is doing.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <Link
                href="/admin/businesses"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Total Businesses
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ overview.total_businesses_count }}
                </p>

                <p class="mt-2 text-xs text-brand-500">
                    {{ overview.active_businesses_count }} active
                </p>
            </Link>

            <Link
                href="/admin/business-subscriptions?status=active"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Active Subscriptions
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-success-600 dark:text-success-400"
                >
                    {{ overview.active_subscriptions_count }}
                </p>

                <p class="mt-2 text-xs text-brand-500">
                    View subscriptions
                </p>
            </Link>

            <Link
                href="/admin/business-subscriptions?status=pending"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Pending Subscriptions
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-warning-600 dark:text-warning-400"
                >
                    {{ overview.pending_subscriptions_count }}
                </p>

                <p class="mt-2 text-xs text-brand-500">
                    View subscriptions
                </p>
            </Link>

            <Link
                href="/admin/business-subscriptions?status=active"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Expiring Within 14 Days
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-error-600 dark:text-error-400"
                >
                    {{ overview.expiring_soon_count }}
                </p>

                <p class="mt-2 text-xs text-brand-500">
                    Review renewals
                </p>
            </Link>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Est. Monthly Revenue
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ estimatedMonthlyRevenue }}
                </p>

                <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">
                    Normalized to 30 days, active plans only
                </p>
            </div>

            <Link
                href="/admin/business-owners"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-sm dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Platform Admins
                </p>

                <p
                    class="mt-2 text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    {{ overview.total_admins_count }}
                </p>

                <p class="mt-2 text-xs text-brand-500">
                    View business owners
                </p>
            </Link>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Subscription Statuses
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Distribution across all businesses.
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300"
                    >
                        {{ totalSubscriptions }}
                    </span>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="item in subscriptionStatuses"
                        :key="item.status"
                    >
                        <div
                            class="mb-1.5 flex items-center justify-between gap-4"
                        >
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-medium"
                                :class="subscriptionStatusClass(item.status)"
                            >
                                {{ item.label }}
                            </span>

                            <span
                                class="text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ item.count }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-brand-500"
                                :style="{
                                    width: subscriptionStatusPercentage(item.count),
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-5">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        New Businesses
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Sign-ups over the last six months.
                    </p>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="item in monthlyBusinessSignups"
                        :key="item.month"
                    >
                        <div
                            class="mb-1.5 flex items-center justify-between gap-4"
                        >
                            <span
                                class="text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ item.label }}
                            </span>

                            <span
                                class="text-sm font-semibold text-gray-800 dark:text-white/90"
                            >
                                {{ item.count }}
                            </span>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                        >
                            <div
                                class="h-full rounded-full bg-brand-500"
                                :style="{
                                    width: monthlySignupBarWidth(item.count),
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Recent Businesses
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Latest businesses onboarded to the platform.
                        </p>
                    </div>

                    <Link
                        href="/admin/businesses"
                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                    >
                        View all
                    </Link>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <Link
                        v-for="business in recentBusinesses"
                        :key="business.id"
                        :href="`/admin/businesses/${business.id}/edit`"
                        class="flex items-center justify-between gap-4 p-5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ business.name }}
                                </p>

                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-medium capitalize"
                                    :class="businessStatusClass(business.status)"
                                >
                                    {{ business.status }}
                                </span>
                            </div>

                            <p
                                class="mt-1 truncate text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{ business.email ?? business.slug }}
                            </p>
                        </div>

                        <p
                            class="shrink-0 text-xs text-gray-400 dark:text-gray-500"
                        >
                            {{ business.created_at ?? 'N/A' }}
                        </p>
                    </Link>

                    <div
                        v-if="recentBusinesses.length === 0"
                        class="p-10 text-center"
                    >
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            No businesses have been onboarded yet.
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="flex items-center justify-between border-b border-gray-200 p-5 dark:border-gray-800 sm:p-6"
                >
                    <div>
                        <h2
                            class="text-lg font-semibold text-gray-800 dark:text-white/90"
                        >
                            Expiring Soon
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Active subscriptions ending soonest.
                        </p>
                    </div>

                    <Link
                        href="/admin/business-subscriptions?status=active"
                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                    >
                        View all
                    </Link>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    <Link
                        v-for="subscription in expiringSubscriptions"
                        :key="subscription.id"
                        :href="`/admin/business-subscriptions/${subscription.id}/edit`"
                        class="flex items-center justify-between gap-4 p-5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                    >
                        <div class="min-w-0">
                            <p
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ subscription.business_name ?? 'Unknown business' }}
                            </p>

                            <p
                                class="mt-1 truncate text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{ subscription.plan_name }}
                                <span class="mx-1">•</span>
                                Ends {{ subscription.ends_at ?? 'N/A' }}
                            </p>
                        </div>

                        <p
                            class="shrink-0 text-sm font-semibold"
                            :class="daysRemainingClass(subscription.days_remaining)"
                        >
                            {{ subscription.days_remaining }}d left
                        </p>
                    </Link>

                    <div
                        v-if="expiringSubscriptions.length === 0"
                        class="p-10 text-center"
                    >
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            No active subscriptions are expiring soon.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
        >
            <div class="mb-5">
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Plan Distribution
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Active subscriptions grouped by plan.
                </p>
            </div>

            <div
                v-if="planDistribution.length"
                class="space-y-4"
            >
                <div
                    v-for="item in planDistribution"
                    :key="item.plan_name"
                >
                    <div class="mb-1.5 flex items-center justify-between gap-4">
                        <span
                            class="text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            {{ item.plan_name }}
                        </span>

                        <span
                            class="text-sm font-semibold text-gray-800 dark:text-white/90"
                        >
                            {{ item.count }}
                        </span>
                    </div>

                    <div
                        class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"
                    >
                        <div
                            class="h-full rounded-full bg-brand-500"
                            :style="{ width: planBarWidth(item.count) }"
                        />
                    </div>
                </div>
            </div>

            <p
                v-else
                class="text-sm text-gray-500 dark:text-gray-400"
            >
                No active subscriptions yet.
            </p>
        </div>
    </div>
</template>
