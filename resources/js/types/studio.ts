export type StudioChannel = {
    id: number;
    name: string;
    slug: string;
};

export type StudioProject = {
    id: number;
    name: string;
    description?: string | null;
    target_platform?: string | null;
    tone?: string | null;
    status: string;
    current_step: string;
    created_at?: string | null;
    updated_at?: string | null;
    deleted_at?: string | null;
    channels?: StudioChannel[];
    generated_images_count?: number;
    generated_videos_count?: number;
    generated_posts_count?: number;
};

export type StudioOptions = {
    channels: StudioChannel[];
    target_platforms: string[];
    tones: string[];
    stages: Array<{
        value: string;
        label: string;
    }>;
};

export type Paginator<T> = {
    current_page: number;
    data: T[];
    first_page_url: string;
    from: number | null;
    last_page: number;
    last_page_url: string;
    links: Array<{
        active: boolean;
        label: string;
        page?: number | null;
        url: string | null;
    }>;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number | null;
    total: number;
};
