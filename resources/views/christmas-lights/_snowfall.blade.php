{{--
    Falling snow that settles into a drift along the bottom of its section.
    Drop inside a `relative isolate` section; it sits under the section's content.
    Elements in the section marked `data-snow-ledge` collect snow along their top edge.
    Pass `layer` (a z-index class) to lift the canvas above a background such as the hero map.
--}}
<canvas class="lights-snowfall pointer-events-none absolute inset-0 {{ $layer ?? '-z-10' }} h-full w-full" aria-hidden="true"></canvas>

@pushOnce('scripts')
<script>
/**
 * Snowfall with accumulation. Flakes fall at three depths (small, slow and
 * faint far away; large, soft and quick up close), sway and drift with a
 * slowly shifting wind. Near flakes that reach the ground add to a height
 * map, which slumps like real snow and is drawn as a shaded drift.
 */
(function () {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function startSnowfall(canvas) {
        const ctx = canvas.getContext('2d');
        const COLUMN = 3;
        let width = 0, height = 0, dpr = 1;
        let flakes = [], ground = [], maxDrift = 40;
        let ledges = [];
        const section = canvas.parentElement;
        const ledgeElements = Array.from(section.querySelectorAll('[data-snow-ledge]'));
        const LEDGE_MAX = 11;
        const LEDGE_INSET = 5;
        let wind = 0, windTarget = 0, time = 0, last = 0;
        let running = false, visible = true, frame = 0;

        const rand = (min, max) => min + Math.random() * (max - min);

        function makeFlake(anywhere) {
            const depth = Math.random();
            const r = depth < 0.55 ? rand(0.6, 1.4) : depth < 0.9 ? rand(1.4, 2.4) : rand(2.4, 4.2);
            return {
                x: rand(-20, width + 20),
                y: anywhere ? rand(-height, height) : rand(-40, -5),
                r,
                speed: 18 + r * 16 + rand(-6, 6),
                sway: rand(6, 22) * (r / 3),
                phase: rand(0, Math.PI * 2),
                spin: rand(0.6, 1.6),
                alpha: Math.min(0.95, 0.35 + r * 0.17),
                settles: r >= 1.4,
            };
        }

        function seedGround(oldGround, oldWidth) {
            const cols = Math.ceil(width / COLUMN) + 1;
            const next = new Array(cols);
            for (let i = 0; i < cols; i++) {
                const x = i * COLUMN;
                if (oldGround.length && oldWidth) {
                    next[i] = oldGround[Math.min(oldGround.length - 1, Math.round((x / width) * oldWidth / COLUMN))];
                } else {
                    // A light dusting with gentle hummocks to start from.
                    next[i] = 7 + Math.sin(x / 90) * 3 + Math.sin(x / 37 + 1.3) * 1.6 + Math.sin(x / 13) * 0.6;
                }
            }
            ground = next;
        }

        function resize() {
            const rect = canvas.getBoundingClientRect();
            const oldWidth = width;
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = Math.max(1, rect.width);
            height = Math.max(1, rect.height);
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            maxDrift = Math.max(26, Math.min(64, height * 0.085));

            const target = Math.round(Math.min(220, Math.max(60, width / 7)));
            if (flakes.length === 0) {
                flakes = Array.from({ length: target }, () => makeFlake(true));
            } else if (flakes.length < target) {
                while (flakes.length < target) { flakes.push(makeFlake(true)); }
            } else {
                flakes.length = target;
            }
            seedGround(ground, oldWidth);
            measureLedges();
        }

        /**
         * The top edge of each marked box, in canvas coordinates. Snow already
         * on a box is kept (stretched to its new width) when the layout changes.
         */
        function measureLedges() {
            const origin = canvas.getBoundingClientRect();
            const previous = new Map(ledges.map((l) => [l.el, l]));
            ledges = ledgeElements.map((el) => {
                const rect = el.getBoundingClientRect();
                if (rect.width === 0 || rect.height === 0) { return null; }
                const x = rect.left - origin.left + LEDGE_INSET;
                const w = rect.width - LEDGE_INSET * 2;
                const cols = Math.max(2, Math.ceil(w / COLUMN) + 1);
                const old = previous.get(el);
                const snow = new Array(cols);
                for (let i = 0; i < cols; i++) {
                    snow[i] = old
                        ? old.snow[Math.min(old.snow.length - 1, Math.round(i / (cols - 1) * (old.snow.length - 1)))]
                        : 1.2 * edgeFactor(i, cols) + Math.random() * 0.6;
                }
                return { el, x, y: rect.top - origin.top + 1, w, snow };
            }).filter(Boolean);
        }

        /** 0 at a box's corners, 1 a little way in: snow slides off the ends. */
        function edgeFactor(i, cols) {
            const fromEdge = Math.min(i, cols - 1 - i) * COLUMN;
            return Math.min(1, fromEdge / 22);
        }

        function ledgeUnder(x) {
            for (const ledge of ledges) {
                if (x >= ledge.x && x <= ledge.x + ledge.w) { return ledge; }
            }
            return null;
        }

        function ledgeHeightAt(ledge, x) {
            return ledge.snow[Math.max(0, Math.min(ledge.snow.length - 1, Math.round((x - ledge.x) / COLUMN)))];
        }

        function depositOnLedge(ledge, x, r) {
            const cols = ledge.snow.length;
            const center = Math.round((x - ledge.x) / COLUMN);
            const spread = Math.ceil(r * 1.8);
            for (let d = -spread; d <= spread; d++) {
                const i = center + d;
                if (i < 0 || i >= cols) { continue; }
                const falloff = 1 - Math.abs(d) / (spread + 1);
                const cap = LEDGE_MAX * (0.35 + 0.65 * edgeFactor(i, cols));
                const room = Math.max(0, 1 - ledge.snow[i] / cap);
                ledge.snow[i] += r * 0.3 * falloff * room;
            }
        }

        function groundAt(x) {
            const i = Math.max(0, Math.min(ground.length - 1, Math.round(x / COLUMN)));
            return ground[i];
        }

        function deposit(x, r) {
            const center = Math.round(x / COLUMN);
            const spread = Math.ceil(r * 2.2);
            for (let d = -spread; d <= spread; d++) {
                const i = center + d;
                if (i < 0 || i >= ground.length) { continue; }
                const falloff = 1 - Math.abs(d) / (spread + 1);
                // Growth slows as the drift nears its maximum, so it never looks capped flat.
                const room = Math.max(0, 1 - ground[i] / maxDrift);
                ground[i] += r * 0.22 * falloff * room;
            }
        }

        function slump(heights) {
            // Snow slumps: steep steps between neighbours even out.
            for (let pass = 0; pass < 2; pass++) {
                for (let i = 1; i < heights.length; i++) {
                    const diff = heights[i] - heights[i - 1];
                    if (Math.abs(diff) > 1.1) {
                        const move = diff * 0.25;
                        heights[i] -= move;
                        heights[i - 1] += move;
                    }
                }
            }
        }

        function settle() {
            slump(ground);
            for (const ledge of ledges) {
                slump(ledge.snow);
                // Whatever piles past the ends falls off.
                const cols = ledge.snow.length;
                ledge.snow[0] *= 0.6;
                ledge.snow[cols - 1] *= 0.6;
            }
        }

        function update(dt) {
            time += dt;
            if (Math.random() < dt * 0.25) { windTarget = rand(-14, 14); }
            wind += (windTarget - wind) * Math.min(1, dt * 0.4);

            for (const f of flakes) {
                const prevY = f.y;
                f.phase += dt * f.spin;
                f.y += f.speed * dt;
                f.x += (wind * (0.4 + f.r / 4) + Math.sin(f.phase) * f.sway * 0.6) * dt;

                if (f.x < -30) { f.x = width + 20; }
                if (f.x > width + 30) { f.x = -20; }

                // Landing on a box: only flakes that cross its snow surface from above.
                if (f.settles) {
                    const ledge = ledgeUnder(f.x);
                    if (ledge) {
                        const surface = ledge.y - ledgeHeightAt(ledge, f.x);
                        if (prevY + f.r <= surface && f.y + f.r >= surface) {
                            depositOnLedge(ledge, f.x, f.r);
                            Object.assign(f, makeFlake(false));
                            continue;
                        }
                    }
                }

                const floor = height - groundAt(f.x);
                if (f.y + f.r >= floor) {
                    if (f.settles && f.x >= 0 && f.x <= width) { deposit(f.x, f.r); }
                    Object.assign(f, makeFlake(false));
                }
            }

            if (++frame % 3 === 0) { settle(); }
        }

        function drawFlake(f) {
            const x = f.x + Math.sin(f.phase) * f.sway * 0.15;
            if (f.r > 2.4) {
                const g = ctx.createRadialGradient(x, f.y, 0, x, f.y, f.r * 1.8);
                g.addColorStop(0, `rgba(255,255,255,${f.alpha})`);
                g.addColorStop(0.45, `rgba(255,255,255,${f.alpha * 0.6})`);
                g.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.arc(x, f.y, f.r * 1.8, 0, Math.PI * 2);
                ctx.fill();
            } else {
                ctx.fillStyle = `rgba(255,255,255,${f.alpha})`;
                ctx.beginPath();
                ctx.arc(x, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        function driftPath() {
            ctx.beginPath();
            ctx.moveTo(0, height);
            ctx.lineTo(0, height - ground[0]);
            for (let i = 1; i < ground.length - 1; i++) {
                const x = i * COLUMN;
                const xNext = (i + 1) * COLUMN;
                ctx.quadraticCurveTo(x, height - ground[i], (x + xNext) / 2, height - (ground[i] + ground[i + 1]) / 2);
            }
            ctx.lineTo(width, height - ground[ground.length - 1]);
            ctx.lineTo(width, height);
            ctx.closePath();
        }

        function drawDrift() {
            const top = height - maxDrift - 4;

            // Soft shadow where the drift meets the background.
            ctx.save();
            ctx.shadowColor = 'rgba(4, 24, 18, 0.45)';
            ctx.shadowBlur = 14;
            ctx.shadowOffsetY = -3;
            driftPath();
            const body = ctx.createLinearGradient(0, top, 0, height);
            body.addColorStop(0, '#FFFFFF');
            body.addColorStop(0.55, '#F1F6F9');
            body.addColorStop(1, '#DCE7EE');
            ctx.fillStyle = body;
            ctx.fill();
            ctx.restore();

            // Cool blue shading in the hollows, from a slightly lowered copy of the surface.
            ctx.save();
            driftPath();
            ctx.clip();
            ctx.globalAlpha = 0.35;
            ctx.translate(0, 6);
            driftPath();
            ctx.fillStyle = '#C9DAE6';
            ctx.fill();
            ctx.restore();

            // Bright crest along the top edge.
            ctx.save();
            ctx.beginPath();
            ctx.moveTo(0, height - ground[0]);
            for (let i = 1; i < ground.length; i++) { ctx.lineTo(i * COLUMN, height - ground[i]); }
            ctx.strokeStyle = 'rgba(255,255,255,0.9)';
            ctx.lineWidth = 1.2;
            ctx.stroke();
            ctx.restore();

            // A few twinkling ice crystals on the surface.
            for (let i = 0; i < ground.length; i += 23) {
                const twinkle = (Math.sin(time * 2.2 + i * 1.7) + 1) / 2;
                if (twinkle < 0.82) { continue; }
                const x = i * COLUMN;
                const y = height - ground[i] + 3;
                ctx.fillStyle = `rgba(255, 250, 220, ${(twinkle - 0.82) * 5})`;
                ctx.fillRect(x - 0.75, y - 0.75, 1.5, 1.5);
            }
        }

        function ledgePath(ledge) {
            const { x, y, snow } = ledge;
            const base = y + 2;
            ctx.beginPath();
            ctx.moveTo(x - 1, base);
            ctx.lineTo(x, y - snow[0]);
            for (let i = 1; i < snow.length - 1; i++) {
                const cx = x + i * COLUMN;
                ctx.quadraticCurveTo(cx, y - snow[i], cx + COLUMN / 2, y - (snow[i] + snow[i + 1]) / 2);
            }
            ctx.lineTo(x + (snow.length - 1) * COLUMN, y - snow[snow.length - 1]);
            ctx.lineTo(x + (snow.length - 1) * COLUMN + 1, base);
            ctx.closePath();
        }

        function drawLedges() {
            for (const ledge of ledges) {
                ctx.save();
                ctx.shadowColor = 'rgba(4, 24, 18, 0.4)';
                ctx.shadowBlur = 6;
                ctx.shadowOffsetY = -1;
                ledgePath(ledge);
                const body = ctx.createLinearGradient(0, ledge.y - LEDGE_MAX, 0, ledge.y + 2);
                body.addColorStop(0, '#FFFFFF');
                body.addColorStop(1, '#D9E5ED');
                ctx.fillStyle = body;
                ctx.fill();
                ctx.restore();
            }
        }

        function draw() {
            ctx.clearRect(0, 0, width, height);
            for (const f of flakes) { if (!f.settles) { drawFlake(f); } }
            drawLedges();
            drawDrift();
            for (const f of flakes) { if (f.settles) { drawFlake(f); } }
        }

        function loop(now) {
            if (!running) { return; }
            const dt = Math.min(0.05, (now - (last || now)) / 1000);
            last = now;
            update(dt);
            draw();
            requestAnimationFrame(loop);
        }

        function setRunning(on) {
            if (on === running) { return; }
            running = on;
            if (on) { last = 0; requestAnimationFrame(loop); }
        }

        resize();
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(() => { resize(); if (!running) { draw(); } });
            observer.observe(canvas);
            // Boxes that appear later (e.g. the countdown once Alpine shows it) get measured too.
            ledgeElements.forEach((el) => observer.observe(el));
        }

        if (reduceMotion) {
            // A still scene: a settled drift and a few resting flakes.
            ground = ground.map((h, i) => h + 10 + Math.sin(i / 11) * 3);
            ledges.forEach((ledge) => {
                ledge.snow = ledge.snow.map((h, i) => LEDGE_MAX * 0.6 * edgeFactor(i, ledge.snow.length) + Math.sin(i / 5) * 0.8);
            });
            draw();
            return;
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                setRunning(visible && !document.hidden);
            }).observe(canvas);
        }
        document.addEventListener('visibilitychange', () => setRunning(visible && !document.hidden));
        setRunning(true);
    }

    function init() {
        document.querySelectorAll('canvas.lights-snowfall').forEach(startSnowfall);
    }

    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', init) : init();
})();
</script>
@endPushOnce
