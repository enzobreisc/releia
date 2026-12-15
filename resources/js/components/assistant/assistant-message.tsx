import { Markdown } from '@/components/markdown';
import type { AssistantBook, AssistantProposal } from '@/types';
import { BookCardList } from './book-card-list';
import { ProposalList } from './proposal-list';
import { ToolChips } from './tool-chips';

export function AssistantMessage({
    text,
    tools,
    books,
    proposals,
}: {
    text: string;
    tools: string[];
    books: AssistantBook[];
    proposals: AssistantProposal[];
}) {
    return (
        <div className="flex flex-col gap-3">
            {tools.length > 0 && <ToolChips labels={tools} />}
            <Markdown source={text} untrusted />
            <BookCardList books={books} />
            {proposals.length > 0 && <ProposalList proposals={proposals} />}
        </div>
    );
}
