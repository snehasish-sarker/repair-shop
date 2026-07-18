<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    BusinessStaffDetails,
    BusinessStaffFormData,
    BusinessStaffRole,
} from '@/types/business-staff'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<{
    staffMember: BusinessStaffDetails
    roles: BusinessStaffRole[]
}>()

const form = useForm<BusinessStaffFormData>({
    name: props.staffMember.name,
    email: props.staffMember.email,
    phone: props.staffMember.phone ?? '',
    password: '',
    password_confirmation: '',
    status: props.staffMember.status,
    role_id: props.staffMember.role_id,
})

const submit = (): void => {
    form.put(
        `/business/staff/${props.staffMember.id}`,
        {
            preserveScroll: true,

            onSuccess: () => {
                form.reset(
                    'password',
                    'password_confirmation',
                )
            },
        },
    )
}
</script>

<template>
    <Head :title="`Edit ${staffMember.name}`" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Staff Member
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update staff account details, role, and access status.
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
                            for="name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Full name
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Enter full name"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.name
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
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
                            Email address
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            placeholder="staff@example.com"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.email
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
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
                            Phone number
                        </label>

                        <input
                            id="phone"
                            v-model="form.phone"
                            type="text"
                            autocomplete="tel"
                            placeholder="Enter phone number"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.phone
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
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
                            for="role"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Role
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="role"
                            v-model="form.role_id"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.role_id
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option :value="null">
                                Select a role
                            </option>

                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.id"
                            >
                                {{ role.name }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.role_id"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.role_id }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            New password
                        </label>

                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Leave blank to keep current password"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.password
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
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
                            for="password-confirmation"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Confirm new password
                        </label>

                        <input
                            id="password-confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Repeat new password"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2
                            class="font-medium text-gray-800 dark:text-white/90"
                        >
                            Account status
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Inactive staff members cannot log in.
                        </p>
                    </div>

                    <label
                        class="relative inline-flex cursor-pointer items-center"
                    >
                        <input
                            v-model="form.status"
                            type="checkbox"
                            class="peer sr-only"
                        >

                        <span
                            class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-500/20 dark:bg-gray-700"
                        />

                        <span
                            class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-5"
                        />
                    </label>
                </div>

                <p
                    v-if="form.errors.status"
                    class="mt-2 text-sm text-error-500"
                >
                    {{ form.errors.status }}
                </p>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/staff"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="
                        form.processing ||
                        roles.length === 0
                    "
                >
                    {{
                        form.processing
                            ? 'Updating...'
                            : 'Update Staff'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>