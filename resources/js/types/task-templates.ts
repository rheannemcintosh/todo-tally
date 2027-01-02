// A task template, with its description or null when it has none, and whether
// it is added to every new daily list.
export type TaskTemplate = {
    id: number;
    name: string;
    description: string | null;
    is_every_day: boolean;
};
