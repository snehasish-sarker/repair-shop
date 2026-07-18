<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import {
    computed,
    ref,
    watch,
} from 'vue'

const page = usePage()

const successMessage = computed(() => {
    return page.props.flash?.success ?? null
})

const errorMessage = computed(() => {
    return page.props.flash?.error ?? null
})

const warningMessage = computed(() => {
    return page.props.flash?.warning ?? null
})

const infoMessage = computed(() => {
    return page.props.flash?.info ?? null
})

const showSuccess = ref(true)
const showError = ref(true)
const showWarning = ref(true)
const showInfo = ref(true)

watch(successMessage, () => {
    showSuccess.value = true
})

watch(errorMessage, () => {
    showError.value = true
})

watch(warningMessage, () => {
    showWarning.value = true
})

watch(infoMessage, () => {
    showInfo.value = true
})
</script>

<template>
    <div
        v-if="
            successMessage ||
            errorMessage ||
            warningMessage ||
            infoMessage
        "
        class="mb-6 space-y-3"
    >
        <div
            v-if="successMessage && showSuccess"
            class="flex items-start justify-between gap-4 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-400"
        >
            <span>{{ successMessage }}</span>

            <button
                type="button"
                class="font-semibold"
                aria-label="Close success message"
                @click="showSuccess = false"
            >
                ×
            </button>
        </div>

        <div
            v-if="errorMessage && showError"
            class="flex items-start justify-between gap-4 rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400"
        >
            <span>{{ errorMessage }}</span>

            <button
                type="button"
                class="font-semibold"
                aria-label="Close error message"
                @click="showError = false"
            >
                ×
            </button>
        </div>

        <div
            v-if="warningMessage && showWarning"
            class="flex items-start justify-between gap-4 rounded-xl border border-warning-200 bg-warning-50 px-4 py-3 text-sm text-warning-700 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-400"
        >
            <span>{{ warningMessage }}</span>

            <button
                type="button"
                class="font-semibold"
                aria-label="Close warning message"
                @click="showWarning = false"
            >
                ×
            </button>
        </div>

        <div
            v-if="infoMessage && showInfo"
            class="flex items-start justify-between gap-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-400"
        >
            <span>{{ infoMessage }}</span>

            <button
                type="button"
                class="font-semibold"
                aria-label="Close information message"
                @click="showInfo = false"
            >
                ×
            </button>
        </div>
    </div>
</template>