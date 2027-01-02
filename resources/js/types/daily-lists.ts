// A list for one day. The date is like 2027-01-02, with no time or time zone.
export type DailyList = {
    id: number;
    date: string;
};

// A task on a daily list, with its description or null when it has none.
export type Task = {
    id: number;
    name: string;
    description: string | null;
};
