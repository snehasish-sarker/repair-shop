import type {
    PaginatedData,
} from './pagination'

export type InventoryMovementType =
    | 'opening_stock'
    | 'stock_in'
    | 'stock_out'
    | 'adjustment_in'
    | 'adjustment_out'
    | 'purchase'
    | 'purchase_return'
    | 'repair_usage'
    | 'repair_return'

export type ManualInventoryMovementType =
    | 'stock_in'
    | 'stock_out'
    | 'adjustment_in'
    | 'adjustment_out'

export type InventoryMovementDirection =
    | 'in'
    | 'out'
    | 'none'

export type InventoryMovementDirectionFilter =
    | 'in'
    | 'out'

export interface InventoryMovementOption<
    TValue extends string = string,
> {
    label: string
    value: TValue
}

export type InventoryMovementTypeOption =
    InventoryMovementOption<InventoryMovementType>

export type ManualInventoryMovementTypeOption =
    InventoryMovementOption<
        ManualInventoryMovementType
    >

export type InventoryMovementDirectionOption =
    InventoryMovementOption<
        InventoryMovementDirectionFilter
    >

export interface InventoryMovementItem {
    id: number
    name: string
    sku: string | null
    barcode: string | null
    unit: string
    quantity: string
    cost_price: string
    selling_price: string
    reorder_level: string
    is_low_stock: boolean
    is_out_of_stock: boolean
}

export interface InventoryMovementCreator {
    id: number
    name: string
    email: string
}

export interface InventoryMovementListItem {
    id: number
    movement_type: InventoryMovementType
    movement_type_label: string
    direction: InventoryMovementDirection
    quantity_change: string
    absolute_quantity: string
    quantity_before: string
    quantity_after: string
    unit_cost: string | null
    total_cost: string | null
    reason: string | null
    notes: string | null
    reference_type: string | null
    reference_id: number | null
    occurred_at: string | null
    created_by: InventoryMovementCreator | null
}

export interface InventoryMovementForm {
    movement_type:
        | ManualInventoryMovementType
        | null

    quantity: string
    unit_cost: string
    reason: string
    notes: string
    occurred_at: string
}

export interface InventoryMovementFilters {
    movement_type:
        | InventoryMovementType
        | null

    direction:
        | InventoryMovementDirectionFilter
        | null

    date_from: string
    date_to: string
    per_page: number
}

export interface InventoryMovementsPageProps {
    inventoryItem: InventoryMovementItem

    movements:
        PaginatedInventoryMovements

    movementTypes:
        InventoryMovementTypeOption[]

    manualMovementTypes:
        ManualInventoryMovementTypeOption[]

    directionOptions:
        InventoryMovementDirectionOption[]

    filters:
        InventoryMovementFilters
}

export type PaginatedInventoryMovements =
    PaginatedData<InventoryMovementListItem>