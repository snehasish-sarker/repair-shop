export interface Admin {
    id: number
    name: string
    email: string
    phone: string | null
}

export interface Auth {
    admin: Admin | null
}

export interface Flash {
    success: string | null
    error: string | null
    warning: string | null
    info: string | null
}

export interface PageProps {
    auth: Auth
    flash: Flash
    [key: string]: unknown
}