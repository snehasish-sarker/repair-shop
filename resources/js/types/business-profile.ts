import type { BusinessUserType } from '@/types/business-auth'

export interface BusinessProfile {
    id: number
    name: string
    email: string
    phone: string | null
    user_type: BusinessUserType
}

export interface BusinessProfilePageProps {
    profile: BusinessProfile
}

export interface BusinessProfileForm {
    name: string
    email: string
    phone: string
}

export interface BusinessProfilePasswordForm {
    current_password: string
    password: string
    password_confirmation: string
}
