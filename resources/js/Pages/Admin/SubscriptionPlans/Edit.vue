<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    SubscriptionPlanDetails,
    SubscriptionPlanFeatureOption,
    SubscriptionPlanFormData,
    SubscriptionPlanStatusOption,
} from '@/types/subscription-plan'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    subscriptionPlan: SubscriptionPlanDetails
    statuses: SubscriptionPlanStatusOption[]
    featureOptions: SubscriptionPlanFeatureOption[]
}>()

const form = useForm<SubscriptionPlanFormData>({
    name: props.subscriptionPlan.name,
    slug: props.subscriptionPlan.slug,
    description:
        props.subscriptionPlan.description ?? '',
    price: props.subscriptionPlan.price,
    validity_days:
        props.subscriptionPlan.validity_days,
    max_branches:
        props.subscriptionPlan.max_branches,
    max_staff:
        props.subscriptionPlan.max_staff,
    max_monthly_repairs:
        props.subscriptionPlan.max_monthly_repairs,
    max_inventory_items:
        props.subscriptionPlan.max_inventory_items,
    features: {
        ...props.subscriptionPlan.features,
    },
    status: props.subscriptionPlan.status,
    sort_order:
        props.subscriptionPlan.sort_order,
})

const submit = (): void => {
    form.put(
        `/admin/subscription-plans/${props.subscriptionPlan.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head title="Edit Subscription Plan" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Edit Subscription Plan
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Update plan pricing, validity, usage limits,
                    and available features.
                </p>
            </div>

            <Link
                href="/admin/subscription-plans"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back to Subscription Plans
            </Link>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Basic Information
                    </h2>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-5 lg:grid-cols-2"
                    >
                        <div>
                            <label
                                for="name"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Plan Name
                                <span class="text-error-500">*</span>
                            </label>

                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                placeholder="Example: Standard"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.name,
                                }"
                            >

                            <p
                                v-if="form.errors.name"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="slug"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Slug
                                <span class="text-error-500">*</span>
                            </label>

                            <input
                                id="slug"
                                v-model="form.slug"
                                type="text"
                                placeholder="standard"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.slug,
                                }"
                            >

                            <p
                                v-if="form.errors.slug"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.slug }}
                            </p>

                            <p
                                v-else
                                class="mt-1.5 text-sm text-gray-500 dark:text-gray-400"
                            >
                                Lowercase letters, numbers, and
                                hyphens only.
                            </p>
                        </div>

                        <div class="lg:col-span-2">
                            <label
                                for="description"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Description
                            </label>

                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="4"
                                placeholder="Describe the subscription plan"
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.description,
                                }"
                            />

                            <p
                                v-if="form.errors.description"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Price and Validity
                    </h2>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-5 lg:grid-cols-2"
                    >
                        <div>
                            <label
                                for="price"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Price
                                <span class="text-error-500">*</span>
                            </label>

                            <input
                                id="price"
                                v-model.number="form.price"
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="0.00"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.price,
                                }"
                            >

                            <p
                                v-if="form.errors.price"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.price }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="validity_days"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Validity in Days
                                <span class="text-error-500">*</span>
                            </label>

                            <input
                                id="validity_days"
                                v-model.number="form.validity_days"
                                type="number"
                                min="1"
                                step="1"
                                placeholder="30"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.validity_days,
                                }"
                            >

                            <p
                                v-if="form.errors.validity_days"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.validity_days }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Usage Limits
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Leave any field blank to allow unlimited
                        usage.
                    </p>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-5 md:grid-cols-2"
                    >
                        <div>
                            <label
                                for="max_branches"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Maximum Branches
                            </label>

                            <input
                                id="max_branches"
                                v-model.number="form.max_branches"
                                type="number"
                                min="1"
                                step="1"
                                placeholder="Unlimited"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.max_branches,
                                }"
                            >

                            <p
                                v-if="form.errors.max_branches"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.max_branches }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="max_staff"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Maximum Staff
                            </label>

                            <input
                                id="max_staff"
                                v-model.number="form.max_staff"
                                type="number"
                                min="1"
                                step="1"
                                placeholder="Unlimited"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.max_staff,
                                }"
                            >

                            <p
                                v-if="form.errors.max_staff"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.max_staff }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="max_monthly_repairs"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Maximum Monthly Repairs
                            </label>

                            <input
                                id="max_monthly_repairs"
                                v-model.number="
                                    form.max_monthly_repairs
                                "
                                type="number"
                                min="1"
                                step="1"
                                placeholder="Unlimited"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors
                                            .max_monthly_repairs,
                                }"
                            >

                            <p
                                v-if="
                                    form.errors
                                        .max_monthly_repairs
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    form.errors
                                        .max_monthly_repairs
                                }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="max_inventory_items"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Maximum Inventory Items
                            </label>

                            <input
                                id="max_inventory_items"
                                v-model.number="
                                    form.max_inventory_items
                                "
                                type="number"
                                min="1"
                                step="1"
                                placeholder="Unlimited"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors
                                            .max_inventory_items,
                                }"
                            >

                            <p
                                v-if="
                                    form.errors
                                        .max_inventory_items
                                "
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{
                                    form.errors
                                        .max_inventory_items
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Plan Features
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Select the modules and services available
                        in this plan.
                    </p>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <label
                            v-for="feature in featureOptions"
                            :key="feature.key"
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-white/[0.03]"
                        >
                            <input
                                v-model="
                                    form.features[feature.key]
                                "
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900"
                            >

                            <span
                                class="text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ feature.label }}
                            </span>
                        </label>
                    </div>

                    <p
                        v-if="form.errors.features"
                        class="mt-3 text-sm text-error-500"
                    >
                        {{ form.errors.features }}
                    </p>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            >
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
                >
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Publication Settings
                    </h2>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-5 lg:grid-cols-2"
                    >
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
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                :class="{
                                    'border-error-500':
                                        form.errors.status,
                                }"
                            >
                                <option
                                    v-for="status in statuses"
                                    :key="status.value"
                                    :value="status.value"
                                >
                                    {{ status.label }}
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
                                for="sort_order"
                                class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Sort Order
                                <span class="text-error-500">*</span>
                            </label>

                            <input
                                id="sort_order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                step="1"
                                placeholder="0"
                                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                                :class="{
                                    'border-error-500':
                                        form.errors.sort_order,
                                }"
                            >

                            <p
                                v-if="form.errors.sort_order"
                                class="mt-1.5 text-sm text-error-500"
                            >
                                {{ form.errors.sort_order }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-3 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:justify-end sm:px-6"
                >
                    <Link
                        href="/admin/subscription-plans"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Cancel
                    </Link>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Updating...'
                                : 'Update Subscription Plan'
                        }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>