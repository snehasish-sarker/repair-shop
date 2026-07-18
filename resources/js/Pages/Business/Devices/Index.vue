<script setup lang="ts">
import {
    Head,
    Link,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    onBeforeUnmount,
    reactive,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    DeviceIndexPageProps,
    DeviceListItem,
    DeviceStatus,
} from '@/types/device'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<DeviceIndexPageProps>()

const page = usePage()

const filters = reactive<{
    search: string
    status: '' | DeviceStatus
    customer_id: number | null
    device_type: string
    per_page: number
}>({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    customer_id:
        props.filters.customer_id ?? null,
    device_type:
        props.filters.device_type ?? '',
    per_page:
        props.filters.per_page ?? 10,
})

const deletingId = ref<number | null>(null)

const isOwner = computed<boolean>(() => {
    return Boolean(
        page.props.auth.is_owner,
    )
})

const permissions = computed<string[]>(() => {
    return Array.isArray(
        page.props.auth.permissions,
    )
        ? page.props.auth.permissions
        : []
})

const canCreate = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'devices.create',
        )
    )
})

const canUpdate = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'devices.update',
        )
    )
})

const canDelete = computed<boolean>(() => {
    return (
        isOwner.value ||
        permissions.value.includes(
            'devices.delete',
        )
    )
})

const canManageDevices = computed<boolean>(() => {
    return (
        canUpdate.value ||
        canDelete.value
    )
})

let filterTimeout:
    | ReturnType<typeof setTimeout>
    | null = null

const loadDevices = (): void => {
    router.get(
        '/business/devices',
        {
            search:
                filters.search ||
                undefined,

            status:
                filters.status ||
                undefined,

            customer_id:
                filters.customer_id ??
                undefined,

            device_type:
                filters.device_type ||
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

watch(
    [
        () => filters.search,
        () => filters.status,
        () => filters.customer_id,
        () => filters.device_type,
        () => filters.per_page,
    ],
    (
        newValues,
        oldValues,
    ) => {
        if (filterTimeout !== null) {
            clearTimeout(filterTimeout)
        }

        const searchChanged =
            newValues[0] !== oldValues[0]

        filterTimeout = setTimeout(
            loadDevices,
            searchChanged ? 400 : 0,
        )
    },
)

const clearFilters = (): void => {
    filters.search = ''
    filters.status = ''
    filters.customer_id = null
    filters.device_type = ''
    filters.per_page = 10
}

const deleteDevice = (
    device: DeviceListItem,
): void => {
    const confirmed = window.confirm(
        `Are you sure you want to delete "${device.display_name}"?`,
    )

    if (!confirmed) {
        return
    }

    router.delete(
        `/business/devices/${device.id}`,
        {
            preserveScroll: true,

            onStart: () => {
                deletingId.value =
                    device.id
            },

            onFinish: () => {
                deletingId.value = null
            },
        },
    )
}

onBeforeUnmount(() => {
    if (filterTimeout !== null) {
        clearTimeout(filterTimeout)
    }
})
</script>

<template>
    <Head title="Devices" />

    <div class="space-y-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1
                    class="text-2xl font-semibold text-gray-800 dark:text-white/90"
                >
                    Devices
                </h1>

                <p
                    class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                >
                    Manage customer devices, identification
                    details, and device status.
                </p>
            </div>

            <Link
                v-if="canCreate"
                href="/business/devices/create"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600"
            >
                Add Device
            </Link>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"
        >
            <div
                class="grid gap-4 border-b border-gray-200 p-5 dark:border-gray-800 md:grid-cols-2 xl:grid-cols-5"
            >
                <div class="xl:col-span-2">
                    <label
                        for="search"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Search
                    </label>

                    <input
                        id="search"
                        v-model="filters.search"
                        type="search"
                        placeholder="Device, customer, serial number or IMEI"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label
                        for="customer_id"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Customer
                    </label>

                    <select
                        id="customer_id"
                        v-model.number="filters.customer_id"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option :value="null">
                            All customers
                        </option>

                        <option
                            v-for="customer in customers"
                            :key="customer.id"
                            :value="customer.id"
                        >
                            {{ customer.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="device_type"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Device type
                    </label>

                    <select
                        id="device_type"
                        v-model="filters.device_type"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All device types
                        </option>

                        <option
                            v-for="deviceType in deviceTypes"
                            :key="deviceType"
                            :value="deviceType"
                        >
                            {{ deviceType }}
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="status"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Status
                    </label>

                    <select
                        id="status"
                        v-model="filters.status"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    >
                        <option value="">
                            All statuses
                        </option>

                        <option value="active">
                            Active
                        </option>

                        <option value="inactive">
                            Inactive
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="per_page"
                        class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    >
                        Per page
                    </label>

                    <select
                        id="per_page"
                        v-model.number="filters.per_page"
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

                <div
                    class="flex items-end xl:col-span-4"
                >
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                        @click="clearFilters"
                    >
                        Clear Filters
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr
                            class="border-b border-gray-200 dark:border-gray-800"
                        >
                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Device
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Customer
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Identification
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </th>

                            <th
                                class="px-5 py-3 text-left text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Created
                            </th>

                            <th
                                v-if="canManageDevices"
                                class="px-5 py-3 text-right text-xs font-medium uppercase text-gray-500 dark:text-gray-400"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="device in devices.data"
                            :key="device.id"
                            class="border-b border-gray-100 last:border-b-0 dark:border-gray-800"
                        >
                            <td class="px-5 py-4">
                                <div
                                    class="font-medium text-gray-800 dark:text-white/90"
                                >
                                    {{ device.display_name }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{ device.device_type }}

                                    <span
                                        v-if="device.color"
                                    >
                                        · {{ device.color }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    {{ device.customer.name }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    {{
                                        device.customer.phone ??
                                        device.customer.email ??
                                        'No contact information'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div
                                    class="text-sm text-gray-700 dark:text-gray-300"
                                >
                                    Serial:
                                    {{
                                        device.serial_number ??
                                        'N/A'
                                    }}
                                </div>

                                <div
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    IMEI:
                                    {{
                                        device.imei ??
                                        'N/A'
                                    }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        device.status ===
                                        'active'
                                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                            : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                                    "
                                >
                                    {{
                                        device.status ===
                                        'active'
                                            ? 'Active'
                                            : 'Inactive'
                                    }}
                                </span>
                            </td>

                            <td
                                class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400"
                            >
                                {{
                                    device.created_at ??
                                    'N/A'
                                }}
                            </td>

                            <td
                                v-if="canManageDevices"
                                class="px-5 py-4"
                            >
                                <div
                                    class="flex items-center justify-end gap-3"
                                >
                                    <Link
                                        v-if="canUpdate"
                                        :href="`/business/devices/${device.id}/edit`"
                                        class="text-sm font-medium text-brand-500 hover:text-brand-600"
                                    >
                                        Edit
                                    </Link>

                                    <button
                                        v-if="canDelete"
                                        type="button"
                                        class="text-sm font-medium text-error-500 hover:text-error-600 disabled:cursor-not-allowed disabled:opacity-50"
                                        :disabled="
                                            deletingId ===
                                            device.id
                                        "
                                        @click="
                                            deleteDevice(
                                                device,
                                            )
                                        "
                                    >
                                        {{
                                            deletingId ===
                                            device.id
                                                ? 'Deleting...'
                                                : 'Delete'
                                        }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr
                            v-if="devices.data.length === 0"
                        >
                            <td
                                :colspan="
                                    canManageDevices
                                        ? 6
                                        : 5
                                "
                                class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                No devices found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-4 border-t border-gray-200 p-5 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
            >
                <p
                    class="text-sm text-gray-500 dark:text-gray-400"
                >
                    Showing
                    {{ devices.meta.from ?? 0 }}
                    to
                    {{ devices.meta.to ?? 0 }}
                    of
                    {{ devices.meta.total }}
                    devices
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="devices.links.previous"
                        :href="devices.links.previous"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Previous
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Previous
                    </button>

                    <span
                        class="px-3 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Page
                        {{ devices.meta.current_page }}
                        of
                        {{ devices.meta.last_page }}
                    </span>

                    <Link
                        v-if="devices.links.next"
                        :href="devices.links.next"
                        preserve-state
                        preserve-scroll
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Next
                    </Link>

                    <button
                        v-else
                        type="button"
                        disabled
                        class="cursor-not-allowed rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-400 dark:border-gray-800"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>