import ReactMarkdown, { type Components } from 'react-markdown';
import { cn } from '@/lib/utils';

type SyntaxNode = { type: string; value?: string; children?: SyntaxNode[] };

function readVisibleText(node: SyntaxNode | undefined): string {
    if (node === undefined) {
        return '';
    }

    if (node.type === 'text') {
        return node.value ?? '';
    }

    return (node.children ?? []).map(readVisibleText).join('');
}

function describeLink(text: string, href: string | undefined): string {
    if (!href || href === text) {
        return text;
    }

    return `${text} (${href})`;
}

/**
 * Images are never fetched: the webview has no CSP, so an image URL would let
 * the text leak data on render. Links are plain text because a native window
 * cannot open tabs; opening them needs a route that calls the Shell.
 */
const untrustedComponents: Components = {
    img: ({ alt }) => <span>{alt}</span>,
    a: ({ href, node }) => describeLink(readVisibleText(node), href),
};

/**
 * The URL is shown as written, so a `javascript:` link appears as text instead
 * of being blanked by react-markdown's default sanitizer.
 */
const keepUrlAsWritten = (url: string): string => url;

/**
 * Raw HTML in the text is not rendered (react-markdown's default). `untrusted`
 * is for text the model wrote, which may repeat instructions or text it read.
 */
export function Markdown({
    source,
    className,
    untrusted = false,
}: {
    source: string;
    className?: string;
    untrusted?: boolean;
}) {
    return (
        <div
            className={cn(
                'text-body text-text [&_a]:text-link [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-primary [&_blockquote]:pl-3 [&_blockquote]:text-muted [&_code]:text-caption [&_h1]:mb-2 [&_h1]:font-display [&_h1]:text-title [&_h1]:font-extrabold [&_h2]:mb-2 [&_h2]:font-display [&_h2]:text-title [&_h2]:font-extrabold [&_h3]:mb-2 [&_h3]:font-bold [&_li]:ml-5 [&_li]:list-disc [&_ol>li]:list-decimal [&_p]:mb-3 [&_p:last-child]:mb-0',
                className,
            )}
        >
            <ReactMarkdown
                components={untrusted ? untrustedComponents : undefined}
                urlTransform={untrusted ? keepUrlAsWritten : undefined}
            >
                {source}
            </ReactMarkdown>
        </div>
    );
}
