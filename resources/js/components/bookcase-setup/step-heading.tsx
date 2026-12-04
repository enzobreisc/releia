export function StepHeading({
    title,
    description,
}: {
    title: string;
    description: string;
}) {
    return (
        <div className="flex flex-col items-center gap-2 text-center">
            <h1 className="font-display text-display font-extrabold">
                {title}
            </h1>
            <p className="max-w-110 text-body font-medium text-muted">
                {description}
            </p>
        </div>
    );
}
