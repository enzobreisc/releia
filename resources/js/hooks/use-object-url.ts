import { useEffect, useState } from 'react';

export function useObjectUrl(file: Blob | null): string | null {
    const [url, setUrl] = useState<string | null>(null);

    useEffect(() => {
        if (file === null) {
            setUrl(null);

            return;
        }

        const objectUrl = URL.createObjectURL(file);
        setUrl(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);

    return url;
}
