// Small force-directed drawing of the knowledge graph (individuals and the object properties between them).
// No library: a spring layout is computed once, nodes can be dragged afterwards.

const container = document.getElementById('kg');
const dataEl = document.getElementById('kg-data');

if (container && dataEl) {
    init(JSON.parse(dataEl.textContent));
}

function init(data) {
    const NS = 'http://www.w3.org/2000/svg';
    const W = container.clientWidth || 900;
    const H = container.clientHeight || 520;
    const R = 13;
    const palette = ['#ea580c', '#0284c7', '#059669', '#7c3aed', '#db2777', '#ca8a04', '#475569', '#0d9488', '#dc2626'];
    const groups = [...new Set(data.nodes.map((n) => n.group))].sort();
    const color = (g) => palette[groups.indexOf(g) % palette.length];

    const nodes = data.nodes.map((n, i) => ({
        ...n,
        x: W / 2 + Math.cos(i * 2.4) * W * 0.3,
        y: H / 2 + Math.sin(i * 2.4) * H * 0.3,
    }));
    const byId = Object.fromEntries(nodes.map((n) => [n.id, n]));
    const edges = data.edges.filter((e) => byId[e.from] && byId[e.to] && e.from !== e.to).map((e) => ({ ...e, a: byId[e.from], b: byId[e.to] }));

    // ---- layout (Fruchterman-Reingold) using only asserted links
    const springs = edges.filter((e) => !e.inferred);
    const k = Math.sqrt((W * H) / Math.max(nodes.length, 1)) * 0.55;
    let temperature = W / 8;
    for (let it = 0; it < 400; it++) {
        const disp = new Map(nodes.map((n) => [n, { x: 0, y: 0 }]));
        for (const u of nodes) {
            for (const v of nodes) {
                if (u === v) continue;
                const dx = u.x - v.x, dy = u.y - v.y;
                const d = Math.max(Math.hypot(dx, dy), 0.01);
                const f = (k * k) / d;
                disp.get(u).x += (dx / d) * f;
                disp.get(u).y += (dy / d) * f;
            }
        }
        for (const e of springs) {
            const dx = e.a.x - e.b.x, dy = e.a.y - e.b.y;
            const d = Math.max(Math.hypot(dx, dy), 0.01);
            const f = (d * d) / k;
            disp.get(e.a).x -= (dx / d) * f; disp.get(e.a).y -= (dy / d) * f;
            disp.get(e.b).x += (dx / d) * f; disp.get(e.b).y += (dy / d) * f;
        }
        for (const n of nodes) {
            const d = disp.get(n);
            // gentle pull to the centre keeps unconnected nodes on screen
            d.x += (W / 2 - n.x) * 0.25; d.y += (H / 2 - n.y) * 0.25;
            const len = Math.max(Math.hypot(d.x, d.y), 0.01);
            n.x += (d.x / len) * Math.min(len, temperature);
            n.y += (d.y / len) * Math.min(len, temperature);
            n.x = Math.min(W - 40, Math.max(40, n.x));
            n.y = Math.min(H - 34, Math.max(24, n.y));
        }
        temperature *= 0.985;
    }

    // ---- drawing
    const mk = (name, attrs = {}, parent) => {
        const el = document.createElementNS(NS, name);
        for (const [a, v] of Object.entries(attrs)) el.setAttribute(a, v);
        parent?.appendChild(el);
        return el;
    };
    const svg = mk('svg', { width: '100%', height: '100%', viewBox: `0 0 ${W} ${H}` }, container);
    const defs = mk('defs', {}, svg);
    for (const [id, fill] of [['arrow', '#a8a29e'], ['arrow-inferred', '#8b5cf6']]) {
        const m = mk('marker', { id, viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 6, markerHeight: 6, orient: 'auto-start-reverse' }, defs);
        mk('path', { d: 'M 0 0 L 10 5 L 0 10 z', fill }, m);
    }
    const edgeLayer = mk('g', {}, svg);
    const nodeLayer = mk('g', {}, svg);

    const edgeEls = edges.map((e) => {
        const g = mk('g', { class: e.inferred ? 'kg-inferred' : 'kg-asserted', style: e.inferred ? 'display:none' : '' }, edgeLayer);
        const line = mk('line', {
            stroke: e.inferred ? '#8b5cf6' : '#a8a29e', 'stroke-width': 1.2, 'stroke-dasharray': e.inferred ? '4 3' : '',
            'marker-end': `url(#${e.inferred ? 'arrow-inferred' : 'arrow'})`,
        }, g);
        const title = mk('title', {}, line);
        title.textContent = `${e.a.label} ${e.label} ${e.b.label}${e.inferred ? ' (inferred)' : ''}`;
        const text = mk('text', { 'font-size': 10, fill: e.inferred ? '#6d28d9' : '#57534e', 'text-anchor': 'middle', visibility: 'hidden', 'paint-order': 'stroke', stroke: '#fafaf9', 'stroke-width': 3 }, g);
        text.textContent = e.label;
        return { e, g, line, text };
    });

    const nodeEls = nodes.map((n) => {
        const g = mk('g', { style: 'cursor:grab' }, nodeLayer);
        mk('circle', { r: R, fill: color(n.group), stroke: '#fff', 'stroke-width': 2 }, g);
        const t = mk('text', { y: R + 12, 'text-anchor': 'middle', 'font-size': 11, fill: '#292524', 'paint-order': 'stroke', stroke: '#fafaf9', 'stroke-width': 3 }, g);
        t.textContent = n.label;
        const title = mk('title', {}, g);
        title.textContent = `${n.label} (${n.group})`;
        return { n, g };
    });

    const place = () => {
        for (const { e, line, text } of edgeEls) {
            const dx = e.b.x - e.a.x, dy = e.b.y - e.a.y;
            const d = Math.max(Math.hypot(dx, dy), 1);
            line.setAttribute('x1', e.a.x + (dx / d) * R); line.setAttribute('y1', e.a.y + (dy / d) * R);
            line.setAttribute('x2', e.b.x - (dx / d) * (R + 2)); line.setAttribute('y2', e.b.y - (dy / d) * (R + 2));
            text.setAttribute('x', (e.a.x + e.b.x) / 2); text.setAttribute('y', (e.a.y + e.b.y) / 2 - 3);
        }
        for (const { n, g } of nodeEls) g.setAttribute('transform', `translate(${n.x},${n.y})`);
    };
    place();

    // ---- interaction
    const highlight = (node) => {
        for (const { e, g, text } of edgeEls) {
            const on = !node || e.a === node || e.b === node;
            g.style.opacity = on ? 1 : 0.08;
            text.setAttribute('visibility', node && on ? 'visible' : 'hidden');
        }
        for (const { n, g } of nodeEls) {
            const linked = !node || n === node || edges.some((e) => (e.a === node && e.b === n) || (e.b === node && e.a === n));
            g.style.opacity = linked ? 1 : 0.25;
        }
    };

    const point = (ev) => {
        const r = svg.getBoundingClientRect();
        return { x: ((ev.clientX - r.left) / r.width) * W, y: ((ev.clientY - r.top) / r.height) * H };
    };

    for (const { n, g } of nodeEls) {
        let drag = null;
        g.addEventListener('pointerenter', () => !drag && highlight(n));
        g.addEventListener('pointerleave', () => !drag && highlight(null));
        g.addEventListener('pointerdown', (ev) => {
            g.setPointerCapture(ev.pointerId);
            drag = { moved: false, start: point(ev) };
            g.style.cursor = 'grabbing';
        });
        g.addEventListener('pointermove', (ev) => {
            if (!drag) return;
            const p = point(ev);
            if (Math.hypot(p.x - drag.start.x, p.y - drag.start.y) > 3) drag.moved = true;
            n.x = Math.min(W - 10, Math.max(10, p.x));
            n.y = Math.min(H - 34, Math.max(20, p.y));
            place();
        });
        g.addEventListener('pointerup', () => {
            const clicked = drag && !drag.moved;
            drag = null;
            g.style.cursor = 'grab';
            if (clicked) window.location.href = `${container.dataset.base}/${encodeURIComponent(n.id)}`;
        });
    }

    document.getElementById('kg-inferred')?.addEventListener('change', (ev) => {
        for (const { g, e } of edgeEls) if (e.inferred) g.style.display = ev.target.checked ? '' : 'none';
    });

    const legend = document.getElementById('kg-legend');
    if (legend) {
        for (const g of groups) {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 ring-1 ring-stone-200';
            const dot = document.createElement('span');
            dot.className = 'inline-block size-2.5 rounded-full';
            dot.style.background = color(g);
            chip.append(dot, document.createTextNode(g));
            legend.appendChild(chip);
        }
    }
}
