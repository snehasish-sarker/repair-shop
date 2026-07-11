<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'
import {
    computed,
    watch,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    BusinessOption,
    BusinessSubscriptionDetails,
    BusinessSubscriptionFormData,
    BusinessSubscriptionStatusOption,
    SubscriptionPlanOption,
} from '@/types/business-subscription'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    subscription: BusinessSubscriptionDetails
    businesses: BusinessOption[]
    subscriptionPlans: SubscriptionPlanOption[]
    statusOptions: BusinessSubscriptionStatusOption[]
}>()

const currentDateTime = (): string => {
    const date = new Date()

    date.setMinutes(
        date.getMinutes() - date.getTimezoneOffset(),
    )

    return date.toISOString().slice(0, 16)
}

const form = useForm<BusinessSubscriptionFormData>({
    business_id: props.subscription.business_id,
    subscription_plan_id:
        props.subscription.subscription_plan_id ?? '',
    starts_at: props.subscription.starts_at ?? '',
    status: props.subscription.status,
    notes: props.subscription.notes ?? '',
})

const selectedPlan = computed<SubscriptionPlanOption | null>(
    () => {
        if (form.subscription_plan_id === '') {
            return null
        }

        return (
            props.subscriptionPlans.find(
                (plan) =>
                    plan.id ===
                    Number(form.subscription_plan_id),
            ) ?? null
        )
    },
)

const planChanged = computed<boolean>(() => {
    if (form.subscription_plan_id === '') {
        return false
    }

    return (
        Number(form.subscription_plan_id) !==
        Number(
            props.subscription.subscription_plan_id ?? 0,
        )
    )
})

watch(
    () => form.status,
    (status) => {
        if (
            status === 'active' &&
            form.starts_at === ''
        ) {
            form.starts_at = currentDateTime()
        }
    },
)

const formatPrice = (price: string): string => {
    return Number(price).toFixed(2)
}

const formatLimit = (
    value: number | null,
): string => {
    return value === null
        ? 'Unlimited'
        : value.toLocaleString()
}

const formatDate = (
    value: string | null,
): string => {
    if (!value) {
        return 'Not set'
    }

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) {
        return value
    }

    return date.toLocaleString()
}

const submit = (): void => {
    form.put(
        `/admin/business-subscriptions/${props.subscription.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head
        :title="`Edit ${subscription.plan_name} Subscription`"
    />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Business Subscription
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update the assigned plan, subscription period,
                and status.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label
                            for="business"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="business"
                            v-model.number="form.business_id"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.business_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option value="">
                                Select business
                            </option>

                            <option
                                v-for="business in businesses"
                                :key="business.id"
                                :value="business.id"
                            >
                                {{ business.name }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.business_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.business_id }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="subscription-plan"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Subscription plan
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="subscription-plan"
                            v-model.number="
                                form.subscription_plan_id
                            "
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.subscription_plan_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option value="">
                                Select subscription plan
                            </option>

                            <option
                                v-for="plan in subscriptionPlans"
                                :key="plan.id"
                                :value="plan.id"
                            >
                                {{ plan.name }}
                            </option>
                        </select>

                        <p
                            v-if="
                                form.errors.subscription_plan_id
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .subscription_plan_id
                            }}
                        </p>

                        <p
                            v-if="planChanged"
                            class="mt-1.5 text-xs text-warning-600 dark:text-warning-400"
                        >
                            Changing the plan will replace the
                            stored price, validity, features, and
                            usage limits with the selected plan.
                        </p>
                    </div>

                    <div>
                        <label
                            for="status"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Status
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="status"
                            v-model="form.status"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.status
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.status"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="starts-at"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Start date and time

                            <span
                                v-if="form.status === 'active'"
                                class="text-error-500"
                            >
                                *
                            </span>
                        </label>

                        <input
                            id="starts-at"
                            v-model="form.starts_at"
                            type="datetime-local"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.starts_at
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Updating the start date will recalculate
                            the end date using the subscription
                            validity.
                        </p>

                        <p
                            v-if="form.errors.starts_at"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.starts_at }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="notes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Notes
                        </label>

                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="4"
                            placeholder="Add any relevant subscription notes"
                            class="w-full rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.notes
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.notes"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Current Subscription Snapshot
                </h2>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    These values were stored when the subscription
                    was assigned.
                </p>

                <div
                    class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Plan
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{ subscription.plan_name }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Price
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatPrice(
                                    subscription.price,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Validity
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{ subscription.validity_days }}
                            days
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-gray-50 p-4 dark:bg-white/[0.03]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Current end date
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatDate(
                                    subscription.ends_at,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="planChanged && selectedPlan"
                class="rounded-2xl border border-warning-200 bg-warning-50 p-5 dark:border-warning-500/20 dark:bg-warning-500/10 sm:p-6"
            >
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    New Plan Preview
                </h2>

                <p
                    class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                >
                    These values will replace the current
                    subscription snapshot after updating.
                </p>

                <div
                    class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Plan
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{ selectedPlan.name }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Price
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatPrice(
                                    selectedPlan.price,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Validity
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{ selectedPlan.validity_days }}
                            days
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Branches
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatLimit(
                                    selectedPlan.max_branches,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Staff
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatLimit(
                                    selectedPlan.max_staff,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Monthly repairs
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatLimit(
                                    selectedPlan
                                        .max_monthly_repairs,
                                )
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl bg-white p-4 dark:bg-white/[0.05]"
                    >
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400"
                        >
                            Inventory items
                        </p>

                        <p
                            class="mt-1 font-medium text-gray-800 dark:text-white/90"
                        >
                            {{
                                formatLimit(
                                    selectedPlan
                                        .max_inventory_items,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/admin/business-subscriptions"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="
                        form.processing ||
                        businesses.length === 0 ||
                        subscriptionPlans.length === 0
                    "
                >
                    {{
                        form.processing
                            ? 'Updating...'
                            : 'Update Subscription'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>