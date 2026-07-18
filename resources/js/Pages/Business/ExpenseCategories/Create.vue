<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseCategoryCreatePageProps,
    ExpenseCategoryForm,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseCategoryCreatePageProps>()

const form =
    useForm<ExpenseCategoryForm>({
        name:
            props.defaults.name,

        status:
            props.defaults.status,

        description:
            props.defaults.description,
    })

const submit = (): void => {
    form.post(
        '/business/expense-categories',
    )
}
</script>

<template>
    <Head title="Create Expense Category" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Create Expense Category
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Create a category for organizing
                    business expenses.
                </p>
            </div>

            <Link
                href="/business/expense-categories"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back to Categories
            </Link>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-medium text-gray-800 dark:text-white/90"
                    >
                        Category Details
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Enter the category name, status,
                        and optional description.
                    </p>
                </div>

                <div
                    class="mt-6 grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="expense_category_name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Category Name

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="expense_category_name"
                            v-model="form.name"
                            type="text"
                            maxlength="255"
                            autofocus
                            placeholder="For example: Rent"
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
                            for="expense_category_status"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Status

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="expense_category_status"
                            v-model="form.status"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.status
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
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

                    <div class="md:col-span-2">
                        <label
                            for="expense_category_description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description
                        </label>

                        <textarea
                            id="expense_category_description"
                            v-model="form.description"
                            rows="5"
                            maxlength="5000"
                            placeholder="Optional description for this expense category"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.description
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <div
                            class="mt-1.5 flex items-start justify-between gap-4"
                        >
                            <p
                                v-if="form.errors.description"
                                class="text-sm text-error-500"
                            >
                                {{
                                    form.errors.description
                                }}
                            </p>

                            <span
                                class="ml-auto text-xs text-gray-400 dark:text-gray-500"
                            >
                                {{
                                    form.description.length
                                }}/5000
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
            >
                <Link
                    href="/business/expense-categories"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Creating...'
                            : 'Create Category'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>