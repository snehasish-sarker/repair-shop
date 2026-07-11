<template>
    <aside
        :class="[
            'fixed left-0 top-0 z-99999 mt-16 flex h-screen flex-col border-r border-gray-200 bg-white px-5 text-gray-900 transition-all duration-300 ease-in-out dark:border-gray-800 dark:bg-gray-900 lg:mt-0',
            {
                'lg:w-[290px]': isExpanded || isMobileOpen || isHovered,
                'lg:w-[90px]': !isExpanded && !isHovered,
                'w-[290px] translate-x-0': isMobileOpen,
                '-translate-x-full': !isMobileOpen,
                'lg:translate-x-0': true,
            },
        ]"
        @mouseenter="handleMouseEnter"
        @mouseleave="setIsHovered(false)"
    >
        <div
            :class="[
                'flex py-8',
                !isExpanded && !isHovered
                    ? 'lg:justify-center'
                    : 'justify-start',
            ]"
        >
            <Link
                href="/business/dashboard"
                @click="closeMobileSidebar"
            >
                <img
                    v-if="isExpanded || isHovered || isMobileOpen"
                    class="dark:hidden"
                    src="/images/logo/logo.svg"
                    alt="Repair Shop"
                    width="150"
                    height="40"
                >

                <img
                    v-if="isExpanded || isHovered || isMobileOpen"
                    class="hidden dark:block"
                    src="/images/logo/logo-dark.svg"
                    alt="Repair Shop"
                    width="150"
                    height="40"
                >

                <img
                    v-else
                    src="/images/logo/logo-icon.svg"
                    alt="Repair Shop"
                    width="32"
                    height="32"
                >
            </Link>
        </div>

        <div
            v-if="business && (isExpanded || isHovered || isMobileOpen)"
            class="mb-6 rounded-xl bg-gray-50 px-4 py-3 dark:bg-white/[0.03]"
        >
            <p
                class="truncate text-sm font-medium text-gray-800 dark:text-white/90"
            >
                {{ business.name }}
            </p>

            <p
                class="mt-1 text-xs capitalize text-gray-500 dark:text-gray-400"
            >
                {{ user?.user_type ?? 'Business account' }}
            </p>
        </div>

        <div
            class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear"
        >
            <nav class="mb-6">
                <div class="flex flex-col gap-4">
                    <div
                        v-for="menuGroup in visibleMenuGroups"
                        :key="menuGroup.title"
                    >
                        <h2
                            :class="[
                                'mb-4 flex text-xs uppercase leading-5 text-gray-400',
                                !isExpanded && !isHovered
                                    ? 'lg:justify-center'
                                    : 'justify-start',
                            ]"
                        >
                            <template
                                v-if="isExpanded || isHovered || isMobileOpen"
                            >
                                {{ menuGroup.title }}
                            </template>

                            <HorizontalDots v-else />
                        </h2>

                        <ul class="flex flex-col gap-4">
                            <li
                                v-for="item in menuGroup.items"
                                :key="item.name"
                            >
                                <Link
                                    :href="item.path"
                                    :class="[
                                        'menu-item group',
                                        {
                                            'menu-item-active': isActive(
                                                item.path,
                                            ),
                                            'menu-item-inactive': !isActive(
                                                item.path,
                                            ),
                                        },
                                        !isExpanded && !isHovered
                                            ? 'lg:justify-center'
                                            : 'lg:justify-start',
                                    ]"
                                    @click="closeMobileSidebar"
                                >
                                    <span
                                        :class="[
                                            isActive(item.path)
                                                ? 'menu-item-icon-active'
                                                : 'menu-item-icon-inactive',
                                        ]"
                                    >
                                        <component :is="item.icon" />
                                    </span>

                                    <span
                                        v-if="
                                            isExpanded ||
                                            isHovered ||
                                            isMobileOpen
                                        "
                                        class="menu-item-text"
                                    >
                                        {{ item.name }}
                                    </span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </aside>
</template>

<script setup lang="ts">
import {
    Link,
    usePage,
} from '@inertiajs/vue3'
import {
    computed,
    type Component,
} from 'vue'

import {
    HorizontalDots,
    LayoutDashboardIcon,
} from '@/icons'

import { useSidebar } from '@/composables/useSidebar'

interface MenuItem {
    name: string
    icon: Component
    path: string
    permission?: string
}

interface MenuGroup {
    title: string
    items: MenuItem[]
}

const page = usePage()

const {
    isExpanded,
    isMobileOpen,
    isHovered,
    setIsHovered,
    toggleMobileSidebar,
} = useSidebar()

const user = computed(() => page.props.auth.user)

const business = computed(() => page.props.auth.business)

const isOwner = computed(
    () => page.props.auth.is_owner,
)

const permissions = computed(
    () => page.props.auth.permissions ?? [],
)

const menuGroups: MenuGroup[] = [
    {
        title: 'Business Console',
        items: [
            {
                name: 'Dashboard',
                icon: LayoutDashboardIcon,
                path: '/business/dashboard',
                permission: 'dashboard.view',
            },
        ],
    },
]

const can = (permission?: string): boolean => {
    if (isOwner.value) {
        return true
    }

    if (!permission) {
        return true
    }

    return permissions.value.includes(permission)
}

const visibleMenuGroups = computed<MenuGroup[]>(() => {
    return menuGroups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => can(item.permission),
            ),
        }))
        .filter((group) => group.items.length > 0)
})

const currentPath = computed(() => {
    return page.url.split('?')[0]
})

const isActive = (path: string): boolean => {
    return (
        currentPath.value === path ||
        currentPath.value.startsWith(`${path}/`)
    )
}

const handleMouseEnter = (): void => {
    if (!isExpanded.value) {
        setIsHovered(true)
    }
}

const closeMobileSidebar = (): void => {
    if (isMobileOpen.value) {
        toggleMobileSidebar()
    }
}
</script>