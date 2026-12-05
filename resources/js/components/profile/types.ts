export type PinnedBook = {
    id: number;
    title: string;
    authors: string;
    genre: string | null;
    cover_url: string | null;
    rating: number | null;
};

export type ActivityItem =
    | {
          type: 'finished';
          book_id: number;
          title: string;
          date: string;
          rating: number | null;
      }
    | {
          type: 'session';
          book_id: number;
          title: string;
          date: string;
          pages: number;
      }
    | {
          type: 'added';
          book_id: number | null;
          title: string | null;
          date: string;
          count: number;
      }
    | { type: 'reread'; book_id: number; title: string; date: string };

export type Reader = { name: string | null; bio: string | null };

export type ProfileGoals = {
    yearly: number | null;
    daily: number | null;
};

export type PinOption = { id: number; title: string };

export type GoogleBooksKeyStatus = {
    saved_ending: string | null;
    has_environment_key: boolean;
};
