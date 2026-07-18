import type {
    BusinessCurrency,
} from '@/types/business'

export interface BusinessSettingsBusiness {
    id: number
    name: string
    slug: string
    email: string | null
    phone: string | null
    address: string | null
    currency: BusinessCurrency
    logo: string | null
    logo_url: string | null
}

export interface BusinessSettingsCurrencyOption {
    value: BusinessCurrency
    label: string
}

export interface BusinessSettingsForm {
    _method: 'put'
    name: string
    email: string
    phone: string
    address: string
    currency: BusinessCurrency
    logo: File | null
}

export interface BusinessSettingsPageProps {
    business: BusinessSettingsBusiness
    currencyOptions:
        BusinessSettingsCurrencyOption[]
}