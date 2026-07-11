<script setup lang="ts">
import {
    Head,
    Link,
    router,
} from '@inertiajs/vue3'
import {
    onBeforeUnmount,
    reactive,
    ref,
    watch,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    PaginatedSubscriptionPlans,
    SubscriptionPlan,
    SubscriptionPlanFilters,
    SubscriptionPlanStatus,
} from '@/types/subscription-plan'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    subscriptionPlans: PaginatedSubscriptionPlans
    filters: SubscriptionPlanFilters
}>()

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

let filterTimeout: ReturnType<typeof setTimeout> | null = null

const loadSubscriptionPlans = (): void => {
    router.get(
        '/admin/subscription-plans',
        {
            search: filters.search || undefined,
            status: filters.status || undefined,
            per_page: filters.per_page,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

watch(
    [
        () => filters.search,
        () => filters.status,
        () => filters.per_page,
    ],
    () => {
        if (filterTimeout !== null) {
            clearTimeout(filterTimeout)
        }

        filterTimeout = setTimeout(
            () => {
                loadSubscriptionPlans()
            },
            filters.search ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.per_page = 10
}

const deleteSubscriptionPlan = (
    subscriptionPlan: SubscriptionPlan,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${subscriptionPlan.name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/admin/subscription-plans/${subscriptionPlan.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value = subscriptionPlan.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

const formatPrice = (price: number): string => {
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(price)
}

const formatLimit = (
    limit: number | null,
): string => {
    if (limit === null) {
        return 'Unlimited'
    }

    return new Intl.NumberFormat('en-US').format(limit)
}

const statusClasses = (
    status: SubscriptionPlanStatus,
): string => {
    if (status === 'active') {
        return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
    }

    return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Subscription Plans" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Subscription Plans
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage plan pricing, validity, usage limits, and features.
                </p>
            </div>

            <Link
                href="/admin/subscription-plans/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Subscription Plan
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-3"
            >
                <div>
                    <label
                        for="search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Name, slug or description"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="status"
                        v-model="filters.status"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All statuses
                        </option>

                        <option value="active">
                            Active
                        </option>

                        <option value="inactive">
                            Inactive
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="per-page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <div class="flex gap-2">
                        <select
                            id="per-page"
                            v-model.number="filters.per_page"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                        >
                            <option :value="10">
                                10
                            </option>

                            <option :value="25">
                                25
                            </option>

                            <option :value="50">
                                50
                            </option>

                            <option :value="100">
                                100
                            </option>
                        </select>

                        <button
                            type="button"
                            class="h-11 rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                            @click="clearFilters"
                        >
                            Clear
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Plan
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Price and Validity
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Limits
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Order
                            </th>

                            <th
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="subscriptionPlan in subscriptionPlans.data"
                            :key="subscriptionPlan.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ subscriptionPlan.name }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ subscriptionPlan.slug }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        formatPrice(
                                            subscriptionPlan.price,
                                        )
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        subscriptionPlan.validity_days
                                    }}
                                    days
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="space-y-1 text-sm text-gray-600 dark:text-gray-400"
                                >
                                    <p>
                                        Branches:
                                        <span
                                            class="font-medium text-gray-800 dark:text-gray-300"
                                        >
                                            {{
                                                formatLimit(
                                                    subscriptionPlan.max_branches,
                                                )
                                            }}
                                        </span>
                                    </p>

                                    <p>
                                        Staff:
                                        <span
                                            class="font-medium text-gray-800 dark:text-gray-300"
                                        >
                                            {{
                                                formatLimit(
                                                    subscriptionPlan.max_staff,
                                                )
                                            }}
                                        </span>
                                    </p>

                                    <p>
                                        Monthly repairs:
                                        <span
                                            class="font-medium text-gray-800 dark:text-gray-300"
                                        >
                                            {{
                                                formatLimit(
                                                    subscriptionPlan.max_monthly_repairs,
                                                )
                                            }}
                                        </span>
                                    </p>

                                    <p>
                                        Inventory items:
                                        <span
                                            class="font-medium text-gray-800 dark:text-gray-300"
                                        >
                                            {{
                                                formatLimit(
                                                    subscriptionPlan.max_inventory_items,
                                                )
                                            }}
                                        </span>
                                    </p>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize',
                                        statusClasses(
                                            subscriptionPlan.status,
                                        ),
                                    ]"
                                >
                                    {{ subscriptionPlan.status }}
                                </span>
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{ subscriptionPlan.sort_order }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/admin/subscription-plans/${subscriptionPlan.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId
                                                === subscriptionPlan.id
                                        "
                                        @click="
                                            deleteSubscriptionPlan(
                                                subscriptionPlan,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId
                                                === subscriptionPlan.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                subscriptionPlans.data.length
                                    === 0
                            "
                        >
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No subscription plans found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Showing
                    {{ subscriptionPlans.meta.from ?? 0 }}
                    to
                    {{ subscriptionPlans.meta.to ?? 0 }}
                    of
                    {{ subscriptionPlans.meta.total }}
                    subscription plans
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="subscriptionPlans.links.previous"
                        :href="subscriptionPlans.links.previous"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Previous
                    </button>

                    <span
                        class="px-3 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{
                            subscriptionPlans.meta.current_page
                        }}
                        of
                        {{ subscriptionPlans.meta.last_page }}
                    </span>

                    <Link
                        v-if="subscriptionPlans.links.next"
                        :href="subscriptionPlans.links.next"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>