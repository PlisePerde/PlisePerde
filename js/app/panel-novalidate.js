/**
 * Every panel and account form is checked on the server with Turkish sentences. Without `novalidate` the browser stops the
 * submit first with its own bubble in the browser's language (T5-v3: "Please fill out this field").
 */
// Panel scripts are classic (non-module) files that share one global scope, so the code stays inside its own function scope.
(() => {
    const mark = () => {
        document.querySelectorAll('form:not([novalidate])').forEach((form) => form.setAttribute('novalidate', ''));
    };

    let pending = false;

    // Forms arrive late (modals, lazy pages) and are redrawn by Livewire, so every change of the page is looked at, once per frame.
    new MutationObserver(() => {
        if (pending) {
            return;
        }

        pending = true;
        requestAnimationFrame(() => {
            pending = false;
            mark();
        });
    }).observe(document.documentElement, { childList: true, subtree: true });

    mark();
})();
