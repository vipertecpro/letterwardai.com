export type PaginatedData<T> = {
    data: T[];
    current_page: number;
    first_page_url: string | null;
    from: number | null;
    last_page: number;
    last_page_url: string | null;
    links: {
        url: string | null;
        label: string;
        active: boolean;
    }[];
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};

export type WorkspaceSettings = {
    id: number;
    name: string;
    slug: string;
    company_email?: string | null;
    company_phone?: string | null;
    company_website?: string | null;
    country_code?: string | null;
    currency_code?: string | null;
    billing_email?: string | null;
    billing_country_code?: string | null;
    billing_currency_code?: string | null;
    billing_name?: string | null;
    status: string;
    plan_name: string;
    company_profile_completed_at?: string | null;
};
