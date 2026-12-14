export const JSON_HEADERS = { Accept: 'application/json' };

const XSRF_COOKIE = 'XSRF-TOKEN';

/** Laravel expects the XSRF cookie echoed back in a header on requests made with fetch. */
export function xsrfHeaders(): Record<string, string> {
    return {
        ...JSON_HEADERS,
        'X-XSRF-TOKEN': xsrfToken(),
    };
}

export function jsonPostHeaders(): HeadersInit {
    return {
        ...xsrfHeaders(),
        'Content-Type': 'application/json',
    };
}

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith(`${XSRF_COOKIE}=`));

    return cookie === undefined
        ? ''
        : decodeURIComponent(cookie.slice(XSRF_COOKIE.length + 1));
}
