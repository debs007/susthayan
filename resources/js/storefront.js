// Deliberately does NOT import or start Alpine here, unlike
// resources/js/app.js (the admin portal's entry). Livewire bundles and
// starts its own Alpine instance via @livewireScripts - importing a
// second copy here would double-initialize Alpine on every page.
//
// Everything below is progressive enhancement for the storefront's
// motion layer. Each effect is idempotent and re-run after every
// wire:navigate page swap and Livewire DOM update, and the CSS only
// hides "waiting to reveal" content once this script has marked the
// page with html.sf-js - so with JS off, everything is simply visible.

const root = document.documentElement;
root.classList.add('sf-js');
// Tells the layout's inline fallback that the motion layer is running
// (it un-hides everything if this script never arrives).
window.__sfMotion = true;

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const lerp = (a, b, t) => a + (b - a) * t;
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

/* ---------------------------------------------------------------------
 * Images: soft focus-in once loaded (img.sf-fade)
 * ------------------------------------------------------------------- */

function markLoaded(img) {
    img.classList.add('is-loaded');
}

function scanImages(scope = document) {
    scope.querySelectorAll('img.sf-fade:not(.is-loaded)').forEach((img) => {
        if (img.complete) {
            // Broken images count as "done" too, so the alt text shows.
            markLoaded(img);
        }
    });
}

// load/error don't bubble, but they do pass through the capture phase -
// one listener covers every image, including ones Livewire adds later.
document.addEventListener('load', (e) => {
    if (e.target instanceof HTMLImageElement && e.target.classList.contains('sf-fade')) {
        markLoaded(e.target);
    }
}, true);
document.addEventListener('error', (e) => {
    if (e.target instanceof HTMLImageElement && e.target.classList.contains('sf-fade')) {
        markLoaded(e.target);
    }
}, true);

/* ---------------------------------------------------------------------
 * Lists and sections: reveal on scroll with a stagger (.sf-reveal,
 * .sf-reveal-self)
 * ------------------------------------------------------------------- */

const revealObserver = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-in');
                revealObserver.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.06 })
    : null;

function indexChildren(list) {
    Array.from(list.children).forEach((child, i) => child.style.setProperty('--i', i));
}

function scanReveal(scope = document) {
    scope.querySelectorAll('.sf-reveal, .sf-reveal-self').forEach((el) => {
        if (el.classList.contains('sf-reveal')) {
            indexChildren(el);
        }
        if (el.classList.contains('is-in') || el.dataset.sfRevealBound) {
            return;
        }
        el.dataset.sfRevealBound = '1';
        if (! revealObserver || reducedMotion) {
            el.classList.add('is-in');
        } else {
            revealObserver.observe(el);
        }
    });
}

/* ---------------------------------------------------------------------
 * Spotlight: a soft light under the pointer on interactive cards
 * ------------------------------------------------------------------- */

const SPOT_SELECTOR = '.sf-card, [class*="hover:border-brand"]';

if (finePointer && ! reducedMotion) {
    document.addEventListener('pointermove', (e) => {
        const card = e.target instanceof Element ? e.target.closest(SPOT_SELECTOR) : null;
        if (! card) {
            return;
        }
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
        card.style.setProperty('--my', `${e.clientY - rect.top}px`);
    }, { passive: true });
}

/* ---------------------------------------------------------------------
 * Product image stage: interpolated hover-zoom, two-finger pinch with a
 * spring back, and a gentle 3D tilt (.sf-zoom, .sf-tilt)
 * ------------------------------------------------------------------- */

function bindZoom(stage) {
    if (stage.dataset.sfZoomBound) {
        return;
    }
    stage.dataset.sfZoomBound = '1';

    const tiltEl = stage.closest('.sf-tilt');
    const state = { x: 50, y: 50, s: 1, tx: 50, ty: 50, ts: 1, rx: 0, ry: 0, trx: 0, try: 0 };
    const pointers = new Map();
    let pinchStart = null;
    let raf = null;

    const apply = () => {
        stage.style.setProperty('--zx', `${state.x}%`);
        stage.style.setProperty('--zy', `${state.y}%`);
        stage.style.setProperty('--zs', state.s.toFixed(4));
        if (tiltEl) {
            tiltEl.style.setProperty('--rx', `${state.rx.toFixed(3)}deg`);
            tiltEl.style.setProperty('--ry', `${state.ry.toFixed(3)}deg`);
        }
    };

    // Each frame moves a fraction of the way to the target, so the image
    // glides after the pointer instead of snapping to it.
    const tick = () => {
        state.x = lerp(state.x, state.tx, 0.14);
        state.y = lerp(state.y, state.ty, 0.14);
        state.s = lerp(state.s, state.ts, pinchStart ? 0.35 : 0.12);
        state.rx = lerp(state.rx, state.trx, 0.1);
        state.ry = lerp(state.ry, state.try, 0.1);
        apply();
        const settled = Math.abs(state.x - state.tx) < 0.05 && Math.abs(state.y - state.ty) < 0.05
            && Math.abs(state.s - state.ts) < 0.001 && Math.abs(state.rx - state.trx) < 0.01
            && Math.abs(state.ry - state.try) < 0.01;
        raf = settled ? null : requestAnimationFrame(tick);
    };
    const kick = () => {
        if (reducedMotion) {
            Object.assign(state, { x: state.tx, y: state.ty, s: state.ts, rx: state.trx, ry: state.try });
            apply();
            return;
        }
        raf ??= requestAnimationFrame(tick);
    };

    const local = (e) => {
        const rect = stage.getBoundingClientRect();
        return {
            x: clamp(((e.clientX - rect.left) / rect.width) * 100, 0, 100),
            y: clamp(((e.clientY - rect.top) / rect.height) * 100, 0, 100),
        };
    };

    stage.addEventListener('pointerenter', (e) => {
        if (e.pointerType === 'mouse') {
            stage.style.cursor = 'zoom-in';
        }
    });

    stage.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'mouse') {
            const p = local(e);
            state.tx = p.x;
            state.ty = p.y;
            state.ts = Number(stage.dataset.zoom || 1.9);
            state.trx = (p.x - 50) / 50 * 4;
            state.try = (50 - p.y) / 50 * 4;
            kick();
            return;
        }
        if (! pointers.has(e.pointerId)) {
            return;
        }
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pointers.size === 2 && pinchStart) {
            const [a, b] = Array.from(pointers.values());
            const distance = Math.hypot(a.x - b.x, a.y - b.y);
            state.ts = clamp(pinchStart.scale * (distance / pinchStart.distance), 1, 3.5);
            const rect = stage.getBoundingClientRect();
            state.tx = clamp((((a.x + b.x) / 2 - rect.left) / rect.width) * 100, 0, 100);
            state.ty = clamp((((a.y + b.y) / 2 - rect.top) / rect.height) * 100, 0, 100);
            kick();
        }
    });

    stage.addEventListener('pointerleave', (e) => {
        if (e.pointerType === 'mouse') {
            state.ts = 1;
            state.trx = 0;
            state.try = 0;
            kick();
        }
    });

    // Touch: two fingers pinch the image; letting go springs it back.
    stage.addEventListener('pointerdown', (e) => {
        if (e.pointerType === 'mouse') {
            return;
        }
        pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pointers.size === 2) {
            const [a, b] = Array.from(pointers.values());
            pinchStart = { distance: Math.max(Math.hypot(a.x - b.x, a.y - b.y), 1), scale: state.s };
        }
    });
    const release = (e) => {
        pointers.delete(e.pointerId);
        if (pointers.size < 2 && pinchStart) {
            pinchStart = null;
            state.ts = 1;
            state.tx = 50;
            state.ty = 50;
            kick();
        }
    };
    stage.addEventListener('pointerup', release);
    stage.addEventListener('pointercancel', release);
}

function scanZoom(scope = document) {
    scope.querySelectorAll('.sf-zoom').forEach(bindZoom);
}

/* ---------------------------------------------------------------------
 * Numbers that count up to their value when they come into view
 * ([data-count-to], e.g. the price on the product page)
 * ------------------------------------------------------------------- */

const formatInr = (value, decimals) => value.toLocaleString('en-IN', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
});

// A number with a data-count-key (e.g. the cart total) remembers where
// it was, so a change glides from the old value to the new one instead
// of restarting from zero.
const lastCounts = new Map();

function runCount(el) {
    const target = Number(el.dataset.countTo);
    if (! Number.isFinite(target)) {
        return;
    }
    const decimals = (el.dataset.countTo.split('.')[1] || '').length;
    const prefix = el.dataset.countPrefix || '';
    const key = el.dataset.countKey;
    const from = key && lastCounts.has(key) ? lastCounts.get(key) : 0;
    if (key) {
        lastCounts.set(key, target);
    }
    if (reducedMotion || from === target) {
        el.textContent = prefix + formatInr(target, decimals);
        return;
    }
    const duration = key ? 600 : 900;
    const start = performance.now();
    const step = (now) => {
        const t = clamp((now - start) / duration, 0, 1);
        const eased = 1 - Math.pow(1 - t, 3);
        el.textContent = prefix + formatInr(from + (target - from) * eased, decimals);
        if (t < 1) {
            requestAnimationFrame(step);
        }
    };
    requestAnimationFrame(step);
}

function scanCounters(scope = document) {
    scope.querySelectorAll('[data-count-to]:not([data-sf-counted])').forEach((el) => {
        el.dataset.sfCounted = '1';
        runCount(el);
    });
}

/* ---------------------------------------------------------------------
 * Page transitions for wire:navigate: the current page dims while the
 * next one loads, then the new content rises in (CSS on `main > *`).
 * ------------------------------------------------------------------- */

let leavingTimer = null;
document.addEventListener('livewire:navigate', () => {
    root.classList.add('sf-leaving');
    // Never leave the page dimmed if a navigation is cancelled or fails.
    clearTimeout(leavingTimer);
    leavingTimer = setTimeout(() => root.classList.remove('sf-leaving'), 4000);
});
document.addEventListener('livewire:navigated', () => {
    root.classList.remove('sf-leaving');
    // wire:navigate swaps in a brand-new <body>, so the observer has to
    // follow it.
    observeBody();
    scanAll();
});

/* ---------------------------------------------------------------------
 * Wiring
 * ------------------------------------------------------------------- */

function scanAll(scope = document) {
    scanImages(scope);
    scanReveal(scope);
    scanZoom(scope);
    scanCounters(scope);
}

// Livewire morphs (filters, cart updates, booking steps) add elements
// without a navigation event - pick those up too, batched per frame.
let pending = false;
const mutationObserver = new MutationObserver(() => {
    if (pending) {
        return;
    }
    pending = true;
    requestAnimationFrame(() => {
        pending = false;
        scanAll();
    });
});

function observeBody() {
    mutationObserver.disconnect();
    mutationObserver.observe(document.body, { childList: true, subtree: true });
}

function start() {
    scanAll();
    observeBody();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
} else {
    start();
}
