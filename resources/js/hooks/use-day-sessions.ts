import { useEffect, useState } from 'react';
import { day as dayRoute } from '@/routes/sessions';
import type { DaySession } from '@/types';

type DaySessionsState =
    | { status: 'idle' }
    | { status: 'loading' }
    | { status: 'failed' }
    | { status: 'loaded'; sessions: DaySession[] };

/** Sessions read on a day (Y-m-d), fetched only once a day is picked. */
export function useDaySessions(date: string | null): DaySessionsState {
    const [state, setState] = useState<DaySessionsState>({ status: 'idle' });
    const [requested, setRequested] = useState<string | null>(null);

    if (date !== requested) {
        setRequested(date);
        setState(date === null ? { status: 'idle' } : { status: 'loading' });
    }

    useEffect(() => {
        if (date === null) {
            return;
        }

        let active = true;

        fetch(dayRoute.url(date), { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(
                        `Day sessions request failed: ${response.status}`,
                    );
                }

                return response.json();
            })
            .then(
                (sessions: DaySession[]) =>
                    active && setState({ status: 'loaded', sessions }),
            )
            .catch(() => active && setState({ status: 'failed' }));

        return () => {
            active = false;
        };
    }, [date]);

    return state;
}
