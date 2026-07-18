import type {
    PaginatedData,
} from './pagination'

export type DeviceStatus =
    | 'active'
    | 'inactive'

export interface DeviceCustomer {
    id: number
    name: string
    phone: string | null
    email: string | null
}

export interface DeviceCustomerOption {
    id: number
    name: string
    phone: string | null
    email: string | null
}

export interface DeviceListItem {
    id: number
    customer: DeviceCustomer
    device_type: string
    brand: string | null
    model: string | null
    display_name: string
    serial_number: string | null
    imei: string | null
    color: string | null
    status: DeviceStatus
    created_at: string | null
}

export interface DeviceDetail {
    id: number
    customer_id: number
    device_type: string
    brand: string | null
    model: string | null
    serial_number: string | null
    imei: string | null
    color: string | null
    condition_notes: string | null
    accessories: string | null
    notes: string | null
    status: DeviceStatus
}

export interface DeviceForm {
    customer_id: number | null
    device_type: string
    brand: string
    model: string
    serial_number: string
    imei: string
    color: string
    condition_notes: string
    accessories: string
    notes: string
    status: DeviceStatus
}

export interface DeviceFilters {
    search: string
    status: DeviceStatus | null
    customer_id: number | null
    device_type: string
    per_page: number
}

export interface DeviceIndexPageProps {
    devices: PaginatedDevices
    customers: DeviceCustomerOption[]
    deviceTypes: string[]
    filters: DeviceFilters
}

export type PaginatedDevices =
    PaginatedData<DeviceListItem>