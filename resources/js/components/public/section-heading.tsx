type SectionHeadingProps = {
    eyebrow?: string;
    title: string;
    description?: string;
};

export function SectionHeading({
    eyebrow,
    title,
    description,
}: SectionHeadingProps) {
    return (
        <div className="mx-auto flex max-w-3xl flex-col items-center gap-4 text-center">
            {eyebrow && (
                <p className="text-sm font-medium text-muted-foreground">
                    {eyebrow}
                </p>
            )}
            <h2 className="text-3xl font-semibold tracking-tight text-balance md:text-4xl">
                {title}
            </h2>
            {description && (
                <p className="text-base leading-7 text-muted-foreground md:text-lg">
                    {description}
                </p>
            )}
        </div>
    );
}
