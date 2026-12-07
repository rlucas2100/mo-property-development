import type { Directive } from 'vue';
import type {
    Badges,
    ReadingSettings,
    SharedAnalytics,
    SharedUser,
    SiteInfo,
} from '@/types/app';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            site: SiteInfo;
            auth: { user: SharedUser | null };
            reading: ReadingSettings | null;
            readingDefaults: ReadingSettings;
            badges: Badges | null;
            features: { claude: boolean; stripe: boolean } | null;
            sidebarOpen: boolean;
            analytics: SharedAnalytics;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }
}
