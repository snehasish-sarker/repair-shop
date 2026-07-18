<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'
import {
    onBeforeUnmount,
    ref,
    watch,
} from 'vue'

import AdminLayout from '@/Layouts/Admin/AdminLayout.vue'

import type {
    BusinessFormData,
    CurrencyOption,
    StatusOption,
} from '@/types/business'

defineOptions({
    layout: AdminLayout,
})

defineProps<{
    statusOptions: StatusOption[]
    currencyOptions: CurrencyOption[]
}>()

const logoInput = ref<HTMLInputElement | null>(null)
const logoPreview = ref<string | null>(null)
const slugWasEdited = ref(false)

const form = useForm<BusinessFormData>({
    name: '',
    slug: '',
    email: '',
    phone: '',
    address: '',
    currency: 'BDT',
    status: 'active',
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

watch(
    () => form.name,
    (name) => {
        if (!slugWasEdited.value) {
            form.slug = generateSlug(name)
        }
    },
)

const handleSlugInput = (): void => {
    slugWasEdited.value = true
    form.slug = generateSlug(form.slug)
}

const handleLogoChange = (
    event: Event,
): void => {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0] ?? null

    form.logo = file

    if (logoPreview.value !== null) {
        URL.revokeObjectURL(logoPreview.value)
    }

    logoPreview.value = file
        ? URL.createObjectURL(file)
        : null
}

const removeLogo = (): void => {
    form.logo = null

    if (logoPreview.value !== null) {
        URL.revokeObjectURL(logoPreview.value)
        logoPreview.value = null
    }

    if (logoInput.value) {
        logoInput.value.value = ''
    }

    form.clearErrors('logo')
}

const submit = (): void => {
    form.post('/admin/businesses', {
        forceFormData: true,
        preserveScroll: true,
    })
}

onBeforeUnmount(() => {
    if (logoPreview.value !== null) {
        URL.revokeObjectURL(logoPreview.value)
    }
})
</script>

<template>
    <Head title="Add Business" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Add Business
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Create a new repair shop business account.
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
                            Logo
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
                            JPG, PNG or WebP. Maximum size 2 MB.
                        </p>

                        <p
                            v-if="form.errors.logo"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.logo }}
                        </p>
                    </div>

                    <div
                        v-if="logoPreview"
                        class="md:col-span-2"
                    >
                        <div class="flex items-center gap-4">
                            <img
                                :src="logoPreview"
                                alt="Business logo preview"
                                class="h-20 w-20 rounded-xl border border-gray-200 object-cover dark:border-gray-700"
                            >

                            <button
                                type="button"
                                class="text-sm font-medium text-error-500 hover:text-error-600"
                                @click="removeLogo"
                            >
                                Remove logo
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
                            ? 'Creating...'
                            : 'Create Business'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>