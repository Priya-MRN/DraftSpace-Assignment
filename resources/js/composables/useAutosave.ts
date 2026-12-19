import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

export type SaveState = 'saved' | 'unsaved' | 'saving' | 'error';

/**
 * Debounced, serial autosave.
 *
 * Only one request is in flight at a time, so an older save can never land
 * after a newer one. Changes made while a save is running are picked up by a
 * follow-up save as soon as it finishes.
 */
export function useAutosave<T>(save: (payload: T) => Promise<void>, delay = 800) {
    const state = ref<SaveState>('saved');
    const error = ref<string | null>(null);

    let pending: T | undefined;
    let hasPending = false;
    let running = false;
    let timer: ReturnType<typeof setTimeout> | undefined;

    async function run(): Promise<void> {
        if (running || !hasPending) {
            return;
        }

        running = true;
        const payload = pending as T;
        hasPending = false;
        state.value = 'saving';

        try {
            await save(payload);
            error.value = null;
            state.value = hasPending ? 'unsaved' : 'saved';
        } catch (e) {
            // Keep the newest payload so "Retry" sends the latest content.
            if (!hasPending) {
                pending = payload;
                hasPending = true;
            }
            error.value = e instanceof Error ? e.message : 'Could not save.';
            state.value = 'error';
        } finally {
            running = false;
        }

        if (hasPending && state.value !== 'error') {
            void run();
        }
    }

    /** Queue a change; it is sent after `delay` ms without further changes. */
    function queue(payload: T): void {
        pending = payload;
        hasPending = true;
        if (state.value !== 'saving') {
            state.value = 'unsaved';
        }
        clearTimeout(timer);
        timer = setTimeout(run, delay);
    }

    /** Send any queued change now (Ctrl+S, Retry, leaving the page). */
    function flush(): Promise<void> {
        clearTimeout(timer);
        return run();
    }

    function warnBeforeUnload(event: BeforeUnloadEvent): void {
        if (state.value !== 'saved') {
            event.preventDefault();
        }
    }

    // In-app (Inertia) navigation does not fire beforeunload. Pending changes
    // are flushed on unmount, but if saving is failing the user must be asked.
    let stopNavigationGuard: (() => void) | undefined;

    // Switching tab, minimising or closing: save now instead of waiting for the
    // debounce, since the page may not get another chance.
    function saveWhenHidden(): void {
        if (document.visibilityState === 'hidden') {
            void flush();
        }
    }

    onMounted(() => {
        window.addEventListener('beforeunload', warnBeforeUnload);
        document.addEventListener('visibilitychange', saveWhenHidden);
        stopNavigationGuard = router.on('before', (event) => {
            const leavingPage = event.detail.visit.method === 'get' && !event.detail.visit.only.length;
            if (leavingPage && state.value === 'error' && !window.confirm('Your latest changes are not saved and will be lost. Leave anyway?')) {
                event.preventDefault();
            }
        });
    });
    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', warnBeforeUnload);
        document.removeEventListener('visibilitychange', saveWhenHidden);
        stopNavigationGuard?.();
        void flush();
    });

    return { state, error, queue, flush };
}
