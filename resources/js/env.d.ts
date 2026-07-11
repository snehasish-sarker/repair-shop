/// <reference types="vite/client" />

import type { BusinessAuth } from '@/types/business-auth'

declare module '@inertiajs/core' {
    interface PageProps {
        auth: BusinessAuth
        flash?: {
            success?: string
            error?: string
        }
    }
}