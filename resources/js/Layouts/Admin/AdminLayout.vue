<template>
    <div class="min-h-screen xl:flex">
        <AdminSidebar />

        <Backdrop />

        <div
            class="flex-1 transition-all duration-300 ease-in-out"
            :class="[
                isExpanded || isHovered
                    ? 'lg:ml-[290px]'
                    : 'lg:ml-[90px]',
            ]"
        >
            <AppHeader />

            <main
                class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6"
            >
                <FlashMessages />
                <slot />
            </main>
        </div>
    </div>
</template>

<script setup lang="ts">
import AppHeader from '@/components/layout/AppHeader.vue'
import AdminSidebar from '@/components/layout/AdminSidebar.vue'
import Backdrop from '@/components/layout/Backdrop.vue'
import FlashMessages from '@/components/common/FlashMessages.vue'

import { useSidebar } from '@/composables/useSidebar'

const {
    isExpanded,
    isHovered,
} = useSidebar()
</script>