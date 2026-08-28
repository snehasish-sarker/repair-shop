import type {
    AuthenticatedAdmin,
    AuthenticatedBusiness,
    AuthenticatedBusinessUser,
} from '@/types/business-auth'

export type Admin = AuthenticatedAdmin

export interface Auth {
    admin: AuthenticatedAdmin | null
    user: AuthenticatedBusinessUser | null
    business: AuthenticatedBusiness | null
    is_owner: boolean
    permissions: string[]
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
