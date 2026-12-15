import { Markdown } from '@/components/markdown';
import type { AssistantProposal } from '@/types';
import { ProposalList } from './proposal-list';
import { ToolChips } from './tool-chips';

export function AssistantMessage({
    text,
    tools,
    proposals,
}: {
    text: string;
    tools: string[];
    proposals: AssistantProposal[];
}) {
    return (
        <div className="flex flex-col gap-3">
            {tools.length > 0 && <ToolChips labels={tools} />}
            <Markdown source={text} untrusted />
            {proposals.length > 0 && <ProposalList proposals={proposals} />}
        </div>
    );
}
