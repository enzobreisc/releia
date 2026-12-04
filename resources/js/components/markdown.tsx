import ReactMarkdown from 'react-markdown';
import { cn } from '@/lib/utils';

/**
 * Markdown for notes. Raw HTML in the text is not rendered (react-markdown's default),
 * so typed content never becomes markup on screen.
 */
export function Markdown({
    source,
    className,
}: {
    source: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'text-body text-text [&_a]:text-link [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-primary [&_blockquote]:pl-3 [&_blockquote]:text-muted [&_code]:text-caption [&_h1]:mb-2 [&_h1]:font-display [&_h1]:text-title [&_h1]:font-extrabold [&_h2]:mb-2 [&_h2]:font-display [&_h2]:text-title [&_h2]:font-extrabold [&_h3]:mb-2 [&_h3]:font-bold [&_li]:ml-5 [&_li]:list-disc [&_ol>li]:list-decimal [&_p]:mb-3 [&_p:last-child]:mb-0',
                className,
            )}
        >
            <ReactMarkdown>{source}</ReactMarkdown>
        </div>
    );
}
