import { useEffect, useState } from 'react';

/** Por debajo de 640 px la barra lateral se cambia por la barra inferior. */
const MOBILE_BREAKPOINT = 640;

export function useIsMobile() {
    const [isMobile, setIsMobile] = useState<boolean | undefined>(undefined);

    useEffect(() => {
        const mql = window.matchMedia(`(max-width: ${MOBILE_BREAKPOINT - 1}px)`);

        const onChange = () => {
            setIsMobile(window.innerWidth < MOBILE_BREAKPOINT);
        };

        mql.addEventListener('change', onChange);
        setIsMobile(window.innerWidth < MOBILE_BREAKPOINT);

        return () => mql.removeEventListener('change', onChange);
    }, []);

    return !!isMobile;
}

/** true desde 1024 px: ahí la barra lateral puede abrirse completa. */
export function useIsWide() {
    const [isWide, setIsWide] = useState(() => (typeof window !== 'undefined' ? window.innerWidth >= 1024 : true));

    useEffect(() => {
        const mql = window.matchMedia('(min-width: 1024px)');
        const onChange = () => setIsWide(mql.matches);

        mql.addEventListener('change', onChange);
        onChange();

        return () => mql.removeEventListener('change', onChange);
    }, []);

    return isWide;
}
