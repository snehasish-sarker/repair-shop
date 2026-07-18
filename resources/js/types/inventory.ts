import type {
    PaginatedData,
} from './pagination'

export type InventoryItemStatus =
    | 'active'
    | 'inactive'

export type InventoryStockFilter =
    | 'in_stock'
    | 'low_stock'
    | 'out_of_stock'

export interface InventoryOption<
    TValue extends string = string,
> {
    label: string
    value: TValue
}

export type InventoryStatusOption =
    InventoryOption<InventoryItemStatus>

export type InventoryStockOption =
    InventoryOption<InventoryStockFilter>

export interface InventoryItemListItem {
    id: number
    name: string
    sku: string | null
    barcode: string | null
    category: string | null
    brand: string | null
    unit: string
    description: string | null
    cost_price: string
    selling_price: string
    quantity: string
    reorder_level: string
    status: InventoryItemStatus
    is_low_stock: boolean
    is_out_of_stock: boolean
    stock_value: string
    potential_revenue: string
    created_at: string | null
}

export interface InventoryItemDetail {
    id: number
    name: string
    sku: string | null
    barcode: string | null
    category: string | null
    brand: string | null
    unit: string
    description: string | null
    cost_price: string
    selling_price: string
    quantity: string
    reorder_level: string
    status: InventoryItemStatus
}

export interface InventoryItemForm {
    name: string
    sku: string
    barcode: string
    category: string
    brand: string
    unit: string
    description: string
    cost_price: string
    selling_price: string
    quantity: string
    reorder_level: string
    status: InventoryItemStatus
}

export interface InventoryFilters {
    search: string
    status: InventoryItemStatus | null
    category: string | null
    stock: InventoryStockFilter | null
    per_page: number
}

export interface InventorySummary {
    total_items: number
    active_items: number
    low_stock_items: number
    out_of_stock_items: number
    stock_value: string
}

export interface InventoryFormPageProps {
    categories: string[]
    statuses: InventoryStatusOption[]
}

export interface InventoryCreatePageProps
    extends InventoryFormPageProps {
}

export interface InventoryEditPageProps
    extends InventoryFormPageProps {
    inventoryItem: InventoryItemDetail
}

export interface InventoryIndexPageProps {
    inventoryItems: PaginatedInventoryItems
    categories: string[]
    statuses: InventoryStatusOption[]
    stockOptions: InventoryStockOption[]
    summary: InventorySummary
    filters: InventoryFilters
}

export type PaginatedInventoryItems =
    PaginatedData<InventoryItemListItem>