{{--
    A string of glowing C9 bulbs hanging in swags across the top of a section.
    Built in the browser so the swags always fit the width. Optional $class: positioning.
--}}
<div class="lights-string pointer-events-none {{ $class ?? 'absolute inset-x-0 top-0 z-10' }} h-16 overflow-visible" aria-hidden="true">
    <svg class="h-full w-full overflow-visible" xmlns="http://www.w3.org/2000/svg"></svg>
</div>

@pushOnce('scripts')
<style>
    /* Each bulb twinkles on its own clock; the glow breathes with it. */
    .lights-string .bulb-sway {
        transform-box: fill-box;
        transform-origin: 50% 0;
        animation: bulb-sway var(--sway-dur) ease-in-out var(--sway-delay) infinite alternate;
    }
    .lights-string .bulb-lit,
    .lights-string .bulb-glow {
        animation: bulb-twinkle var(--dur) ease-in-out var(--delay) infinite alternate;
    }
    .lights-string .bulb-glow { mix-blend-mode: screen; }
    .lights-string .bulb.is-flicker .bulb-lit,
    .lights-string .bulb.is-flicker .bulb-glow { animation: bulb-flicker .9s steps(1) 1; }

    @keyframes bulb-twinkle {
        0%, 35% { opacity: 1; }
        100% { opacity: .38; }
    }
    @keyframes bulb-flicker {
        0% { opacity: .2; } 20% { opacity: 1; } 35% { opacity: .3; } 55% { opacity: 1; } 70% { opacity: .5; } 100% { opacity: 1; }
    }
    @keyframes bulb-sway {
        from { transform: rotate(var(--sway-from)); }
        to { transform: rotate(var(--sway-to)); }
    }
    @media (prefers-reduced-motion: reduce) {
        .lights-string .bulb-sway,
        .lights-string .bulb-lit,
        .lights-string .bulb-glow { animation: none; }
    }
</style>
<script>
(function () {
    const SVG = 'http://www.w3.org/2000/svg';
    const COLORS = [
        { name: 'red', lit: '#FF4D4D', core: '#FFD6D0', dim: '#7A1616' },
        { name: 'gold', lit: '#FFC93C', core: '#FFF4CF', dim: '#7A5A0E' },
        { name: 'green', lit: '#3EDC77', core: '#D8FFE6', dim: '#145C2E' },
        { name: 'blue', lit: '#4AA8FF', core: '#DDEEFF', dim: '#143D6B' },
        { name: 'warm', lit: '#FFE7A8', core: '#FFFFFF', dim: '#7A6A45' },
    ];
    const rand = (min, max) => min + Math.random() * (max - min);
    const el = (tag, attrs = {}) => {
        const node = document.createElementNS(SVG, tag);
        for (const [key, value] of Object.entries(attrs)) { node.setAttribute(key, value); }
        return node;
    };

    function defs(uid) {
        const d = el('defs');
        COLORS.forEach((c) => {
            const glow = el('radialGradient', { id: `${uid}-glow-${c.name}` });
            glow.append(
                el('stop', { offset: '0%', 'stop-color': c.lit, 'stop-opacity': '.75' }),
                el('stop', { offset: '45%', 'stop-color': c.lit, 'stop-opacity': '.25' }),
                el('stop', { offset: '100%', 'stop-color': c.lit, 'stop-opacity': '0' }),
            );
            const glass = el('radialGradient', { id: `${uid}-glass-${c.name}`, cx: '.38', cy: '.4', r: '.75' });
            glass.append(
                el('stop', { offset: '0%', 'stop-color': c.core }),
                el('stop', { offset: '40%', 'stop-color': c.lit }),
                el('stop', { offset: '100%', 'stop-color': c.dim }),
            );
            d.append(glow, glass);
        });
        const socket = el('linearGradient', { id: `${uid}-socket`, x1: '0', x2: '1' });
        socket.append(
            el('stop', { offset: '0%', 'stop-color': '#0E2219' }),
            el('stop', { offset: '45%', 'stop-color': '#3B5E4B' }),
            el('stop', { offset: '100%', 'stop-color': '#0E2219' }),
        );
        d.append(socket);
        return d;
    }

    /** Point and slope on a quadratic curve. */
    function onCurve(p0, p1, p2, t) {
        const mt = 1 - t;
        return {
            x: mt * mt * p0.x + 2 * mt * t * p1.x + t * t * p2.x,
            y: mt * mt * p0.y + 2 * mt * t * p1.y + t * t * p2.y,
            angle: Math.atan2(2 * mt * (p1.y - p0.y) + 2 * t * (p2.y - p1.y), 2 * mt * (p1.x - p0.x) + 2 * t * (p2.x - p1.x)),
        };
    }

    function bulb(uid, color, point) {
        const outer = el('g', { class: 'bulb', transform: `translate(${point.x.toFixed(1)} ${point.y.toFixed(1)}) rotate(${(point.angle * 57.3 * 0.35).toFixed(1)})` });
        const sway = el('g', { class: 'bulb-sway' });
        const tilt = rand(-3, 3).toFixed(1);
        sway.style.setProperty('--sway-from', `${tilt - 4}deg`);
        sway.style.setProperty('--sway-to', `${+tilt + 4}deg`);
        sway.style.setProperty('--sway-dur', `${rand(2.6, 4.2).toFixed(2)}s`);
        sway.style.setProperty('--sway-delay', `${rand(-4, 0).toFixed(2)}s`);

        const timing = { '--dur': `${rand(1.1, 3.4).toFixed(2)}s`, '--delay': `${rand(-4, 0).toFixed(2)}s` };
        const glow = el('circle', { class: 'bulb-glow', cx: '0', cy: '15', r: '19', fill: `url(#${uid}-glow-${color.name})` });
        const unlit = el('path', { d: 'M-4.6 7.5C-6.6 11-6 16.5 0 22.5C6 16.5 6.6 11 4.6 7.5Z', fill: color.dim });
        const lit = el('path', { class: 'bulb-lit', d: 'M-4.6 7.5C-6.6 11-6 16.5 0 22.5C6 16.5 6.6 11 4.6 7.5Z', fill: `url(#${uid}-glass-${color.name})` });
        const shine = el('path', { d: 'M-2.6 10.5C-3.4 12.5-3.1 14.6-1.8 16.4', stroke: 'rgba(255,255,255,.65)', 'stroke-width': '1', fill: 'none', 'stroke-linecap': 'round' });
        [glow, lit].forEach((node) => Object.entries(timing).forEach(([k, v]) => node.style.setProperty(k, v)));

        const socket = el('rect', { x: '-3.4', y: '0', width: '6.8', height: '8', rx: '1.4', fill: `url(#${uid}-socket)` });
        const ridge = el('path', { d: 'M-3.4 3h6.8M-3.4 5.5h6.8', stroke: 'rgba(0,0,0,.35)', 'stroke-width': '.7' });

        sway.append(glow, unlit, lit, shine, socket, ridge);
        outer.append(sway);
        return outer;
    }

    function build(container) {
        const svg = container.querySelector('svg');
        const width = container.getBoundingClientRect().width;
        if (!width) { return; }
        const uid = 'sl' + Math.random().toString(36).slice(2, 7);

        svg.replaceChildren(defs(uid));
        svg.setAttribute('viewBox', `0 0 ${width} 64`);

        const swags = Math.max(3, Math.round(width / 150));
        const span = width / swags;
        const hookY = 3;
        const sag = Math.min(26, span * 0.17);
        const wires = el('g');
        const bulbs = el('g');
        let colorIndex = Math.floor(Math.random() * COLORS.length);

        for (let s = 0; s < swags; s++) {
            const p0 = { x: s * span, y: hookY };
            const p2 = { x: (s + 1) * span, y: hookY };
            const p1 = { x: (p0.x + p2.x) / 2, y: hookY + sag * 2 };

            // Two twisted strands read as a real light-string cord.
            wires.append(
                el('path', { d: `M${p0.x} ${p0.y}Q${p1.x} ${p1.y} ${p2.x} ${p2.y}`, stroke: '#0B1F16', 'stroke-width': '2.4', fill: 'none' }),
                el('path', { d: `M${p0.x} ${p0.y + 0.6}Q${p1.x} ${p1.y + 0.6} ${p2.x} ${p2.y + 0.6}`, stroke: '#2E5641', 'stroke-width': '.8', fill: 'none', 'stroke-dasharray': '3 2' }),
            );
            wires.append(el('circle', { cx: p0.x, cy: hookY, r: '2', fill: '#2E5641' }));

            const perSwag = span > 170 ? 5 : 4;
            for (let b = 0; b < perSwag; b++) {
                const t = (b + 0.5) / perSwag;
                bulbs.append(bulb(uid, COLORS[colorIndex++ % COLORS.length], onCurve(p0, p1, p2, t)));
            }
        }
        svg.append(wires, bulbs);
    }

    function start(container) {
        let lastWidth = 0;
        const rebuild = () => {
            const w = Math.round(container.getBoundingClientRect().width);
            if (w && w !== lastWidth) { lastWidth = w; build(container); }
        };
        rebuild();
        if ('ResizeObserver' in window) { new ResizeObserver(rebuild).observe(container); }

        // Now and then a bulb flickers, like a loose one in the string.
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setInterval(() => {
                if (document.hidden) { return; }
                const all = container.querySelectorAll('.bulb');
                const pick = all[Math.floor(Math.random() * all.length)];
                if (!pick) { return; }
                pick.classList.remove('is-flicker');
                void pick.getBoundingClientRect();
                pick.classList.add('is-flicker');
                setTimeout(() => pick.classList.remove('is-flicker'), 1000);
            }, 2600);
        }
    }

    const init = () => document.querySelectorAll('.lights-string').forEach(start);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();
})();
</script>
@endPushOnce
