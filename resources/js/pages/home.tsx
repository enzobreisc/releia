import { Head } from '@inertiajs/react';
import { HomeHeader } from '@/components/home/home-header';
import { HomeSection } from '@/components/home/home-section';
import { NothingInProgress } from '@/components/home/nothing-in-progress';
import { OtherReadingRow } from '@/components/home/other-reading-row';
import { PaceRow } from '@/components/home/pace-row';
import { QueuePreview } from '@/components/home/queue-preview';
import { ReadingHero } from '@/components/home/reading-hero';
import { TodaySuggestion } from '@/components/home/today-suggestion';
import { WelcomePanel } from '@/components/home/welcome-panel';
import { YearCalendar } from '@/components/home/year-calendar';
import type { CalendarSummary } from '@/components/home/year-calendar';
import { useTranslation } from '@/hooks/use-translation';
import type {
    CalendarDay,
    HomeLiveSession,
    HomeReading,
    HomeToday,
    QueuedBook,
    Suggestion,
    YearGoal,
} from '@/types';

type HomeProps = {
    reader_name: string | null;
    is_library_empty: boolean;
    reading: HomeReading[];
    goal: YearGoal;
    today: HomeToday;
    live_session: HomeLiveSession | null;
    queue: QueuedBook[];
    calendar: CalendarDay[];
    calendar_summary: CalendarSummary;
    suggestion: Suggestion | null;
};

export default function Home({
    reader_name,
    is_library_empty: isLibraryEmpty,
    reading,
    goal,
    today,
    live_session: liveSession,
    queue,
    calendar,
    calendar_summary: calendarSummary,
    suggestion,
}: HomeProps) {
    const { t } = useTranslation();
    const [current, ...otherReadings] = reading;

    return (
        <div className="flex flex-col gap-9">
            <Head title={t('Início')} />
            <HomeHeader
                readerName={reader_name}
                streak={today.streak}
                liveSession={liveSession}
            />

            {isLibraryEmpty ? (
                <WelcomePanel />
            ) : (
                <>
                    <HomeSection>
                        {current ? (
                            <ReadingHero
                                item={current}
                                hasLiveSession={liveSession !== null}
                            />
                        ) : (
                            <NothingInProgress />
                        )}
                    </HomeSection>

                    {otherReadings.map((item) => (
                        <HomeSection key={item.reading_id}>
                            <OtherReadingRow item={item} />
                        </HomeSection>
                    ))}

                    <HomeSection>
                        <PaceRow reading={current} day={today} goal={goal} />
                    </HomeSection>

                    <HomeSection>
                        <YearCalendar
                            year={goal.year}
                            days={calendar}
                            summary={calendarSummary}
                        />
                    </HomeSection>

                    <div className="grid grid-cols-1 gap-9 border-t border-border pt-9 md:grid-cols-2">
                        <QueuePreview
                            queue={queue}
                            pagesPerDay={today.average}
                        />
                        {suggestion && (
                            <TodaySuggestion suggestion={suggestion} />
                        )}
                    </div>
                </>
            )}
        </div>
    );
}
