<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    BusinessPermissionGroup,
    BusinessRoleDetails,
    BusinessRoleFormData,
} from '@/types/business-role'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<{
    role: BusinessRoleDetails
    permissionGroups: BusinessPermissionGroup[]
}>()

const form = useForm<BusinessRoleFormData>({
    name: props.role.name,
    permissions: [...props.role.permission_ids],
})

const isPermissionSelected = (
    permissionId: number,
): boolean => {
    return form.permissions.includes(permissionId)
}

const togglePermission = (
    permissionId: number,
): void => {
    if (isPermissionSelected(permissionId)) {
        form.permissions = form.permissions.filter(
            (id) => id !== permissionId,
        )

        return
    }

    form.permissions = [
        ...form.permissions,
        permissionId,
    ]
}

const groupPermissionIds = (
    group: BusinessPermissionGroup,
): number[] => {
    return group.permissions.map(
        (permission) => permission.id,
    )
}

const isGroupSelected = (
    group: BusinessPermissionGroup,
): boolean => {
    const permissionIds = groupPermissionIds(group)

    return permissionIds.length > 0 &&
        permissionIds.every(
            (id) => form.permissions.includes(id),
        )
}

const isGroupPartiallySelected = (
    group: BusinessPermissionGroup,
): boolean => {
    const permissionIds = groupPermissionIds(group)
    const selectedCount = permissionIds.filter(
        (id) => form.permissions.includes(id),
    ).length

    return (
        selectedCount > 0 &&
        selectedCount < permissionIds.length
    )
}

const toggleGroup = (
    group: BusinessPermissionGroup,
): void => {
    const permissionIds = groupPermissionIds(group)

    if (isGroupSelected(group)) {
        form.permissions = form.permissions.filter(
            (id) => !permissionIds.includes(id),
        )

        return
    }

    form.permissions = Array.from(
        new Set([
            ...form.permissions,
            ...permissionIds,
        ]),
    )
}

const submit = (): void => {
    form.put(
        `/business/roles/${props.role.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head :title="`Edit ${role.name}`" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Role
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update the role name and assigned permissions.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <label
                        for="name"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Role name
                        <span class="text-error-500">*</span>
                    </label>

                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        placeholder="Example: Technician"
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
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div>
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Permissions
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Select what staff members with this role can access.
                    </p>
                </div>

                <p
                    v-if="form.errors.permissions"
                    class="mt-4 text-sm text-error-500"
                >
                    {{ form.errors.permissions }}
                </p>

                <div class="mt-6 space-y-5">
                    <div
                        v-for="group in permissionGroups"
                        :key="group.group"
                        class="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                    >
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h3
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ group.label }}
                                </h3>

                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ group.permissions.length }}
                                    permissions
                                </p>
                            </div>

                            <button
                                type="button"
                                class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                @click="toggleGroup(group)"
                            >
                                {{
                                    isGroupSelected(group)
                                        ? 'Clear group'
                                        : isGroupPartiallySelected(group)
                                            ? 'Select remaining'
                                            : 'Select all'
                                }}
                            </button>
                        </div>

                        <div
                            class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <label
                                v-for="permission in group.permissions"
                                :key="permission.id"
                                class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3 transition hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-white/[0.03]"
                            >
                                <input
                                    type="checkbox"
                                    :checked="
                                        isPermissionSelected(
                                            permission.id,
                                        )
                                    "
                                    class="mt-0.5 h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700"
                                    @change="
                                        togglePermission(
                                            permission.id,
                                        )
                                    "
                                >

                                <span>
                                    <span
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        {{ permission.label }}
                                    </span>

                                    <span
                                        class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{ permission.name }}
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/roles"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    Cancel
                </Link>

                <button
                    type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? 'Updating...'
                            : 'Update Role'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>