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
    BusinessSubscription,
    BusinessSubscriptionFilters,
    BusinessSubscriptionStatus,
    BusinessSubscriptionStatusOption,
    PaginatedBusinessSubscriptions,
} from '@/types/business-subscription'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    subscriptions: PaginatedBusinessSubscriptions
    filters: BusinessSubscriptionFilters
    statusOptions: BusinessSubscriptionStatusOption[]
}>()

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    per_page: props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

let filterTimeout: ReturnType<typeof setTimeout> | null = null

const loadSubscriptions = (): void => {
    router.get(
        '/admin/business-subscriptions',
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
                loadSubscriptions()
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

const formatPrice = (price: string): string => {
    return Number(price).toFixed(2)
}

const statusClass = (
    status: BusinessSubscriptionStatus,
): string => {
    const classes: Record<BusinessSubscriptionStatus, string> = {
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
}

const deleteSubscription = (
    subscription: BusinessSubscription,
): void => {
    const businessName =
        subscription.business_name ?? 'this business'

    const confirmed = window.confirm(
        `Are you sure you want to delete the "${subscription.plan_name}" subscription for "${businessName}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/admin/business-subscriptions/${subscription.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value = subscription.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Business Subscriptions" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Business Subscriptions
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage subscription plans assigned to businesses.
                </p>
            </div>

            <Link
                href="/admin/business-subscriptions/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Subscription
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
                        placeholder="Business or plan name"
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

                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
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
                                Business
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Plan
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Price
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Subscription Period
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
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
                            v-for="subscription in subscriptions.data"
                            :key="subscription.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{
                                        subscription.business_name ??
                                            'N/A'
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Business ID:
                                    {{ subscription.business_id }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ subscription.plan_name }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{ subscription.validity_days }}
                                    days
                                </div>
                            </td>

                            <td
                                class="px-5 py-4 text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ formatPrice(subscription.price) }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        subscription.starts_at ??
                                            'Not started'
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    to
                                    {{
                                        subscription.ends_at ??
                                            'No end date'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    :class="[
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize',
                                        statusClass(
                                            subscription.status,
                                        ),
                                    ]"
                                >
                                    {{ subscription.status }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        :href="`/admin/business-subscriptions/${subscription.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId ===
                                                subscription.id
                                        "
                                        @click="
                                            deleteSubscription(
                                                subscription,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId ===
                                            subscription.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                subscriptions.data.length === 0
                            "
                        >
                            <td
                                colspan="6"
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No business subscriptions found.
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
                    {{ subscriptions.meta.from ?? 0 }}
                    to
                    {{ subscriptions.meta.to ?? 0 }}
                    of
                    {{ subscriptions.meta.total }}
                    subscriptions
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="subscriptions.links.previous"
                        :href="subscriptions.links.previous"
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
                        {{ subscriptions.meta.current_page }}
                        of
                        {{ subscriptions.meta.last_page }}
                    </span>

                    <Link
                        v-if="subscriptions.links.next"
                        :href="subscriptions.links.next"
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