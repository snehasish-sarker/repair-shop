<script setup lang="ts">
import {
    Head,
    Link,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    reactive,
    ref,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ExpenseCategoryIndexPageProps,
    ExpenseCategoryListItem,
    ExpenseCategoryStatus,
} from '@/types/expense'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<ExpenseCategoryIndexPageProps>()

const page = usePage()

const deletingCategoryId =
    ref<number | null>(null)

const filters = reactive({
    search:
        props.filters.search ?? '',

    status:
        props.filters.status ?? '',

    per_page:
        props.filters.per_page ?? 10,
})

const permissions =
    computed<string[]>(() => {
        const authPermissions =
            page.props.auth.permissions

        return Array.isArray(
            authPermissions,
        )
            ? authPermissions
            : []
    })

const isOwner =
    computed<boolean>(() => {
        return Boolean(
            page.props.auth.is_owner,
        )
    })

const canCreate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'expenses.create',
            )
        )
    })

const canUpdate =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'expenses.update',
            )
        )
    })

const canDelete =
    computed<boolean>(() => {
        return (
            isOwner.value ||
            permissions.value.includes(
                'expenses.delete',
            )
        )
    })

const hasActiveFilters =
    computed<boolean>(() => {
        return Boolean(
            filters.search ||
            filters.status,
        )
    })

const applyFilters = (): void => {
    router.get(
        '/business/expense-categories',
        {
            search:
                filters.search ||
                undefined,

            status:
                filters.status ||
                undefined,

            per_page:
                filters.per_page,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const resetFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.per_page = 10

    router.get(
        '/business/expense-categories',
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    )
}

const deleteCategory = (
    category: ExpenseCategoryListItem,
): void => {
    if (
        !canDelete.value ||
        category.expenses_count > 0 ||
        deletingCategoryId.value !== null
    ) {
        return
    }

    const confirmed = window.confirm(
        `Delete expense category "${category.name}"? This action cannot be undone.`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/expense-categories/${category.id}`,
        {
            preserveScroll: true,

            onStart: (): void => {
                deletingCategoryId.value =
                    category.id
            },

            onFinish: (): void => {
                deletingCategoryId.value =
                    null
            },
        },
    )
}

const statusClass = (
    status: ExpenseCategoryStatus,
): string => {
    const classes: Record<
        ExpenseCategoryStatus,
        string
    > = {
        active:
            'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',

        inactive:
            'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300',
    }

    return classes[status]
}
</script>

<template>
    <Head title="Expense Categories" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Expense Categories
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Organize business expenses into
                    reusable categories.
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
                    v-if="canCreate"
                    href="/business/expense-categories/create"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Create Category
                </Link>
            </div>
        </div>

        <form
            class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            @submit.prevent="applyFilters"
        >
            <div
                class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
            >
                <div class="xl:col-span-2">
                    <label
                        for="category_search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="category_search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Search name or description"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="category_status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="category_status"
                        v-model="filters.status"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All statuses
                        </option>

                        <option
                            v-for="status in statuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="category_per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per Page
                    </label>

                    <select
                        id="category_per_page"
                        v-model.number="
                            filters.per_page
                        "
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
                </div>
            </div>

            <div
                class="mt-5 flex flex-wrap items-center justify-end gap-3"
            >
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    @click="resetFilters"
                >
                    Reset
                </button>

                <button
                    type="submit"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                >
                    Apply Filters
                </button>
            </div>
        </form>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Category
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-4 text-center text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Expenses
                            </th>

                            <th
                                class="px-5 py-4 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Created
                            </th>

                            <th
                                class="px-5 py-4 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="category in categories.data"
                            :key="category.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ category.name }}
                                </div>

                                <p
                                    v-if="category.description"
                                    class="mt-1 max-w-xl text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        category.description
                                    }}
                                </p>

                                <p
                                    v-else
                                    class="mt-1 text-sm text-gray-400 dark:text-gray-500"
                                >
                                    No description
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4"
                            >
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        statusClass(
                                            category.status,
                                        )
                                    "
                                >
                                    {{
                                        category.status_label
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-center"
                            >
                                <span
                                    class="inline-flex min-w-9 items-center justify-center rounded-lg bg-gray-100 px-2.5 py-1 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300"
                                >
                                    {{
                                        category.expenses_count
                                    }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    category.created_at ??
                                    '—'
                                }}
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/expense-categories/${category.id}/edit`"
                                        class="text-sm font-medium text-brand-500 transition hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        :disabled="
                                            category.expenses_count > 0 ||
                                            deletingCategoryId ===
                                                category.id
                                        "
                                        class="text-sm font-medium text-error-500 transition hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-40"
                                        :title="
                                            category.expenses_count > 0
                                                ? 'Categories used by expenses cannot be deleted.'
                                                : 'Delete category'
                                        "
                                        @click="
                                            deleteCategory(
                                                category,
                                            )
                                        "
                                    >
                                        {{
                                            deletingCategoryId ===
                                            category.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="
                                categories.data.length === 0
                            "
                        >
                            <td
                                colspan="5"
                                class="px-5 py-16 text-center"
                            >
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    No expense categories found
                                </div>

                                <p
                                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        hasActiveFilters
                                            ? 'Try changing or clearing the category filters.'
                                            : 'Create the first category for organizing business expenses.'
                                    }}
                                </p>

                                <Link
                                    v-if="
                                        !hasActiveFilters &&
                                        canCreate
                                    "
                                    href="/business/expense-categories/create"
                                    class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600"
                                >
                                    Create Category
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="
                    categories.meta.last_page > 1
                "
                class="flex flex-col gap-4 border-t border-gray-200 px-5 py-4 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ categories.meta.from ?? 0 }}
                    to
                    {{ categories.meta.to ?? 0 }}
                    of
                    {{ categories.meta.total }}
                    categories
                </p>

                <div
                    class="flex flex-wrap items-center gap-2"
                >
                    <template
                        v-for="link in categories.links"
                        :key="`${link.label}-${link.url}`"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            preserve-state
                            class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-sm transition"
                            :class="
                                link.active
                                    ? 'border-brand-500 bg-brand-500 text-white'
                                    : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5'
                            "
                        >
                            <span
                                v-html="link.label"
                            />
                        </Link>

                        <span
                            v-else
                            class="inline-flex min-h-9 min-w-9 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 px-3 text-sm text-gray-400 dark:border-gray-800 dark:text-gray-600"
                        >
                            <span
                                v-html="link.label"
                            />
                        </span>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>