/*
 * The human check of the member registration page (SEC-14), loaded by Filament only where it is drawn. The provider script comes only
 * with the widget; the token goes to the Livewire component, which verifies it on the server. No imports, so no bundling step.
 */
let scriptPromise = null;

const loadScript = (url) => {
    scriptPromise ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = url;
        script.async = true;
        script.addEventListener('load', () => resolve(window.turnstile));
        script.addEventListener('error', reject);
        document.head.append(script);
    });

    return scriptPromise;
};

export default function turnstileField({ siteKey, scriptUrl }) {
    return {
        widgetId: null,

        async init() {
            try {
                const turnstile = await loadScript(scriptUrl);

                this.widgetId = turnstile.render(this.$el, {
                    sitekey: siteKey,
                    callback: (token) => this.$wire.set('turnstileToken', token, false),
                    'expired-callback': () => this.$wire.set('turnstileToken', '', false),
                });
            } catch {
                this.$wire.set('turnstileToken', '', false);
            }
        },

        reset() {
            if (this.widgetId !== null) {
                window.turnstile.reset(this.widgetId);
            }
        },

        destroy() {
            if (this.widgetId !== null) {
                window.turnstile?.remove(this.widgetId);
            }
        },
    };
}
