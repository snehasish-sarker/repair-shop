<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    BusinessOwnerBusinessOption,
    BusinessOwnerFormData,
    BusinessOwnerStatus,
} from '@/types/business-owner'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    businesses: BusinessOwnerBusinessOption[]
    statuses: BusinessOwnerStatus[]
}>()

const form = useForm<BusinessOwnerFormData>({
    business_id: null,
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    status: props.statuses[0] ?? 'active',
})

const submit = (): void => {
    form.post(
        '/admin/business-owners',
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head title="Create Business Owner" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Create Business Owner
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Create an owner account and assign it to a business.
                </p>
            </div>

            <Link
                href="/admin/business-owners"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back to Business Owners
            </Link>
        </div>

        <form
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
            @submit.prevent="submit"
        >
            <div
                class="border-b border-gray-200 px-5 py-4 dark:border-gray-800 sm:px-6"
            >
                <h2
                    class="text-lg font-semibold text-gray-800 dark:text-white/90"
                >
                    Owner Information
                </h2>
            </div>

            <div class="p-5 sm:p-6">
                <div
                    class="grid grid-cols-1 gap-5 lg:grid-cols-2"
                >
                    <div class="lg:col-span-2">
                        <label
                            for="business_id"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="business_id"
                            v-model.number="form.business_id"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            :class="{
                                'border-error-500':
                                    form.errors.business_id,
                            }"
                        >
                            <option :value="null">
                                Select a business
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

                        <p
                            v-else-if="businesses.length === 0"
                            class="mt-1.5 text-sm text-warning-600 dark:text-warning-400"
                        >
                            No unassigned businesses are available.
                        </p>
                    </div>

                    <div>
                        <label
                            for="name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Owner Name
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Enter owner name"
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
                            for="email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Email Address
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            placeholder="Enter email address"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                            :class="{
                                'border-error-500':
                                    form.errors.email,
                            }"
                        >

                        <p
                            v-if="form.errors.email"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="phone"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Phone Number
                        </label>

                        <input
                            id="phone"
                            v-model="form.phone"
                            type="text"
                            autocomplete="tel"
                            placeholder="Enter phone number"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                            :class="{
                                'border-error-500':
                                    form.errors.phone,
                            }"
                        >

                        <p
                            v-if="form.errors.phone"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.phone }}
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
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm capitalize text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            :class="{
                                'border-error-500':
                                    form.errors.status,
                            }"
                        >
                            <option
                                v-for="status in statuses"
                                :key="status"
                                :value="status"
                            >
                                {{ status }}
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
                            for="password"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Password
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Enter password"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                            :class="{
                                'border-error-500':
                                    form.errors.password,
                            }"
                        >

                        <p
                            v-if="form.errors.password"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="password_confirmation"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Confirm Password
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Confirm password"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition placeholder:text-gray-400 focus:border-brand-500 dark:border-gray-700 dark:text-white dark:placeholder:text-white/30"
                            :class="{
                                'border-error-500':
                                    form.errors
                                        .password_confirmation,
                            }"
                        >

                        <p
                            v-if="
                                form.errors
                                    .password_confirmation
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .password_confirmation
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-3 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:justify-end sm:px-6"
            >
                <Link
                    href="/admin/business-owners"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="
                        form.processing
                            || businesses.length === 0
                    "
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        form.processing
                            ? 'Creating...'
                            : 'Create Business Owner'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>