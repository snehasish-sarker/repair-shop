<template>
    <div
        ref="dropdownRef"
        class="relative"
    >
        <button
            type="button"
            class="flex items-center text-gray-700 dark:text-gray-400"
            @click.prevent="toggleDropdown"
        >
            <span class="mr-3 h-11 w-11 overflow-hidden rounded-full">
                <img
                    src="/images/user/owner.jpg"
                    alt="User"
                >
            </span>

            <span class="mr-1 block font-medium text-theme-sm">
                Admin
            </span>

            <ChevronDownIcon
                :class="{ 'rotate-180': dropdownOpen }"
            />
        </button>

        <div
            v-if="dropdownOpen"
            class="absolute right-0 mt-[17px] flex w-[260px] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark"
        >
            <div>
                <span
                    class="block font-medium text-gray-700 text-theme-sm dark:text-gray-400"
                >
                    Repair Shop Admin
                </span>

                <span
                    class="mt-0.5 block text-theme-xs text-gray-500 dark:text-gray-400"
                >
                    admin@example.com
                </span>
            </div>

            <ul
                class="flex flex-col gap-1 border-b border-gray-200 pt-4 pb-3 dark:border-gray-800"
            >
                <li
                    v-for="item in menuItems"
                    :key="item.href"
                >
                    <Link
                        :href="item.href"
                        class="group flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 text-theme-sm hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300"
                        @click="closeDropdown"
                    >
                        <component
                            :is="item.icon"
                            class="text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"
                        />

                        {{ item.text }}
                    </Link>
                </li>
            </ul>

            <button
                type="button"
                class="group mt-3 flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 text-theme-sm hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300"
                @click="signOut"
            >
                <LogoutIcon
                    class="text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"
                />

                Sign out
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import {
    onMounted,
    onUnmounted,
    ref,
    type Component,
} from 'vue'

import {
    ChevronDownIcon,
    InfoCircleIcon,
    LogoutIcon,
    SettingsIcon,
    UserCircleIcon,
} from '@/icons'

interface MenuItem {
    href: string
    icon: Component
    text: string
}

const dropdownOpen = ref(false)
const dropdownRef = ref<HTMLElement | null>(null)

const menuItems: MenuItem[] = [
    {
        href: '/',
        icon: UserCircleIcon,
        text: 'Edit profile',
    },
    {
        href: '/',
        icon: SettingsIcon,
        text: 'Account settings',
    },
    {
        href: '/',
        icon: InfoCircleIcon,
        text: 'Support',
    },
]

const toggleDropdown = (): void => {
    dropdownOpen.value = !dropdownOpen.value
}

const closeDropdown = (): void => {
    dropdownOpen.value = false
}

const signOut = (): void => {
    closeDropdown()
}

const handleClickOutside = (event: MouseEvent): void => {
    const target = event.target

    if (
        dropdownRef.value &&
        target instanceof Node &&
        !dropdownRef.value.contains(target)
    ) {
        closeDropdown()
    }
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
})
</script>