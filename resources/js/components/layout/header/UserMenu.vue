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
                    :alt="displayName"
                >
            </span>

            <span class="mr-1 block font-medium text-theme-sm">
                {{ displayName }}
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
                    {{ displayName }}
                </span>

                <span
                    class="mt-0.5 block text-theme-xs text-gray-500 dark:text-gray-400"
                >
                    {{ displayEmail }}
                </span>
            </div>

            <ul
                class="flex flex-col gap-1 border-b border-gray-200 pt-4 pb-3 dark:border-gray-800"
            >
                <li>
                    <Link
                        :href="profileHref"
                        class="group flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 text-theme-sm hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300"
                        @click="closeDropdown"
                    >
                        <UserCircleIcon
                            class="text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"
                        />

                        Profile
                    </Link>
                </li>
            </ul>

            <button
                type="button"
                class="group mt-3 flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 text-theme-sm hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-300 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="loggingOut"
                @click="signOut"
            >
                <LogoutIcon
                    class="text-gray-500 group-hover:text-gray-700 dark:group-hover:text-gray-300"
                />

                {{ loggingOut ? 'Signing out...' : 'Sign out' }}
            </button>
        </div>
    </div>
</template>

<script setup lang="ts">
import {
    Link,
    router,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    onMounted,
    onUnmounted,
    ref,
} from 'vue'

import {
    ChevronDownIcon,
    LogoutIcon,
    UserCircleIcon,
} from '@/icons'

import type { PageProps } from '@/types'

const page = usePage<PageProps>()

const dropdownOpen = ref(false)
const dropdownRef = ref<HTMLElement | null>(null)
const loggingOut = ref(false)

const admin = computed(() => page.props.auth.admin)
const businessUser = computed(() => page.props.auth.user)

// The header is shared by both the Admin and Business consoles, so it must
// derive the identity, links, and logout guard from whichever side is
// currently authenticated rather than assuming Admin.
const isAdminConsole = computed<boolean>(() => admin.value !== null)

const displayName = computed<string>(() => {
    if (isAdminConsole.value) {
        return admin.value?.name ?? 'Admin'
    }

    return businessUser.value?.name ?? 'User'
})

const displayEmail = computed<string>(() => {
    if (isAdminConsole.value) {
        return admin.value?.email ?? ''
    }

    return businessUser.value?.email ?? ''
})

const profileHref = computed<string>(() => {
    return isAdminConsole.value
        ? '/admin/profile'
        : '/business/profile'
})

const logoutHref = computed<string>(() => {
    return isAdminConsole.value
        ? '/admin/logout'
        : '/business/logout'
})

const toggleDropdown = (): void => {
    dropdownOpen.value = !dropdownOpen.value
}

const closeDropdown = (): void => {
    dropdownOpen.value = false
}

const signOut = (): void => {
    closeDropdown()
    loggingOut.value = true

    router.post(
        logoutHref.value,
        {},
        {
            onFinish: () => {
                loggingOut.value = false
            },
        },
    )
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
