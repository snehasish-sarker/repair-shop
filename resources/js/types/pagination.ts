export interface PaginationMeta {
    current_page: number
    from: number | null
    last_page: number
    per_page: number
    to: number | null
    total: number
}

export interface PaginationLinks {
    previous: string | null
    next: string | null
}

export interface PaginatedData<T> {
    data: T[]
    meta: PaginationMeta
    links: PaginationLinks
}