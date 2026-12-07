/* Build a link to the same page with some query values changed. */
export type Query = Record<
    string,
    string | number | boolean | null | undefined
>;

export function withQuery(base: string, query: Query): string {
    const origin =
        typeof window === 'undefined'
            ? 'http://localhost'
            : window.location.origin;
    const url = new URL(base, origin);

    for (const [key, value] of Object.entries(query)) {
        if (
            value === null ||
            value === undefined ||
            value === '' ||
            value === false
        ) {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, String(value === true ? 1 : value));
        }
    }

    url.searchParams.delete('page');

    return url.pathname + url.search;
}

export function currentPath(pageUrl: string): string {
    return pageUrl.split('?')[0];
}
