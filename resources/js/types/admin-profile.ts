export interface AdminProfile {
    id: number
    name: string
    email: string
    phone: string | null
}

export interface AdminProfilePageProps {
    profile: AdminProfile
}

export interface AdminProfileForm {
    name: string
    email: string
    phone: string
}

export interface AdminProfilePasswordForm {
    current_password: string
    password: string
    password_confirmation: string
}
