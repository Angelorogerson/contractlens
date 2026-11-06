import { useEffect, useRef, useState } from 'react';

/**
 * Meldet einmalig, sobald ein Element in den sichtbaren Bereich kommt (IntersectionObserver).
 * Bei Reduced Motion oder ohne Observer gilt das Element sofort als sichtbar.
 */
export function useInView<T extends Element>(rootMargin = '0px 0px -15% 0px') {
    const ref = useRef<T>(null);
    const [inView, setInView] = useState(false);

    useEffect(() => {
        const el = ref.current;

        if (!el) {
            return;
        }

        if (
            !('IntersectionObserver' in window) ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            setInView(true);

            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry?.isIntersecting) {
                    setInView(true);
                    observer.disconnect();
                }
            },
            { rootMargin },
        );
        observer.observe(el);

        return () => observer.disconnect();
    }, [rootMargin]);

    return { ref, inView };
}
