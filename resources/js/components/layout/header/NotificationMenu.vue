<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'

interface NotificationItem {
    id: number
    userName: string
    userImage: string
    action: string
    project: string
    type: string
    time: string
    status: 'online' | 'offline'
}

const dropdownOpen = ref(false)
const notifying = ref(true)
const dropdownRef = ref<HTMLElement | null>(null)

const notifications = ref<NotificationItem[]>([
    {
        id: 1,
        userName: 'Terry Franci',
        userImage: '/images/user/user-02.jpg',
        action: 'requests permission to change',
        project: 'Project - Nganter App',
        type: 'Project',
        time: '5 min ago',
        status: 'online',
    },
    {
        id: 2,
        userName: 'Terry Franci',
        userImage: '/images/user/user-03.jpg',
        action: 'requests permission to change',
        project: 'Project - Nganter App',
        type: 'Project',
        time: '5 min ago',
        status: 'offline',
    },
    {
        id: 3,
        userName: 'Terry Franci',
        userImage: '/images/user/user-04.jpg',
        action: 'requests permission to change',
        project: 'Project - Nganter App',
        type: 'Project',
        time: '5 min ago',
        status: 'online',
    },
    {
        id: 4,
        userName: 'Terry Franci',
        userImage: '/images/user/user-05.jpg',
        action: 'requests permission to change',
        project: 'Project - Nganter App',
        type: 'Project',
        time: '5 min ago',
        status: 'online',
    },
])

const toggleDropdown = (): void => {
    dropdownOpen.value = !dropdownOpen.value
    notifying.value = false
}

const closeDropdown = (): void => {
    dropdownOpen.value = false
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

const handleItemClick = (event: MouseEvent): void => {
    event.preventDefault()
    closeDropdown()
}

const handleViewAllClick = (): void => {
    closeDropdown()
}

onMounted(() => {
    document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
})
</script>