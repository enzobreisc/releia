import { PinnedSection } from '@/components/profile/pinned-section';
import { ProfileHeader } from '@/components/profile/profile-header';
import { ReaderTotals } from '@/components/profile/reader-totals';
import type {
    PinnedBook,
    PinOption,
    ProfileTotals,
    Reader,
    YearSummary,
} from '@/components/profile/types';
import { YearSection } from '@/components/profile/year-section';
import { EditProfileDialog } from '@/components/profile/edit-profile-dialog';
import type { CalendarDay, SpineBook } from '@/types';
import { useState } from 'react';

type ProfileProps = {
    reader: Reader;
    since: string;
    totals: ProfileTotals;
    pinned: PinnedBook[];
    pin_options: PinOption[];
    pin_limit: number;
    years: number[];
    year: number;
    year_books: SpineBook[];
    year_goal: number | null;
    calendar: CalendarDay[];
    year_summary: YearSummary;
};

export default function Profile({
    reader,
    since,
    totals,
    pinned,
    pin_options,
    pin_limit,
    years,
    year,
    year_books,
    year_goal,
    calendar,
    year_summary,
}: ProfileProps) {
    const [isEditing, setIsEditing] = useState(false);

    return (
        <div className="flex flex-col gap-10">
            <ProfileHeader
                reader={reader}
                since={since}
                onEdit={() => setIsEditing(true)}
            />
            <ReaderTotals totals={totals} />
            <PinnedSection
                pinned={pinned}
                options={pin_options}
                limit={pin_limit}
            />
            <YearSection
                years={years}
                year={year}
                books={year_books}
                goal={year_goal}
                calendar={calendar}
                summary={year_summary}
            />
            {isEditing && (
                <EditProfileDialog
                    reader={reader}
                    onClose={() => setIsEditing(false)}
                />
            )}
        </div>
    );
}
