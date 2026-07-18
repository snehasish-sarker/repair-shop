import type {
    PaginatedData,
} from '@/types/pagination'

export type InventoryPurchaseStatus =
    | 'draft'
    | 'ordered'
    | 'partially_received'
    | 'received'
    | 'cancelled'

export interface InventoryPurchaseStatusOption {
    label: string
    value: InventoryPurchaseStatus
}

export interface InventoryPurchaseSupplierOption {
    id: number
    name: string
    contact_person: string | null
    phone: string | null
    email: string | null
}

export interface InventoryPurchaseUserSummary {
    id: number
    name: string
}

export interface InventoryPurchaseListItem {
    id: number
    purchase_number: string
    invoice_number: string | null
    supplier_id: number | null
    supplier_name: string
    status: InventoryPurchaseStatus
    status_label: string
    purchase_date: string | null
    expected_delivery_date: string | null
    subtotal: string
    discount: string
    tax: string
    shipping_cost: string
    total: string
    items_count: number
    ordered_quantity: string
    received_quantity: string
    created_by: InventoryPurchaseUserSummary | null
    received_by: InventoryPurchaseUserSummary | null
    received_at: string | null
    created_at: string | null
    is_editable: boolean
    is_receivable: boolean
    is_cancellable: boolean
}

export interface InventoryPurchaseDetails {
    id: number
    supplier_id: number | null
    purchase_number: string
    invoice_number: string | null
    supplier_name: string
    status: InventoryPurchaseStatus
    status_label: string
    purchase_date: string
    expected_delivery_date: string | null
    discount: string
    tax: string
    shipping_cost: string
    notes: string | null
    received_at: string | null
    cancelled_at: string | null
    is_editable: boolean
    is_receivable: boolean
    is_cancellable: boolean
}

export interface InventoryPurchaseInventoryItemOption {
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
    status: 'active' | 'inactive'
}

export interface InventoryPurchaseItemLine {
    id: number
    inventory_item_id: number | null
    item_name: string
    item_sku: string | null
    item_barcode: string | null
    item_category: string | null
    item_brand: string | null
    item_unit: string
    item_description: string | null
    quantity: string
    received_quantity: string
    remaining_quantity: string
    unit_cost: string
    discount: string
    subtotal: string
    total: string
    notes: string | null
    inventory_item_exists: boolean
    is_fully_received: boolean
    is_partially_received: boolean
}

export interface InventoryPurchaseTotals {
    subtotal: string
    discount: string
    tax: string
    shipping_cost: string
    total: string
}

export interface InventoryPurchaseCreateForm {
    supplier_id: number | null
    invoice_number: string
    purchase_date: string
    expected_delivery_date: string
    tax: string
    shipping_cost: string
    notes: string
}

export interface InventoryPurchaseEditForm {
    supplier_id: number | null
    invoice_number: string
    status: InventoryPurchaseStatus
    purchase_date: string
    expected_delivery_date: string
    discount: string
    tax: string
    shipping_cost: string
    notes: string
}

export interface InventoryPurchaseItemForm {
    inventory_item_id: number | null
    quantity: string
    unit_cost: string
    discount: string
    notes: string
}

export interface InventoryPurchaseItemUpdateForm {
    quantity: string
    unit_cost: string
    discount: string
    notes: string
}

export interface InventoryPurchaseFilters {
    search: string
    status: InventoryPurchaseStatus | null
    supplier_id: number | null
    date_from: string | null
    date_to: string | null
    per_page: number
}

export interface InventoryPurchaseIndexPageProps {
    purchases: PaginatedData<InventoryPurchaseListItem>
    suppliers: InventoryPurchaseSupplierOption[]
    statuses: InventoryPurchaseStatusOption[]
    filters: InventoryPurchaseFilters
}

export interface InventoryPurchaseCreatePageProps {
    suppliers: InventoryPurchaseSupplierOption[]
}

export interface InventoryPurchaseEditPageProps {
    purchase: InventoryPurchaseDetails
    suppliers: InventoryPurchaseSupplierOption[]
    statuses: InventoryPurchaseStatusOption[]
    inventoryItems: InventoryPurchaseInventoryItemOption[]
    purchaseItems: InventoryPurchaseItemLine[]
    purchaseTotals: InventoryPurchaseTotals
}