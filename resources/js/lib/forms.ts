/*
 * Tidy form values before sending: empty text becomes "nothing" (null), so
 * optional fields are cleared rather than saved as blanks, and boxes with one
 * item per line become lists.
 */
export function clean<T extends object>(
    data: T,
    lists: string[] = [],
): Record<string, unknown> {
    return Object.fromEntries(
        Object.entries(data).map(([key, value]) => {
            if (lists.includes(key) && typeof value === 'string') {
                return [
                    key,
                    value
                        .split('\n')
                        .map((line) => line.trim())
                        .filter(Boolean),
                ];
            }

            return [
                key,
                typeof value === 'string' && value.trim() === '' ? null : value,
            ];
        }),
    );
}

/* The first error the server sent for any of these fields, for forms whose boxes don't match the server's field names one to one. */
export function errorFor(errors: object, ...keys: string[]): string | null {
    const all = errors as Record<string, string | undefined>;

    for (const key of keys) {
        if (all[key]) {
            return all[key];
        }
    }

    return null;
}
