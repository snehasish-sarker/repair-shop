<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'
import {
    onBeforeUnmount,
    ref,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    BusinessDetails,
    BusinessFormData,
    CurrencyOption,
    StatusOption,
} from '@/types/business'

defineOptions({
    layout: AdminLayout,
})

const props = defineProps<{
    business: BusinessDetails
    statusOptions: StatusOption[]
    currencyOptions: CurrencyOption[]
}>()

const logoInput = ref<HTMLInputElement | null>(null)
const newLogoPreview = ref<string | null>(null)

const form = useForm<
    BusinessFormData & {
        _method: 'put'
    }
>({
    _method: 'put',
    name: props.business.name,
    slug: props.business.slug,
    email: props.business.email ?? '',
    phone: props.business.phone ?? '',
    address: props.business.address ?? '',
    currency: props.business.currency,
    status: props.business.status,
    logo: null,
})

const generateSlug = (
    value: string,
): string => {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
}

const handleSlugInput = (): void => {
    form.slug = generateSlug(form.slug)
}

const handleLogoChange = (
    event: Event,
): void => {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0] ?? null

    form.logo = file

    if (newLogoPreview.value !== null) {
        URL.revokeObjectURL(newLogoPreview.value)
    }

    newLogoPreview.value = file
        ? URL.createObjectURL(file)
        : null
}

const removeNewLogo = (): void => {
    form.logo = null

    if (newLogoPreview.value !== null) {
        URL.revokeObjectURL(newLogoPreview.value)
        newLogoPreview.value = null
    }

    if (logoInput.value) {
        logoInput.value.value = ''
    }

    form.clearErrors('logo')
}

const submit = (): void => {
    form.post(
        `/admin/businesses/${props.business.id}`,
        {
            forceFormData: true,
            preserveScroll: true,
        },
    )
}

onBeforeUnmount(() => {
    if (newLogoPreview.value !== null) {
        URL.revokeObjectURL(newLogoPreview.value)
    }
})
</script>

<template>
    <Head :title="`Edit ${business.name}`" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Business
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update the business information and account status.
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
                            Business name
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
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
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.slug
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                            @input="handleSlugInput"
                        >

                        <p
                            v-if="form.errors.slug"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.slug }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Email
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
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
                            Phone
                        </label>

                        <input
                            id="phone"
                            v-model="form.phone"
                            type="text"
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
                            for="currency"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Currency
                            <span class="text-error-500">*</span>
                        </label>

                        <select
                            id="currency"
                            v-model="form.currency"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.currency
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="option in currencyOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.currency"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.currency }}
                        </p>

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Changing this only changes the displayed
                            currency code. It does not convert amounts.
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
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.status
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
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
                            for="logo"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Replace logo
                        </label>

                        <input
                            id="logo"
                            ref="logoInput"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full rounded-lg border border-gray-300 text-sm text-gray-500 file:mr-4 file:border-0 file:bg-gray-100 file:px-4 file:py-3 file:text-sm file:font-medium dark:border-gray-700 dark:text-gray-400 dark:file:bg-gray-800 dark:file:text-gray-300"
                            @change="handleLogoChange"
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Leave empty to keep the current logo.
                        </p>

                        <p
                            v-if="form.errors.logo"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.logo }}
                        </p>
                    </div>

                    <div
                        v-if="newLogoPreview || business.logo_url"
                        class="md:col-span-2"
                    >
                        <p
                            class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            {{
                                newLogoPreview
                                    ? 'New logo'
                                    : 'Current logo'
                            }}
                        </p>

                        <div class="flex items-center gap-4">
                            <img
                                :src="
                                    newLogoPreview ??
                                    business.logo_url ??
                                    ''
                                "
                                :alt="business.name"
                                class="h-20 w-20 rounded-xl border border-gray-200 object-cover dark:border-gray-700"
                            >

                            <button
                                v-if="newLogoPreview"
                                type="button"
                                class="text-sm font-medium text-error-500 hover:text-error-600"
                                @click="removeNewLogo"
                            >
                                Remove new logo
                            </button>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="address"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Address
                        </label>

                        <textarea
                            id="address"
                            v-model="form.address"
                            rows="4"
                            class="w-full rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.address
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.address"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.address }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/admin/businesses"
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
                            : 'Update Business'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>