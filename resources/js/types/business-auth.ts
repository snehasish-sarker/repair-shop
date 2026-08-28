export interface AuthenticatedAdmin {
    id: number
    name: string
    email: string
    phone: string | null
}

export type BusinessUserType = 'owner' | 'staff'

export type BusinessUserStatus =
    | 'active'
    | 'inactive'
    | 'suspended'

export interface AuthenticatedBusinessUser {
    id: number
    business_id: number
    name: string
    email: string
    phone: string | null
    user_type: BusinessUserType
    status: BusinessUserStatus
}

export interface AuthenticatedBusiness {
    id: number
    name: string
    slug: string
    status: 'active' | 'inactive'
}

export interface BusinessAuth {
    admin: AuthenticatedAdmin | null
    user: AuthenticatedBusinessUser | null
    business: AuthenticatedBusiness | null
    is_owner: boolean
    permissions: string[]
}

export interface BusinessPageProps {
    auth: BusinessAuth
}
