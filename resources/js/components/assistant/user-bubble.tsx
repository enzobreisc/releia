export function UserBubble({ text }: { text: string }) {
    return (
        <p className="max-w-[78%] self-end rounded-md bg-elevated px-4.5 py-3 text-body leading-relaxed font-semibold whitespace-pre-wrap inset-ring inset-ring-border">
            {text}
        </p>
    );
}
