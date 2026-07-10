import * as React from 'react';
import { ArrowDown } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';

type MessageScrollerContextValue = {
    viewportRef: React.RefObject<HTMLDivElement | null>;
    autoScroll?: boolean;
    scrollState: MessageScrollerState;
    registerViewport: (node: HTMLDivElement | null) => void;
    scrollToEnd: (behavior?: ScrollBehavior) => void;
    scrollToStart: (behavior?: ScrollBehavior) => void;
    scrollToMessage: (
        messageId: string | number,
        behavior?: ScrollBehavior,
    ) => boolean;
};

type MessageScrollerState = {
    start: boolean;
    end: boolean;
    atStart: boolean;
    atEnd: boolean;
    canScroll: boolean;
    currentAnchorId: string | null;
    visibleMessageIds: string[];
};

const initialScrollState: MessageScrollerState = {
    start: false,
    end: false,
    atStart: true,
    atEnd: true,
    canScroll: false,
    currentAnchorId: null,
    visibleMessageIds: [],
};

const MessageScrollerContext =
    React.createContext<MessageScrollerContextValue | null>(null);

function MessageScrollerProvider({
    autoScroll = false,
    defaultScrollPosition = 'end',
    preserveScrollOnPrepend = true,
    children,
}: React.PropsWithChildren<{
    autoScroll?: boolean;
    defaultScrollPosition?: 'start' | 'end' | 'last-anchor';
    preserveScrollOnPrepend?: boolean;
}>) {
    const viewportRef = React.useRef<HTMLDivElement | null>(null);
    const shouldFollowOutputRef = React.useRef(true);
    const hasSetInitialPositionRef = React.useRef(false);
    const pendingScrollTargetRef = React.useRef<{
        messageId: string;
        behavior: ScrollBehavior;
    } | null>(null);
    const firstItemSnapshotRef = React.useRef<{
        messageId: string;
        offsetTop: number;
    } | null>(null);
    const [viewportNode, setViewportNode] =
        React.useState<HTMLDivElement | null>(null);
    const [scrollState, setScrollState] =
        React.useState<MessageScrollerState>(initialScrollState);

    const updateScrollState = React.useCallback(() => {
        const viewport = viewportRef.current;

        if (!viewport) {
            setScrollState(initialScrollState);

            return;
        }

        const threshold = 2;
        const start = viewport.scrollTop > threshold;
        const end =
            viewport.scrollTop + viewport.clientHeight <
            viewport.scrollHeight - threshold;
        const viewportRect = viewport.getBoundingClientRect();
        const anchorLine =
            viewportRect.top + Math.min(96, viewport.clientHeight * 0.35);
        const items = Array.from(
            viewport.querySelectorAll<HTMLElement>(
                '[data-slot="message-scroller-item"][data-message-id]',
            ),
        );
        const visibleMessageIds: string[] = [];
        let currentAnchorId: string | null = null;

        for (const item of items) {
            const messageId = item.dataset.messageId;

            if (!messageId) {
                continue;
            }

            const itemRect = item.getBoundingClientRect();
            const isVisible =
                itemRect.bottom > viewportRect.top &&
                itemRect.top < viewportRect.bottom;

            if (isVisible) {
                visibleMessageIds.push(messageId);
            }

            if (
                item.dataset.scrollAnchor === 'true' &&
                itemRect.top <= anchorLine
            ) {
                currentAnchorId = messageId;
            }
        }

        if (!currentAnchorId) {
            currentAnchorId =
                visibleMessageIds.find((messageId) => {
                    const item = viewport.querySelector<HTMLElement>(
                        `[data-message-id="${CSS.escape(messageId)}"][data-scroll-anchor="true"]`,
                    );

                    return Boolean(item);
                }) ?? null;
        }

        const nextState: MessageScrollerState = {
            start,
            end,
            atStart: !start,
            atEnd: !end,
            canScroll: start || end,
            currentAnchorId,
            visibleMessageIds,
        };

        shouldFollowOutputRef.current = !end;

        setScrollState((previousState) => {
            if (
                previousState.start === nextState.start &&
                previousState.end === nextState.end &&
                previousState.currentAnchorId === nextState.currentAnchorId &&
                previousState.visibleMessageIds.join('|') ===
                    nextState.visibleMessageIds.join('|')
            ) {
                return previousState;
            }

            return nextState;
        });
    }, []);

    const scrollToEnd = React.useCallback(
        (behavior: ScrollBehavior = 'smooth') => {
            const viewport = viewportRef.current;

            if (!viewport) {
                return;
            }

            shouldFollowOutputRef.current = true;
            viewport.scrollTo({
                top: viewport.scrollHeight,
                behavior,
            });
            window.requestAnimationFrame(updateScrollState);
        },
        [updateScrollState],
    );

    const scrollToStart = React.useCallback(
        (behavior: ScrollBehavior = 'smooth') => {
            const viewport = viewportRef.current;

            if (!viewport) {
                return;
            }

            shouldFollowOutputRef.current = false;
            viewport.scrollTo({ top: 0, behavior });
            window.requestAnimationFrame(updateScrollState);
        },
        [updateScrollState],
    );

    const scrollToMountedMessage = React.useCallback(
        (messageId: string | number, behavior: ScrollBehavior = 'smooth') => {
            const viewport = viewportRef.current;

            if (!viewport) {
                return false;
            }

            const item = viewport.querySelector<HTMLElement>(
                `[data-message-id="${CSS.escape(String(messageId))}"]`,
            );

            if (!item) {
                return false;
            }

            item.dataset.jumpHighlight = 'true';
            window.setTimeout(() => {
                delete item.dataset.jumpHighlight;
            }, 1300);

            shouldFollowOutputRef.current = false;
            viewport.scrollTo({
                top: item.offsetTop,
                behavior,
            });
            window.requestAnimationFrame(updateScrollState);

            return true;
        },
        [updateScrollState],
    );

    const scrollToMessage = React.useCallback(
        (messageId: string | number, behavior: ScrollBehavior = 'smooth') => {
            const viewport = viewportRef.current;

            if (!viewport || !hasSetInitialPositionRef.current) {
                pendingScrollTargetRef.current = {
                    messageId: String(messageId),
                    behavior,
                };

                return true;
            }

            return scrollToMountedMessage(messageId, behavior);
        },
        [scrollToMountedMessage],
    );

    const registerViewport = React.useCallback(
        (node: HTMLDivElement | null) => {
            viewportRef.current = node;
            setViewportNode(node);
        },
        [],
    );

    const captureFirstItemSnapshot = React.useCallback(() => {
        const viewport = viewportRef.current;

        if (!viewport) {
            firstItemSnapshotRef.current = null;

            return;
        }

        const firstItem = viewport.querySelector<HTMLElement>(
            '[data-slot="message-scroller-item"][data-message-id]',
        );
        const messageId = firstItem?.dataset.messageId;

        firstItemSnapshotRef.current =
            firstItem && messageId
                ? {
                      messageId,
                      offsetTop: firstItem.offsetTop,
                  }
                : null;
    }, []);

    React.useLayoutEffect(() => {
        if (!viewportNode) {
            return;
        }

        let animationFrame = 0;

        const requestUpdate = () => {
            window.cancelAnimationFrame(animationFrame);
            animationFrame = window.requestAnimationFrame(updateScrollState);
        };

        viewportNode.addEventListener('scroll', requestUpdate, {
            passive: true,
        });
        window.addEventListener('resize', requestUpdate);
        requestUpdate();

        return () => {
            window.cancelAnimationFrame(animationFrame);
            viewportNode.removeEventListener('scroll', requestUpdate);
            window.removeEventListener('resize', requestUpdate);
        };
    }, [updateScrollState, viewportNode]);

    React.useLayoutEffect(() => {
        const viewport = viewportRef.current;

        if (!viewport) {
            return;
        }

        if (!hasSetInitialPositionRef.current) {
            hasSetInitialPositionRef.current = true;

            if (defaultScrollPosition === 'start') {
                viewport.scrollTo({ top: 0 });
            } else if (defaultScrollPosition === 'last-anchor') {
                const anchors = viewport.querySelectorAll<HTMLElement>(
                    '[data-slot="message-scroller-item"][data-scroll-anchor="true"]',
                );
                const lastAnchor = anchors.item(anchors.length - 1);

                if (lastAnchor) {
                    viewport.scrollTo({ top: lastAnchor.offsetTop });
                } else {
                    viewport.scrollTo({ top: viewport.scrollHeight });
                }
            } else {
                viewport.scrollTo({ top: viewport.scrollHeight });
            }
        } else if (preserveScrollOnPrepend && !shouldFollowOutputRef.current) {
            const snapshot = firstItemSnapshotRef.current;
            const previousFirstItem =
                snapshot &&
                viewport.querySelector<HTMLElement>(
                    `[data-message-id="${CSS.escape(snapshot.messageId)}"]`,
                );

            if (previousFirstItem) {
                const offsetDelta =
                    previousFirstItem.offsetTop - snapshot.offsetTop;

                if (offsetDelta > 0) {
                    viewport.scrollTop += offsetDelta;
                }
            }
        } else if (autoScroll && shouldFollowOutputRef.current) {
            viewport.scrollTo({ top: viewport.scrollHeight });
        }

        if (pendingScrollTargetRef.current) {
            const pendingTarget = pendingScrollTargetRef.current;

            if (
                scrollToMountedMessage(
                    pendingTarget.messageId,
                    pendingTarget.behavior,
                )
            ) {
                pendingScrollTargetRef.current = null;
            }
        }

        captureFirstItemSnapshot();
        window.requestAnimationFrame(updateScrollState);
    }, [
        autoScroll,
        captureFirstItemSnapshot,
        children,
        defaultScrollPosition,
        preserveScrollOnPrepend,
        scrollToMountedMessage,
        updateScrollState,
    ]);

    return (
        <MessageScrollerContext.Provider
            value={{
                viewportRef,
                autoScroll,
                scrollState,
                registerViewport,
                scrollToEnd,
                scrollToStart,
                scrollToMessage,
            }}
        >
            {children}
        </MessageScrollerContext.Provider>
    );
}

function useMessageScroller() {
    const context = React.useContext(MessageScrollerContext);

    if (!context) {
        throw new Error(
            'useMessageScroller must be used within MessageScrollerProvider.',
        );
    }

    return context;
}

function useMessageScrollerScrollable() {
    return useMessageScroller().scrollState;
}

function useMessageScrollerVisibility() {
    const { currentAnchorId, visibleMessageIds } =
        useMessageScroller().scrollState;

    return { currentAnchorId, visibleMessageIds };
}

function MessageScroller({
    className,
    ...props
}: React.ComponentProps<'div'>) {
    const context = useMessageScroller();
    const { canScroll, start, end } = context.scrollState;

    return (
        <div
            data-slot="message-scroller"
            data-scrollable={canScroll}
            data-scrollable-start={start}
            data-scrollable-end={end}
            className={cn(
                'group/message-scroller relative flex size-full min-h-0 flex-col overflow-hidden',
                className,
            )}
            {...props}
        />
    );
}

const MessageScrollerViewport = React.forwardRef<
    HTMLDivElement,
    React.ComponentProps<'div'>
>(function MessageScrollerViewport({ className, ...props }, forwardedRef) {
    const context = useMessageScroller();

    return (
        <div
            data-slot="message-scroller-viewport"
            ref={(node) => {
                context.registerViewport(node);

                if (typeof forwardedRef === 'function') {
                    forwardedRef(node);
                } else if (forwardedRef) {
                    forwardedRef.current = node;
                }
            }}
            role="region"
            aria-label="Messages"
            tabIndex={0}
            data-scrollable={context.scrollState.canScroll}
            data-at-start={context.scrollState.atStart}
            data-at-end={context.scrollState.atEnd}
            className={cn(
                'size-full min-h-0 min-w-0 overflow-y-auto overscroll-contain',
                className,
            )}
            {...props}
        />
    );
});

function MessageScrollerContent({
    className,
    ...props
}: React.ComponentProps<'div'>) {
    return (
        <div
            data-slot="message-scroller-content"
            role="log"
            aria-relevant="additions"
            className={cn('flex min-h-full flex-col', className)}
            {...props}
        />
    );
}

function MessageScrollerItem({
    className,
    scrollAnchor = false,
    messageId,
    ...props
}: React.ComponentProps<'div'> & {
    scrollAnchor?: boolean;
    messageId?: string | number;
}) {
    return (
        <div
            data-slot="message-scroller-item"
            data-scroll-anchor={scrollAnchor}
            data-message-id={messageId}
            className={cn('min-w-0 shrink-0', className)}
            {...props}
        />
    );
}

function MessageScrollerButton({
    direction = 'end',
    className,
    children,
    variant = 'secondary',
    size = 'icon-sm',
    ...props
}: React.ComponentProps<typeof Button> & {
    direction?: 'start' | 'end';
}) {
    const context = useMessageScroller();
    const isActive =
        direction === 'end'
            ? context.scrollState.end
            : context.scrollState.start;

    return (
        <Button
            {...props}
            data-slot="message-scroller-button"
            data-direction={direction}
            data-active={isActive}
            type="button"
            variant={variant}
            size={size}
            tabIndex={isActive ? props.tabIndex : -1}
            aria-hidden={!isActive}
            className={cn(
                'absolute right-4 bottom-4 border bg-background shadow-sm transition data-[active=false]:pointer-events-none data-[active=false]:opacity-0',
                className,
            )}
            onClick={(event) => {
                props.onClick?.(event);

                if (direction === 'end') {
                    context.scrollToEnd();
                } else {
                    context.scrollToStart();
                }
            }}
        >
            {children ?? (
                <>
                    <ArrowDown data-icon="inline-start" />
                    <span className="sr-only">
                        {direction === 'end'
                            ? 'Scroll to end'
                            : 'Scroll to start'}
                    </span>
                </>
            )}
        </Button>
    );
}

export {
    MessageScrollerProvider,
    MessageScroller,
    MessageScrollerViewport,
    MessageScrollerContent,
    MessageScrollerItem,
    MessageScrollerButton,
    useMessageScroller,
    useMessageScrollerScrollable,
    useMessageScrollerVisibility,
};
