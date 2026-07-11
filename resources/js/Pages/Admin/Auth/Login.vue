<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const submit = (): void => {
    form.post('/admin/login', {
        preserveScroll: true,
        onFinish: () => {
            form.reset('password')
        },
    })
}
</script>

<template>
    <Head title="Admin Login" />

    <div
        class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-12 dark:bg-gray-950"
    >
        <div class="w-full max-w-md">
            <div
                class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-8"
            >
                <div class="mb-8 text-center">
                    <h1
                        class="text-2xl font-semibold text-gray-800 dark:text-white"
                    >
                        Admin Login
                    </h1>

                    <p
                        class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Sign in to manage the Repair Shop platform.
                    </p>
                </div>

                <form
                    class="space-y-5"
                    @submit.prevent="submit"
                >
                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Email address
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                            :class="{
                                'border-error-500': form.errors.email,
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
                            for="password"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Password
                        </label>

                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                            :class="{
                                'border-error-500': form.errors.password,
                            }"
                        >

                        <p
                            v-if="form.errors.password"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label class="flex items-center gap-3">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300"
                        >

                        <span
                            class="text-sm text-gray-600 dark:text-gray-400"
                        >
                            Remember me
                        </span>
                    </label>

                    <button
                        type="submit"
                        class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Signing in...' : 'Sign in' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>