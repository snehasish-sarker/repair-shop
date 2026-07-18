<script setup lang="ts">
import {
    Head,
    Link,
    useForm,
} from '@inertiajs/vue3'

import BusinessLayout from '@/Layouts/Business/BusinessLayout.vue'

import type {
    ServiceDetail,
    ServiceForm,
} from '@/types/service'

defineOptions({
    layout: BusinessLayout,
})

const props = defineProps<{
    service: ServiceDetail
}>()

const form = useForm<ServiceForm>({
    name: props.service.name,
    code: props.service.code ?? '',
    description: props.service.description ?? '',
    default_price: props.service.default_price,
    estimated_duration_minutes:
        props.service.estimated_duration_minutes,
    status: props.service.status,
})

const submit = (): void => {
    form.put(
        `/business/services/${props.service.id}`,
        {
            preserveScroll: true,
        },
    )
}
</script>

<template>
    <Head :title="`Edit ${service.name}`" />

    <div class="space-y-6">
        <div>
            <h1
                class="text-2xl font-semibold text-gray-800 dark:text-white/90"
            >
                Edit Service
            </h1>

            <p
                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
            >
                Update the service information, default price,
                duration, and status.
            </p>
        </div>

        <form
            class="space-y-6"
            @submit.prevent="submit"
        >
            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <h2
                    class="mb-5 text-lg font-medium text-gray-800 dark:text-white/90"
                >
                    Service information
                </h2>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label
                            for="name"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Service name
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            autocomplete="off"
                            placeholder="Example: Screen Replacement"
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
                            for="code"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Service code
                        </label>

                        <input
                            id="code"
                            v-model="form.code"
                            type="text"
                            autocomplete="off"
                            placeholder="Example: SCR-REP"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm uppercase text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.code
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.code"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.code }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="default_price"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Default price
                            <span class="text-error-500">*</span>
                        </label>

                        <input
                            id="default_price"
                            v-model="form.default_price"
                            type="number"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            placeholder="0.00"
                            class="h-11 w-full rounded-lg border bg-transparent px-4 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.default_price
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        >

                        <p
                            v-if="form.errors.default_price"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.default_price }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="estimated_duration_minutes"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Estimated duration
                        </label>

                        <div class="relative">
                            <input
                                id="estimated_duration_minutes"
                                v-model.number="
                                    form.estimated_duration_minutes
                                "
                                type="number"
                                min="1"
                                step="1"
                                inputmode="numeric"
                                placeholder="Example: 60"
                                class="h-11 w-full rounded-lg border bg-transparent px-4 pr-20 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                                :class="
                                    form.errors
                                        .estimated_duration_minutes
                                        ? 'border-error-500'
                                        : 'border-gray-300 dark:border-gray-700'
                                "
                            >

                            <span
                                class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm text-gray-500 dark:text-gray-400"
                            >
                                minutes
                            </span>
                        </div>

                        <p
                            v-if="
                                form.errors
                                    .estimated_duration_minutes
                            "
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{
                                form.errors
                                    .estimated_duration_minutes
                            }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label
                            for="description"
                            class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            Description
                        </label>

                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="5"
                            placeholder="Describe the service, included work, and important details"
                            class="w-full resize-y rounded-lg border bg-transparent px-4 py-3 text-sm text-gray-800 outline-none transition focus:border-brand-500 dark:text-white"
                            :class="
                                form.errors.description
                                    ? 'border-error-500'
                                    : 'border-gray-300 dark:border-gray-700'
                            "
                        />

                        <p
                            v-if="form.errors.description"
                            class="mt-1.5 text-sm text-error-500"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] sm:p-6"
            >
                <div
                    class="flex items-center justify-between gap-4"
                >
                    <div>
                        <h2
                            class="font-medium text-gray-800 dark:text-white/90"
                        >
                            Service status
                        </h2>

                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Inactive services remain saved but can be
                            excluded from active service selections.
                        </p>
                    </div>

                    <label
                        class="relative inline-flex cursor-pointer items-center"
                    >
                        <input
                            v-model="form.status"
                            type="checkbox"
                            true-value="active"
                            false-value="inactive"
                            class="peer sr-only"
                        >

                        <span
                            class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-brand-500 peer-focus:ring-2 peer-focus:ring-brand-500/20 dark:bg-gray-700"
                        />

                        <span
                            class="absolute left-1 top-1 h-4 w-4 rounded-full bg-white transition peer-checked:translate-x-5"
                        />
                    </label>
                </div>

                <p
                    v-if="form.errors.status"
                    class="mt-2 text-sm text-error-500"
                >
                    {{ form.errors.status }}
                </p>
            </div>

            <div class="flex justify-end gap-3">
                <Link
                    href="/business/services"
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
                            : 'Update Service'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>