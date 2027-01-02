// A list for one day. The date is like 2027-01-02, with no time or time zone.
export type DailyList = {
    id: number;
    date: string;
};

// A task on a daily list, with its description or null when it has none. The
// template it was copied from is null once that is deleted.
export type Task = {
    id: number;
    task_template_id: number | null;
    name: string;
    description: string | null;
    is_done: boolean;
};
