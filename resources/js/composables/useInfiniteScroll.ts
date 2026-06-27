import { onBeforeUnmount, onMounted } from 'vue';
import type { Ref } from 'vue';

/**
 * Observes a sentinel element and invokes the callback when it scrolls into
 * view. Used by both visual pages for infinite loading.
 */
export function useInfiniteScroll(
    sentinel: Ref<HTMLElement | null>,
    onIntersect: () => void,
) {
    let observer: IntersectionObserver | null = null;

    onMounted(() => {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    onIntersect();
                }
            },
            { rootMargin: '400px' },
        );

        if (sentinel.value) {
            observer.observe(sentinel.value);
        }
    });

    onBeforeUnmount(() => observer?.disconnect());
}
