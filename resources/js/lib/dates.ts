// Dates here are days such as 2027-01-02, not moments in time. They are always
// read and written in the user's own time zone, as new Date('2027-01-02') would
// be the day before for anyone west of Greenwich.

function toIsoDate(date: Date): string {
    const year = String(date.getFullYear()).padStart(4, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

// Today where the user is, or the first day after it that isn't taken.
export function nextFreeDate(takenDates: string[]): string {
    const date = new Date();

    while (takenDates.includes(toIsoDate(date))) {
        date.setDate(date.getDate() + 1);
    }

    return toIsoDate(date);
}

// Such as "Saturday 2 January 2027". Browsers differ on whether a comma follows
// the day, so the parts are joined here.
export function formatDate(isoDate: string): string {
    const [year, month, day] = isoDate.split('-').map(Number);
    const parts = new Intl.DateTimeFormat('en-GB', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).formatToParts(new Date(year, month - 1, day));

    return parts
        .filter(({ type }) => type !== 'literal')
        .map(({ value }) => value)
        .join(' ');
}
