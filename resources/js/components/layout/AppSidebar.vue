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
                href="/"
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
            class="no-scrollbar flex flex-col overflow-y-auto duration-300 ease-linear"
        >
            <nav class="mb-6">
                <div class="flex flex-col gap-4">
                    <div
                        v-for="(menuGroup, groupIndex) in menuGroups"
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
                                v-for="(item, itemIndex) in menuGroup.items"
                                :key="item.name"
                            >
                                <button
                                    v-if="item.subItems"
                                    type="button"
                                    :class="[
                                        'menu-item group w-full',
                                        {
                                            'menu-item-active': isSubmenuOpen(
                                                groupIndex,
                                                itemIndex,
                                            ),
                                            'menu-item-inactive': !isSubmenuOpen(
                                                groupIndex,
                                                itemIndex,
                                            ),
                                        },
                                        !isExpanded && !isHovered
                                            ? 'lg:justify-center'
                                            : 'lg:justify-start',
                                    ]"
                                    @click="
                                        toggleMenuSubmenu(
                                            groupIndex,
                                            itemIndex,
                                        )
                                    "
                                >
                                    <span
                                        :class="[
                                            isSubmenuOpen(
                                                groupIndex,
                                                itemIndex,
                                            )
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

                                    <ChevronDownIcon
                                        v-if="
                                            isExpanded ||
                                            isHovered ||
                                            isMobileOpen
                                        "
                                        :class="[
                                            'ml-auto h-5 w-5 transition-transform duration-200',
                                            {
                                                'rotate-180 text-brand-500':
                                                    isSubmenuOpen(
                                                        groupIndex,
                                                        itemIndex,
                                                    ),
                                            },
                                        ]"
                                    />
                                </button>

                                <Link
                                    v-else-if="item.path"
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

                                <Transition
                                    @enter="startTransition"
                                    @after-enter="endTransition"
                                    @before-leave="startTransition"
                                    @after-leave="endTransition"
                                >
                                    <div
                                        v-show="
                                            item.subItems &&
                                            isSubmenuOpen(
                                                groupIndex,
                                                itemIndex,
                                            ) &&
                                            (isExpanded ||
                                                isHovered ||
                                                isMobileOpen)
                                        "
                                    >
                                        <ul class="ml-9 mt-2 space-y-1">
                                            <li
                                                v-for="subItem in item.subItems"
                                                :key="subItem.name"
                                            >
                                                <Link
                                                    :href="subItem.path"
                                                    :class="[
                                                        'menu-dropdown-item',
                                                        {
                                                            'menu-dropdown-item-active':
                                                                isActive(
                                                                    subItem.path,
                                                                ),
                                                            'menu-dropdown-item-inactive':
                                                                !isActive(
                                                                    subItem.path,
                                                                ),
                                                        },
                                                    ]"
                                                    @click="
                                                        closeMobileSidebar
                                                    "
                                                >
                                                    {{ subItem.name }}
                                                </Link>
                                            </li>
                                        </ul>
                                    </div>
                                </Transition>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <SidebarWidget
                v-if="isExpanded || isHovered || isMobileOpen"
            />
        </div>
    </aside>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import {
    computed,
    type Component,
} from 'vue'

import {
    BarChartIcon,
    BoxCubeIcon,
    ChevronDownIcon,
    DocsIcon,
    HorizontalDots,
    LayoutDashboardIcon,
    SettingsIcon,
    UserCircleIcon,
    UserGroupIcon,
} from '@/icons'

import { useSidebar } from '@/composables/useSidebar'
import SidebarWidget from './SidebarWidget.vue'

interface SubMenuItem {
    name: string
    path: string
}

interface MenuItem {
    name: string
    icon: Component
    path?: string
    subItems?: SubMenuItem[]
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
    openSubmenu,
    setIsHovered,
    toggleMobileSidebar,
} = useSidebar()

const menuGroups: MenuGroup[] = [
    {
        title: 'Menu',
        items: [
            {
                name: 'Dashboard',
                icon: LayoutDashboardIcon,
                path: '/',
            },
            {
                name: 'Business',
                icon: BoxCubeIcon,
                subItems: [
                    {
                        name: 'Business Profile',
                        path: '/app/business',
                    },
                    {
                        name: 'Branches',
                        path: '/app/branches',
                    },
                    {
                        name: 'Staff',
                        path: '/app/staff',
                    },
                ],
            },
            {
                name: 'Customers',
                icon: UserGroupIcon,
                path: '/app/customers',
            },
            {
                name: 'Repair Management',
                icon: DocsIcon,
                subItems: [
                    {
                        name: 'Repair Jobs',
                        path: '/app/repair-jobs',
                    },
                    {
                        name: 'Devices',
                        path: '/app/devices',
                    },
                    {
                        name: 'Estimates',
                        path: '/app/estimates',
                    },
                ],
            },
            {
                name: 'Inventory',
                icon: BoxCubeIcon,
                subItems: [
                    {
                        name: 'Inventory Items',
                        path: '/app/inventory',
                    },
                    {
                        name: 'Suppliers',
                        path: '/app/suppliers',
                    },
                    {
                        name: 'Purchases',
                        path: '/app/purchases',
                    },
                ],
            },
        ],
    },
    {
        title: 'Management',
        items: [
            {
                name: 'Invoices',
                icon: DocsIcon,
                path: '/app/invoices',
            },
            {
                name: 'Reports',
                icon: BarChartIcon,
                path: '/app/reports',
            },
            {
                name: 'Profile',
                icon: UserCircleIcon,
                path: '/app/profile',
            },
            {
                name: 'Settings',
                icon: SettingsIcon,
                path: '/app/settings',
            },
        ],
    },
]

const currentPath = computed(() => {
    return page.url.split('?')[0]
})

const isActive = (path: string): boolean => {
    if (path === '/') {
        return currentPath.value === '/'
    }

    return (
        currentPath.value === path ||
        currentPath.value.startsWith(`${path}/`)
    )
}

const toggleMenuSubmenu = (
    groupIndex: number,
    itemIndex: number,
): void => {
    const key = `${groupIndex}-${itemIndex}`

    openSubmenu.value =
        openSubmenu.value === key
            ? null
            : key
}

const isSubmenuOpen = (
    groupIndex: number,
    itemIndex: number,
): boolean => {
    const key = `${groupIndex}-${itemIndex}`
    const item = menuGroups[groupIndex]?.items[itemIndex]

    const hasActiveChild =
        item?.subItems?.some((subItem) =>
            isActive(subItem.path),
        ) ?? false

    return (
        openSubmenu.value === key ||
        hasActiveChild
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

const startTransition = (element: Element): void => {
    const htmlElement = element as HTMLElement

    htmlElement.style.height = 'auto'

    const height = htmlElement.scrollHeight

    htmlElement.style.height = '0px'

    void htmlElement.offsetHeight

    htmlElement.style.height = `${height}px`
}

const endTransition = (element: Element): void => {
    const htmlElement = element as HTMLElement

    htmlElement.style.height = ''
}
</script>