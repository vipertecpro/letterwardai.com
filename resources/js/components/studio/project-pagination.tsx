import { router } from '@inertiajs/react';

import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import type { Paginator } from '@/types';

export function ProjectPagination({
    paginator,
}: {
    paginator: Paginator<unknown>;
}) {
    if (paginator.last_page <= 1) {
        return null;
    }

    const pageLinks = paginator.links.slice(1, -1);

    function visit(
        event: React.MouseEvent<HTMLAnchorElement>,
        url: string | null,
    ) {
        event.preventDefault();

        if (!url) {
            return;
        }

        router.visit(url, {
            preserveScroll: true,
            preserveState: true,
        });
    }

    return (
        <Pagination>
            <PaginationContent>
                <PaginationItem>
                    <PaginationPrevious
                        href={paginator.prev_page_url ?? '#'}
                        aria-disabled={!paginator.prev_page_url}
                        onClick={(event) =>
                            visit(event, paginator.prev_page_url)
                        }
                    />
                </PaginationItem>
                {pageLinks.map((link, index) =>
                    link.label.includes('...') ? (
                        <PaginationItem key={`ellipsis-${index}`}>
                            <PaginationEllipsis />
                        </PaginationItem>
                    ) : (
                        <PaginationItem key={link.label}>
                            <PaginationLink
                                href={link.url ?? '#'}
                                isActive={link.active}
                                onClick={(event) => visit(event, link.url)}
                            >
                                {link.label}
                            </PaginationLink>
                        </PaginationItem>
                    ),
                )}
                <PaginationItem>
                    <PaginationNext
                        href={paginator.next_page_url ?? '#'}
                        aria-disabled={!paginator.next_page_url}
                        onClick={(event) =>
                            visit(event, paginator.next_page_url)
                        }
                    />
                </PaginationItem>
            </PaginationContent>
        </Pagination>
    );
}
