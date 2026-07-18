/// <reference types="vite/client" />

import type { BusinessAuth } from '@/types/business-auth'

declare module '@inertiajs/core' {
    interface PageProps {
        auth: BusinessAuth

        flash: {
            success: string | null
            error: string | null
            warning: string | null
            info: string | null
        }
    }
}