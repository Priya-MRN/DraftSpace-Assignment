/**
 * Inertia restores a page from browser history (Back/Forward) with the props
 * it had when it was first visited, without asking the server. For an editor
 * that autosaves, those props are stale. Pages that care call
 * `consumeHistoryNavigation()` on mount and refetch when it returns true.
 */
let cameFromHistory = false;

export function trackHistoryNavigation(): void {
    window.addEventListener('popstate', () => (cameFromHistory = true));
}

export function consumeHistoryNavigation(): boolean {
    const value = cameFromHistory;
    cameFromHistory = false;
    return value;
}
