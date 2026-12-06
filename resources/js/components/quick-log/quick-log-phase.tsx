import { DonePhase } from './done-phase';
import { EmptyPhase } from './empty-phase';
import { FinishedPhase } from './finished-phase';
import { FinishPhase } from './finish-phase';
import { IdlePhase } from './idle-phase';
import type { QuickLogView } from './quick-log-view';
import { RunningPhase } from './running-phase';
import type { AvailableBook } from './types';

export function QuickLogPhase({
    view,
    available,
    onStartFinishing,
    onCancelFinishing,
    onCloseSummary,
}: {
    view: QuickLogView;
    available: AvailableBook[];
    onStartFinishing: () => void;
    onCancelFinishing: () => void;
    onCloseSummary: () => void;
}) {
    switch (view.state) {
        case 'finished':
            return (
                <FinishedPhase saved={view.saved} onClose={onCloseSummary} />
            );
        case 'done':
            return <DonePhase saved={view.saved} onClose={onCloseSummary} />;
        case 'empty':
            return <EmptyPhase available={available} />;
        case 'idle':
            return (
                <IdlePhase
                    key={`${view.book.book_id}-${view.book.current_page}`}
                    book={view.book}
                />
            );
        case 'running':
            return (
                <RunningPhase
                    timer={view.timer}
                    book={view.book}
                    onStop={onStartFinishing}
                />
            );
        case 'finishing':
            return (
                <FinishPhase
                    timer={view.timer}
                    book={view.book}
                    onSaved={onCancelFinishing}
                    onCancel={onCancelFinishing}
                />
            );
    }
}
