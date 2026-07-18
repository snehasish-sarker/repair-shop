export type RepairJobPartInventoryStatus =
    | 'active'
    | 'inactive'

export interface RepairJobInventoryItemOption {
    id: number
    name: string
    sku: string | null
    barcode: string | null
    category: string | null
    brand: string | null
    unit: string
    cost_price: string
    selling_price: string
    quantity: string
    reorder_level: string
    status: RepairJobPartInventoryStatus
}

export interface RepairJobPart {
    id: number
    inventory_item_id: number | null
    part_name: string
    part_sku: string | null
    part_barcode: string | null
    part_category: string | null
    part_brand: string | null
    part_unit: string
    part_description: string | null
    quantity: string
    cost_price: string
    selling_price: string
    discount: string
    subtotal: string
    total: string
    notes: string | null
    inventory_item_exists: boolean
    available_quantity: string | null
    inventory_status: RepairJobPartInventoryStatus | null
}

export interface RepairJobPartForm {
    inventory_item_id: number | null
    quantity: string
    selling_price: string
    discount: string
    notes: string
}

export interface RepairJobPartUpdateForm {
    quantity: string
    selling_price: string
    discount: string
    notes: string
}

export interface RepairJobTotals {
    services_total: string
    parts_subtotal: string
    parts_discount: string
    parts_total: string
    complete_total: string
}