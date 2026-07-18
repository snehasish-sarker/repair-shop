import type {
    PaginatedData,
} from './pagination'

export type RepairJobStatus =
    | 'pending'
    | 'diagnosing'
    | 'waiting_for_approval'
    | 'approved'
    | 'in_progress'
    | 'waiting_for_parts'
    | 'completed'
    | 'delivered'
    | 'cancelled'

export type RepairJobPriority =
    | 'low'
    | 'normal'
    | 'high'
    | 'urgent'

export interface RepairJobOption<
    TValue extends string = string,
> {
    label: string
    value: TValue
}

export type RepairJobStatusOption =
    RepairJobOption<RepairJobStatus>

export type RepairJobPriorityOption =
    RepairJobOption<RepairJobPriority>

export interface RepairJobCustomerOption {
    id: number
    name: string
    phone: string | null
    email: string | null
}

export interface RepairJobDeviceOption {
    id: number
    customer_id: number
    device_type: string
    display_name: string
    serial_number: string | null
    imei: string | null
}

export interface RepairJobStaffOption {
    id: number
    name: string
    email: string
}

export interface RepairJobCustomer {
    id: number
    name: string
    phone: string | null
    email: string | null
}

export interface RepairJobDevice {
    id: number
    device_type: string
    display_name: string
    serial_number: string | null
    imei: string | null
}

export interface RepairJobAssignedStaff {
    id: number
    name: string
    email: string
}

export interface RepairJobServiceOption {
    id: number
    name: string
    code: string | null
    description: string | null
    default_price: string
}

export interface RepairJobServiceLine {
    id: number
    service_id: number | null
    service_name: string
    service_code: string | null
    description: string | null
    quantity: number
    unit_price: string
    subtotal: string
    discount_amount: string
    total_amount: string
    notes: string | null
}

export interface RepairJobServiceTotals {
    subtotal: string
    discount: string
    total: string
}

export interface RepairJobServiceForm {
    service_id: number | null
    quantity: number
    unit_price: string
    discount_amount: string
    description: string
    notes: string
}

export interface RepairJobListItem {
    id: number
    job_number: string
    customer: RepairJobCustomer
    device: RepairJobDevice
    assigned_staff: RepairJobAssignedStaff | null
    status: RepairJobStatus
    status_label: string
    priority: RepairJobPriority
    priority_label: string
    reported_issue: string
    estimated_cost: string | null
    final_cost: string | null
    expected_completion_at: string | null
    created_at: string | null
}

export interface RepairJobDetail {
    id: number
    job_number: string
    customer_id: number
    device_id: number
    assigned_to: number | null
    status: RepairJobStatus
    priority: RepairJobPriority
    reported_issue: string
    diagnosis: string | null
    work_notes: string | null
    completion_notes: string | null
    estimated_cost: string | null
    final_cost: string | null
    expected_completion_at: string | null
}

export interface RepairJobForm {
    customer_id: number | null
    device_id: number | null
    assigned_to: number | null
    status: RepairJobStatus
    priority: RepairJobPriority
    reported_issue: string
    diagnosis: string
    work_notes: string
    completion_notes: string
    estimated_cost: string
    final_cost: string
    expected_completion_at: string
}

export interface RepairJobFilters {
    search: string
    status: RepairJobStatus | null
    priority: RepairJobPriority | null
    customer_id: number | null
    assigned_to: number | null
    per_page: number
}

export interface RepairJobFormPageProps {
    customers: RepairJobCustomerOption[]
    devices: RepairJobDeviceOption[]
    staff: RepairJobStaffOption[]
    statuses: RepairJobStatusOption[]
    priorities: RepairJobPriorityOption[]
}

export interface RepairJobCreatePageProps
    extends RepairJobFormPageProps {
}

export interface RepairJobEditPageProps
    extends RepairJobFormPageProps {
    repairJob: RepairJobDetail
    services: RepairJobServiceOption[]
    repairJobServices: RepairJobServiceLine[]
    serviceTotals: RepairJobServiceTotals
}

export interface RepairJobIndexPageProps {
    repairJobs: PaginatedRepairJobs
    customers: RepairJobCustomerOption[]
    staff: RepairJobStaffOption[]
    statuses: RepairJobStatusOption[]
    priorities: RepairJobPriorityOption[]
    filters: RepairJobFilters
}

export type PaginatedRepairJobs =
    PaginatedData<RepairJobListItem>