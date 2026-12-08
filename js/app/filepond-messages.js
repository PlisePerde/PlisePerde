/**
 * The upload field of the panel (FilePond) prints its refusals from a language pack built into the vendor script: a file type
 * refusal lists raw MIME names in a broken sentence, and a refused upload says only that something went wrong. The refusal is
 * rewritten in place with the project's own sentences (TD-230, TD-236); the vendor script itself stays untouched.
 */
// Panel scripts are classic (non-module) files that share one global scope, so the code stays inside its own function scope.
(() => {
    const messages = () => window.filamentData?.['filepond-messages'] ?? {};

    const MIME_PATTERN = /[a-z]+\/[a-z0-9.+-]+/g;

    const typeLabel = (mime) => messages().types?.[mime] ?? mime;

    const listOf = (labels) => new Intl.ListFormat(document.documentElement.lang || 'tr', { type: 'disjunction' }).format(labels);

    const rewrite = (element) => {
        const { types_refused: typesRefused, upload_failed: uploadFailed, processing_error: processingError } = messages();
        const text = element.textContent.trim();

        if (element.classList.contains('filepond--file-status-sub') && typesRefused && (text.match(MIME_PATTERN) ?? []).length > 0) {
            const labels = [...new Set(text.match(MIME_PATTERN).map(typeLabel))];
            const next = typesRefused.replace(':types', listOf(labels));

            if (text !== next) {
                element.textContent = next;
            }
        } else if (element.classList.contains('filepond--file-status-main') && uploadFailed && text === processingError) {
            element.textContent = uploadFailed;
        }
    };

    const SELECTOR = '.filepond--file-status-main, .filepond--file-status-sub';

    const scan = (root) => {
        if (root.nodeType !== Node.ELEMENT_NODE) {
            root = root.parentElement;
        }

        root?.querySelectorAll?.(SELECTOR).forEach(rewrite);

        if (root?.matches?.(SELECTOR)) {
            rewrite(root);
        }
    };

    new MutationObserver((records) => records.forEach((record) => {
        scan(record.target);
        record.addedNodes.forEach(scan);
    })).observe(document.documentElement, { childList: true, subtree: true, characterData: true });
})();
