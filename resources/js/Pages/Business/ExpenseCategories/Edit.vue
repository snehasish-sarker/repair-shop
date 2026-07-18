<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseCategoryEditPageProps,
    ExpenseCategoryForm,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseCategoryEditPageProps>()

const form =
    useForm<ExpenseCategoryForm>({
        name:
            props.category.name,

        status:
            props.category.status,

        description:
            props.category.description ?? '',
    })

const submit = (): void => {
    form.put(
        `/business/expense-categories/${props.category.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head
        :title="`Edit Expense Category - ${category.name}`"
    />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Edit Expense Category
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Update the category name, status,
                    and description.
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-3"
            >
                <Link
                    href="/business/expenses"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    View Expenses
                </Link>

                <Link
                    href="/business/expense-categories"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Back to Categories
                </Link>
            </div>
        </div>

        <div
            class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]"
        >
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
                            Changes affect future expense
                            selection. Existing expenses keep
                            their historical category name.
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
                        :disabled="
                            form.processing ||
                            !form.isDirty
                        "
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{
                            form.processing
                                ? 'Updating...'
                                : 'Update Category'
                        }}
                    </button>
                </div>
            </form>

            <aside class="space-y-6">
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]"
                >
                    <h2
                        class="text-base font-medium text-gray-800 dark:text-white/90"
                    >
                        Category Summary
                    </h2>

                    <dl class="mt-5 space-y-4">
                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Current Status
                            </dt>

                            <dd class="mt-1">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        category.status ===
                                        'active'
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                            : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300'
                                    "
                                >
                                    {{
                                        category.status_label
                                    }}
                                </span>
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Expense Records
                            </dt>

                            <dd
                                class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90"
                            >
                                {{
                                    category.expenses_count
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Created At
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    category.created_at ??
                                    '—'
                                }}
                            </dd>
                        </div>

                        <div>
                            <dt
                                class="text-xs uppercase text-gray-400 dark:text-gray-500"
                            >
                                Last Updated
                            </dt>

                            <dd
                                class="mt-1 text-sm text-gray-700 dark:text-gray-300"
                            >
                                {{
                                    category.updated_at ??
                                    '—'
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div
                    v-if="
                        category.expenses_count > 0
                    "
                    class="rounded-2xl border border-warning-200 bg-warning-50 p-5 dark:border-warning-500/20 dark:bg-warning-500/10"
                >
                    <h2
                        class="font-medium text-warning-800 dark:text-warning-300"
                    >
                        Category is in use
                    </h2>

                    <p
                        class="mt-2 text-sm text-warning-700 dark:text-warning-400"
                    >
                        This category cannot be deleted
                        because it is linked to existing
                        expenses. Set it to inactive to stop
                        it from being used for new expenses.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</template>