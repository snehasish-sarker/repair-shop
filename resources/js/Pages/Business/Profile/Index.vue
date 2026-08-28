<script setup lang="ts">
import {
    Head,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    BusinessProfileForm,
    BusinessProfilePageProps,
    BusinessProfilePasswordForm,
} from '@/types/business-profile'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<BusinessProfilePageProps>()

const profileForm = useForm<BusinessProfileForm>({
    name: props.profile.name,
    email: props.profile.email,
    phone: props.profile.phone ?? '',
})

const passwordForm = useForm<BusinessProfilePasswordForm>({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const submitProfile = (): void => {
    profileForm.put('/business/profile', {
        preserveScroll: true,
    })
}

const submitPassword = (): void => {
    passwordForm.put('/business/profile/password', {
        preserveScroll: true,

        onSuccess: () => {
            passwordForm.reset(
                'current_password',
                'password',
                'password_confirmation',
            )
        },
    })
}
</script>

<template>
    <Head title="My Profile" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                My Profile
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update your basic information and password.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submitProfile"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-6">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Basic Information
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        This information is shown throughout the business console.
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label
                            for="profile_name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Full name
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="profile_name"
                            v-model="profileForm.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Enter your full name"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                profileForm.errors.name
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="profileForm.errors.name"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ profileForm.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="profile_email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Email address
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="profile_email"
                            v-model="profileForm.email"
                            type="email"
                            autocomplete="email"
                            placeholder="you@example.com"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                profileForm.errors.email
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="profileForm.errors.email"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ profileForm.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="profile_phone"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Phone number
                        </label>

                        <input
                            id="profile_phone"
                            v-model="profileForm.phone"
                            type="text"
                            autocomplete="tel"
                            placeholder="Enter phone number"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                profileForm.errors.phone
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="profileForm.errors.phone"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ profileForm.errors.phone }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="profileForm.processing"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        profileForm.processing
                            ? 'Saving...'
                            : 'Save Changes'
                    }}
                </button>
            </div>
        </form>

        <form
            class="space-y-6"
            @submit.prevent="submitPassword"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-6">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Change Password
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Choose a strong password you don't use elsewhere.
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label
                            for="current_password"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Current password
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="current_password"
                            v-model="passwordForm.current_password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Enter your current password"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                passwordForm.errors.current_password
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="passwordForm.errors.current_password"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="new_password"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            New password
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="new_password"
                            v-model="passwordForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Minimum 8 characters"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                passwordForm.errors.password
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="passwordForm.errors.password"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="new_password_confirmation"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Confirm new password
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="new_password_confirmation"
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Repeat new password"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                        >
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="passwordForm.processing"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        passwordForm.processing
                            ? 'Updating...'
                            : 'Update Password'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>
