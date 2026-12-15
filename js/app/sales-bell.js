/**
 * The admin's sales bell: when the server reports a new order or a newly declared bank transfer (Livewire event "sales-bell"), the panel
 * rings a small service bell twice ("çın çın"), made with Web Audio so no sound file has to load. Browsers start audio only after a click
 * or key press on the page, so the first such gesture unlocks it; until then the trigger shows, in the warning colour, that one click is
 * needed. The trigger opens a menu to try the sound and to switch it off or on: pressing the trigger never mutes. Every switch and every
 * failed try is confirmed with a panel notification, so a muted or blocked bell is never mistaken for a broken one. The choice to mute is
 * kept in the browser, and a report already rung in another tab of the same browser does not ring again.
 * Plan: docs/06-panels/blueprints/admin-sales-bell.md.
 */
// Panel scripts are classic (non-module) files that share one global scope, so the code stays inside its own function scope.
(() => {
    const MUTE_KEY = 'sales-bell-muted';
    const RUNG_KEY = 'sales-bell-rung';
    // A small service bell struck twice. Each strike is a bundle of bell modes: pairs a few hertz apart beat against each other (the
    // trill of a ringing bell), inharmonic upper modes give the metal, a very high mode the sparkle, a low one a little body, and a short
    // burst of band-passed noise the hit of the clapper. Nearly all the energy sits between 2 and 6 kHz, where the ear is most
    // sensitive, so the bell cuts through without a compressor; LOUDNESS was measured offline to keep the peak just under full scale.
    const PITCH = 2490;
    const STRIKES = [
        { at: 0, level: 1 },
        { at: 0.18, level: 0.85 },
    ];
    const MODES = [
        { ratio: 1, detune: 0, gain: 0.3, decay: 1.6 },
        { ratio: 1, detune: 4.5, gain: 0.18, decay: 1.6 },
        { ratio: 1.47, detune: 0, gain: 0.1, decay: 0.8 },
        { ratio: 2.71, detune: 0, gain: 0.13, decay: 0.6 },
        { ratio: 2.71, detune: 9, gain: 0.08, decay: 0.6 },
        { ratio: 5.12, detune: 0, gain: 0.05, decay: 0.14 },
        { ratio: 0.5, detune: 0, gain: 0.06, decay: 0.5 },
    ];
    const CLICK = { frequency: 4500, q: 0.9, gain: 0.25, decay: 0.03 };
    const ATTACK = 0.002;
    const LOUDNESS = 1.1;
    // The ring is scheduled a little ahead, so a context that has only just resumed does not swallow the first strike.
    const LEAD = 0.05;
    const RING_SECONDS = Math.max(...STRIKES.map(({ at }) => at)) + Math.max(...MODES.map(({ decay }) => decay)) + 0.2;

    let context = null;
    let noise = null;
    // A browser that refuses storage (private mode, a blocked site) still rings; the choice then lasts for this page only.
    const memory = {};
    const read = (key) => {
        try {
            return localStorage.getItem(key);
        } catch {
            return memory[key] ?? null;
        }
    };
    const write = (key, value) => {
        memory[key] = value;
        try {
            localStorage.setItem(key, value);
        } catch {
            // The in-page copy above is enough.
        }
    };

    const muted = () => read(MUTE_KEY) === '1';
    // The script is loaded in every Filament panel: a page without the bell (sign-in, the customer panel, staff without the permission)
    // never starts audio.
    const hasBell = () => document.querySelector('[data-sales-bell]') !== null;

    const audio = () => {
        const Context = window.AudioContext ?? window.webkitAudioContext;

        if (context === null && Context) {
            context = new Context();
            // Safari suspends or interrupts a context on its own (the Mac sleeps, the speakers change): the trigger follows at once.
            context.addEventListener('statechange', () => render());
        }

        return context;
    };

    const unlock = () => {
        const ctx = audio();

        return ctx && ctx.state !== 'running' ? ctx.resume().catch(() => undefined) : Promise.resolve();
    };

    const clapper = (ctx) => {
        if (noise === null) {
            noise = ctx.createBuffer(1, Math.ceil(ctx.sampleRate * CLICK.decay * 2), ctx.sampleRate);
            const samples = noise.getChannelData(0);

            for (let index = 0; index < samples.length; index++) {
                samples[index] = Math.random() * 2 - 1;
            }
        }

        return noise;
    };

    const strike = (ctx, output, at, level) => {
        MODES.forEach(({ ratio, detune, gain, decay }) => {
            const oscillator = ctx.createOscillator();
            const envelope = ctx.createGain();
            oscillator.frequency.value = PITCH * ratio + detune;
            envelope.gain.setValueAtTime(0.0001, at);
            envelope.gain.exponentialRampToValueAtTime(gain * level, at + ATTACK);
            envelope.gain.exponentialRampToValueAtTime(0.0001, at + decay);
            oscillator.connect(envelope).connect(output);
            oscillator.start(at);
            oscillator.stop(at + decay + 0.05);
        });

        const hit = ctx.createBufferSource();
        const band = ctx.createBiquadFilter();
        const envelope = ctx.createGain();
        hit.buffer = clapper(ctx);
        band.type = 'bandpass';
        band.frequency.value = CLICK.frequency;
        band.Q.value = CLICK.q;
        envelope.gain.setValueAtTime(CLICK.gain * level, at);
        envelope.gain.exponentialRampToValueAtTime(0.0001, at + CLICK.decay);
        hit.connect(band).connect(envelope).connect(output);
        hit.start(at);
        hit.stop(at + CLICK.decay + 0.01);
    };

    const ring = async () => {
        const ctx = audio();

        if (!ctx) {
            return false;
        }

        await unlock();

        if (ctx.state !== 'running') {
            return false;
        }

        // A fresh output for every ring, released once the ring has faded: no node is carried from one ring to the next.
        const output = ctx.createGain();
        output.gain.value = LOUDNESS;
        output.connect(ctx.destination);
        const start = ctx.currentTime + LEAD;
        STRIKES.forEach(({ at, level }) => strike(ctx, output, start + at, level));
        window.setTimeout(() => output.disconnect(), (LEAD + RING_SECONDS) * 1000);

        return true;
    };

    // While open the panel lives at the end of <body> (see setOpen), so each bell is looked up in its root and in its panel.
    const panelOf = (menu) => (menu ? document.getElementById(menu.querySelector('[data-sales-bell-trigger]')?.getAttribute('aria-controls') ?? '') : null);
    const menuOf = (element) => {
        const panel = element?.closest('[data-sales-bell-panel]');

        return element?.closest('[data-sales-bell-menu]') ?? (panel ? document.querySelector(`[aria-controls="${panel.id}"]`)?.closest('[data-sales-bell-menu]') : null) ?? null;
    };

    const render = () => {
        document.querySelectorAll('[data-sales-bell]').forEach((root) => {
            const scopes = [root, panelOf(root.querySelector('[data-sales-bell-menu]'))].filter((scope) => scope && (scope === root || !root.contains(scope)));
            const all = (selector) => scopes.flatMap((scope) => [...scope.querySelectorAll(selector)]);
            const off = muted();
            const state = off ? 'off' : audio()?.state === 'running' ? 'on' : 'blocked';
            const label = { on: root.dataset.labelOn, off: root.dataset.labelOff, blocked: root.dataset.labelBlocked }[state];
            const trigger = root.querySelector('[data-sales-bell-trigger]');

            if (trigger) {
                trigger.dataset.state = state;
                trigger.setAttribute('aria-label', label);
                trigger.setAttribute('title', label);
            }

            all('[data-icon-on]').forEach((icon) => (icon.hidden = off));
            all('[data-icon-off]').forEach((icon) => (icon.hidden = !off));
            all('[data-sales-bell-status]').forEach((header) => (header.hidden = header.dataset.salesBellStatus !== state));
            all('[data-sales-bell-mute]').forEach((item) => (item.hidden = off));
            all('[data-sales-bell-unmute]').forEach((item) => (item.hidden = !off));
        });
    };

    // The menu is opened and closed here alone, on click: no mousedown toggle, no floating plugin, no Livewire morph can reach it.
    // The top bar clips whatever overflows it (Safari), which is why Filament teleports its own top-bar menus: the open panel
    // moves to the end of <body>, fixed under the trigger, and comes back into the bell when it closes.
    const setOpen = (menu, open) => {
        const panel = panelOf(menu);
        const trigger = menu?.querySelector('[data-sales-bell-trigger]');

        if (!panel || !trigger) {
            return;
        }

        if (open) {
            const box = trigger.getBoundingClientRect();
            panel.style.setProperty('--sales-bell-top', `${box.bottom}px`);
            panel.style.setProperty('--sales-bell-end', `${document.documentElement.clientWidth - box.right}px`);
            document.body.append(panel);
        } else if (panel.parentElement !== menu) {
            menu.append(panel);
        }

        panel.hidden = !open;
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    const closeMenus = (except = null) => document.querySelectorAll('[data-sales-bell-menu]').forEach((menu) => menu !== except && setOpen(menu, false));

    // A switch or a failed try is confirmed in words as well as by the colour of the trigger.
    const notify = (root, notice, icon, color) => {
        if (!root || typeof window.FilamentNotification !== 'function') {
            return;
        }

        new window.FilamentNotification().title(root.dataset[notice]).icon(icon).iconColor(color).send();
    };

    document.addEventListener('click', async (event) => {
        if (!hasBell()) {
            return;
        }

        const target = event.target instanceof Element ? event.target : null;
        const menu = menuOf(target);
        const root = menu?.closest('[data-sales-bell]') ?? target?.closest('[data-sales-bell]') ?? null;
        const command = target?.closest('[data-sales-bell-test], [data-sales-bell-mute], [data-sales-bell-unmute]') ?? null;

        closeMenus(menu);

        if (menu && target?.closest('[data-sales-bell-trigger]')) {
            setOpen(menu, panelOf(menu)?.hidden ?? false);
        }

        if (command) {
            setOpen(menu, false);
        }

        if (command?.hasAttribute('data-sales-bell-mute')) {
            write(MUTE_KEY, '1');
            render();
            notify(root, 'noticeOff', 'heroicon-o-speaker-x-mark', 'warning');

            return;
        }

        if (command) {
            // Trying the sound rings even while it is switched off; switching it on rings too. This click is the gesture the browser needs.
            const switchingOn = command.hasAttribute('data-sales-bell-unmute');

            if (switchingOn) {
                write(MUTE_KEY, '0');
            }

            const rang = await ring();
            render();

            if (!rang) {
                notify(root, 'noticeFailed', 'heroicon-o-exclamation-triangle', 'danger');
            } else if (switchingOn) {
                notify(root, 'noticeOn', 'heroicon-o-speaker-wave', 'success');
            }

            return;
        }

        await unlock();
        render();
    }, { capture: true });

    // Every key press may unlock again: Safari can suspend a running context later, and then only a new gesture starts it.
    document.addEventListener('keydown', (event) => {
        if (!hasBell()) {
            return;
        }

        const open = document.querySelector('[data-sales-bell-panel]:not([hidden])');

        if (event.key === 'Escape' && open) {
            const menu = menuOf(open);
            setOpen(menu, false);
            menu?.querySelector('[data-sales-bell-trigger]')?.focus();
        }

        unlock().then(render);
    }, { capture: true });

    window.addEventListener('sales-bell', async (event) => {
        const marker = String(event.detail?.marker ?? '');

        const rung = (read(RUNG_KEY) ?? '').split('\n');

        if (marker === '' || rung.includes(marker)) {
            return;
        }

        write(RUNG_KEY, [marker, ...rung].slice(0, 20).join('\n'));

        if (!muted()) {
            await ring();
        }

        render();
    });

    document.addEventListener('visibilitychange', render);
    document.addEventListener('livewire:navigate', () => closeMenus());
    window.addEventListener('resize', () => closeMenus());
    document.addEventListener('livewire:navigated', render);
    document.addEventListener('DOMContentLoaded', render);
})();
