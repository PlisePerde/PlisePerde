/**
 * A wide panel table scrolls sideways inside its own box. A box that holds nothing focusable cannot be scrolled with the keyboard
 * (WCAG 2.1.1, axe `scrollable-region-focusable`), so while it overflows it joins the tab order, and leaves it again when it fits.
 */
// Panel scripts are classic (non-module) files that share one global scope, so the code stays inside its own function scope.
(() => {
    const SELECTOR = '.fi-ta-content-ctn';
    const MARK = 'data-keyboard-scroll';

    const update = (box) => {
        if (box.scrollWidth > box.clientWidth) {
            box.setAttribute('tabindex', '0');
            box.setAttribute(MARK, '');
        } else if (box.hasAttribute(MARK)) {
            box.removeAttribute('tabindex');
            box.removeAttribute(MARK);
        }
    };

    const sizes = new ResizeObserver((entries) => entries.forEach((entry) => update(entry.target.closest(SELECTOR) ?? entry.target)));

    const scan = () => {
        document.querySelectorAll(SELECTOR).forEach((box) => {
            sizes.observe(box);

            if (box.firstElementChild !== null) {
                sizes.observe(box.firstElementChild);
            }

            update(box);
        });
    };

    let pending = false;

    // Tables arrive late (lazy widgets) and are redrawn by Livewire, so every change of the page is looked at, once per frame.
    new MutationObserver(() => {
        if (pending) {
            return;
        }

        pending = true;
        requestAnimationFrame(() => {
            pending = false;
            scan();
        });
    }).observe(document.documentElement, { childList: true, subtree: true });

    scan();
})();
