<template>
    <Link
        href="/"
        class="lg:hidden"
    >
        <img
            class="dark:hidden"
            src="/images/logo/logo.svg"
            alt="Repair Shop"
        >

        <img
            class="hidden dark:block"
            src="/images/logo/logo-dark.svg"
            alt="Repair Shop"
        >
    </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
</script>