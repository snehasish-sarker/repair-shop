<script setup lang="ts">
import {
    Head,
    useForm,
} from '@inertiajs/vue3'
import {
    computed,
    onBeforeUnmount,
    ref,
    watch,
} from 'vue'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    BusinessSettingsForm,
    BusinessSettingsPageProps,
} from '@/types/business-settings'

defineOptions({
    layout: BusinessLayout,
})

const props =
    defineProps<BusinessSettingsPageProps>()

const form =
    useForm<BusinessSettingsForm>({
        _method: 'put',
        name: props.business.name,
        email: props.business.email ?? '',
        phone: props.business.phone ?? '',
        address: props.business.address ?? '',
        currency: props.business.currency,
        logo: null,
    })

const logoInput =
    ref<HTMLInputElement | null>(null)

const logoPreview =
    ref<string | null>(
        props.business.logo_url,
    )

let temporaryLogoUrl: string | null =
    null

const hasSelectedLogo =
    computed<boolean>(() => {
        return form.logo !== null
    })

const businessInitials =
    computed<string>(() => {
        const words = form.name
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)

        if (words.length === 0) {
            return 'B'
        }

        return words
            .map((word) => {
                return word.charAt(0)
                    .toUpperCase()
            })
            .join('')
    })

watch(
    () => props.business.logo_url,
    (logoUrl): void => {
        if (!hasSelectedLogo.value) {
            logoPreview.value = logoUrl
        }
    },
)

const releaseTemporaryLogoUrl = (): void => {
    if (temporaryLogoUrl === null) {
        return
    }

    URL.revokeObjectURL(
        temporaryLogoUrl,
    )

    temporaryLogoUrl = null
}

const handleLogoChange = (
    event: Event,
): void => {
    const input =
        event.target as HTMLInputElement

    const file =
        input.files?.[0] ?? null

    releaseTemporaryLogoUrl()

    form.logo = file
    form.clearErrors('logo')

    if (file === null) {
        logoPreview.value =
            props.business.logo_url

        return
    }

    temporaryLogoUrl =
        URL.createObjectURL(file)

    logoPreview.value =
        temporaryLogoUrl
}

const resetLogoSelection = (): void => {
    releaseTemporaryLogoUrl()

    form.logo = null

    logoPreview.value =
        props.business.logo_url

    if (logoInput.value !== null) {
        logoInput.value.value = ''
    }

    form.clearErrors('logo')
}

const submit = (): void => {
    form.post(
        '/business/settings',
        {
            preserveScroll: true,
            forceFormData: true,

            onSuccess: (): void => {
                releaseTemporaryLogoUrl()

                form.logo = null

                if (logoInput.value !== null) {
                    logoInput.value.value = ''
                }

                logoPreview.value =
                    props.business.logo_url
            },
        },
    )
}

onBeforeUnmount((): void => {
    releaseTemporaryLogoUrl()
})
</script>

<template>
    <Head title="Business Settings" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Business Settings
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update your business information,
                currency, contact details, and logo.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-6">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Business Logo
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Upload a JPG, PNG, or WebP image
                        up to 2 MB.
                    </p>
                </div>

                <div
                    class="flex flex-col gap-5 sm:flex-row sm:items-center"
                >
                    <div
                        class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-white/5"
                    >
                        <img
                            v-if="logoPreview"
                            :src="logoPreview"
                            :alt="`${form.name} logo`"
                            class="h-full w-full object-contain p-2"
                        >

                        <span
                            v-else
                            class="text-2xl font-semibold text-gray-500 dark:text-gray-400"
                        >
                            {{ businessInitials }}
                        </span>
                    </div>

                    <div class="space-y-3">
                        <input
                            ref="logoInput"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400 dark:file:bg-brand-500/15 dark:file:text-brand-400"
                            @change="handleLogoChange"
                        >

                        <button
                            v-if="hasSelectedLogo"
                            type="button"
                            class="text-sm font-medium text-error-500 transition hover:text-error-600"
                            @click="resetLogoSelection"
                        >
                            Reset selected logo
                        </button>

                        <p
                            v-if="form.errors.logo"
                            class="text-sm text-error-500"
                        >
                            {{ form.errors.logo }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div class="mb-6">
                    <h2
                        class="text-lg font-semibold text-gray-800 dark:text-white/90"
                    >
                        Business Information
                    </h2>

                    <p
                        class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    >
                        Manage the information shown
                        throughout your business account.
                    </p>
                </div>

                <div
                    class="grid gap-5 md:grid-cols-2"
                >
                    <div>
                        <label
                            for="business_name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business name

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <input
                            id="business_name"
                            v-model="form.name"
                            type="text"
                            maxlength="255"
                            required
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
                            for="business_slug"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business slug
                        </label>

                        <input
                            id="business_slug"
                            :value="business.slug"
                            type="text"
                            disabled
                            class="h-11 w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-4 text-sm text-gray-500 dark:border-gray-800 dark:bg-white/5 dark:text-gray-400"
                        >

                        <p
                            class="mt-1.5 text-xs text-gray-500 dark:text-gray-400"
                        >
                            The business slug cannot be
                            changed here.
                        </p>
                    </div>

                    <div>
                        <label
                            for="business_email"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business email
                        </label>

                        <input
                            id="business_email"
                            v-model="form.email"
                            type="email"
                            maxlength="255"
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
                            for="business_phone"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business phone
                        </label>

                        <input
                            id="business_phone"
                            v-model="form.phone"
                            type="text"
                            maxlength="30"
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
                            for="business_currency"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Currency

                            <span class="text-error-500">
                                *
                            </span>
                        </label>

                        <select
                            id="business_currency"
                            v-model="form.currency"
                            required
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:bg-gray-900 dark:text-white"
                            :class="
                                form.errors.currency
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >
                            <option
                                v-for="currencyOption in currencyOptions"
                                :key="currencyOption.value"
                                :value="currencyOption.value"
                            >
                                {{ currencyOption.label }}
                            </option>
                        </select>

                        <p
                            v-if="form.errors.currency"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.currency }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="business_address"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Business address
                        </label>

                        <textarea
                            id="business_address"
                            v-model="form.address"
                            rows="4"
                            maxlength="2000"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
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

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-6 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Saving...'
                            : 'Save Settings'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>