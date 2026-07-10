import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef } from 'react';
import { toast } from 'sonner';
import type { FlashMessages, FlashToast } from '@/types/ui';

type ValidationErrors = Record<string, string | string[] | undefined>;

const flashMessageKeys = [
    ['success', 'success'],
    ['status', 'success'],
    ['message', 'info'],
    ['info', 'info'],
    ['warning', 'warning'],
    ['error', 'error'],
] as const;

function isFlashToast(value: unknown): value is FlashToast {
    if (!value || typeof value !== 'object') {
        return false;
    }

    const data = value as Partial<FlashToast>;

    return (
        typeof data.message === 'string' &&
        ['success', 'info', 'warning', 'error'].includes(data.type ?? '')
    );
}

function normalizeFlashToasts(flash: FlashMessages | undefined): FlashToast[] {
    if (!flash) {
        return [];
    }

    const toasts: FlashToast[] = [];

    if (isFlashToast(flash.toast)) {
        toasts.push(flash.toast);
    }

    flashMessageKeys.forEach(([key, type]) => {
        const message = flash[key];

        if (typeof message === 'string' && message.trim() !== '') {
            toasts.push({ type, message });
        }
    });

    return toasts;
}

function firstValidationMessage(errors: ValidationErrors): string | null {
    const messages = Object.values(errors)
        .flatMap((error) => (Array.isArray(error) ? error : [error]))
        .filter(
            (error): error is string =>
                typeof error === 'string' && error.trim() !== '',
        );

    if (messages.length === 0) {
        return null;
    }

    if (messages.length === 1) {
        return messages[0];
    }

    return `${messages[0]} Fix ${messages.length - 1} more highlighted field${messages.length === 2 ? '' : 's'}.`;
}

function initialFlashMessages(): FlashMessages | undefined {
    const pageData = document.getElementById('app')?.dataset.page;

    if (!pageData) {
        return undefined;
    }

    try {
        const page = JSON.parse(pageData) as {
            flash?: FlashMessages;
            props?: {
                flash?: FlashMessages;
            };
        };

        return page.flash ?? page.props?.flash;
    } catch {
        return undefined;
    }
}

export function useFlashToast(): void {
    const shownToastKeys = useRef(new Set<string>());

    const showToast = useCallback((data: FlashToast): void => {
        const key = `${data.type}:${data.message}`;

        if (shownToastKeys.current.has(key)) {
            return;
        }

        shownToastKeys.current.add(key);
        toast[data.type](data.message);
    }, []);

    useEffect(() => {
        normalizeFlashToasts(initialFlashMessages()).forEach(showToast);
    }, [showToast]);

    useEffect(() => {
        const unsubscribeFlash = router.on('flash', (event) => {
            const flash = event.detail.flash as FlashMessages | undefined;

            normalizeFlashToasts(flash).forEach(showToast);
        });

        const unsubscribeError = router.on('error', (event) => {
            const message = firstValidationMessage(
                event.detail.errors as ValidationErrors,
            );

            if (message) {
                showToast({ type: 'error', message });
            }
        });

        const unsubscribeHttpException = router.on('httpException', (event) => {
            const { status } = event.detail.response;
            const message =
                status === 419
                    ? 'Your session expired. Please refresh and try again.'
                    : 'Something went wrong. Please try again.';

            showToast({ type: status === 419 ? 'warning' : 'error', message });
        });

        const unsubscribeNetworkError = router.on('networkError', () => {
            showToast({
                type: 'error',
                message:
                    'Network connection failed. Please check your connection and try again.',
            });
        });

        return () => {
            unsubscribeFlash();
            unsubscribeError();
            unsubscribeHttpException();
            unsubscribeNetworkError();
        };
    }, [showToast]);
}
