import { createInertiaApp } from '@inertiajs/react';
import { MotionConfig } from 'motion/react';
import type { ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import type { Root } from 'react-dom/client';
import PublicLayout from '@/components/public/public-layout';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { useFlashToast } from '@/hooks/use-flash-toast';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Letterward AI';

declare global {
    interface Window {
        __letterwardInertiaRoot?: Root;
        __letterwardInertiaRootElement?: HTMLElement;
    }
}

function AppProviders({ children }: { children: ReactNode }) {
    useFlashToast();

    return (
        <MotionConfig reducedMotion="user">
            <TooltipProvider delayDuration={0}>
                {children}
                <Toaster />
            </TooltipProvider>
        </MotionConfig>
    );
}

// This sets light / dark mode before React renders anything theme-aware.
initializeTheme();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name === 'error':
                return PublicLayout;
            case name.startsWith('public/'):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('super-admin/auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
    setup({ el, App, props }) {
        const rootElement = el as HTMLElement;

        if (window.__letterwardInertiaRootElement !== rootElement) {
            window.__letterwardInertiaRoot = createRoot(rootElement);
            window.__letterwardInertiaRootElement = rootElement;
        }

        window.__letterwardInertiaRoot?.render(
            <AppProviders>
                <App {...props} />
            </AppProviders>,
        );
    },
});
