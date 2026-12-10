<script src="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.js"></script>
<script>
/**
 * Lights tour map: a night-time Mapbox map with a glowing numbered pin per house.
 * Pins open a small card; "See this house" scrolls to the entry.
 */
document.addEventListener('DOMContentLoaded', function () {
    const pins = @json($mapPins);
    const container = document.getElementById('lights-map');
    if (!container || !pins.length || typeof mapboxgl === 'undefined') { return; }

    mapboxgl.accessToken = @json($mapboxToken);
    let votedId = @json($userVoteEntryId);

    const map = new mapboxgl.Map({
        container,
        style: 'mapbox://styles/mapbox/standard',
        center: [pins[0].lng, pins[0].lat],
        zoom: 13,
        attributionControl: true,
        cooperativeGestures: true,
    });
    map.addControl(new mapboxgl.NavigationControl({ showCompass: false }), 'top-right');

    // Night lighting makes the gold pins glow like the real thing.
    map.on('style.load', () => {
        try { map.setConfigProperty('basemap', 'lightPreset', 'night'); } catch (e) { /* older styles */ }
    });

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const markers = {};

    pins.forEach((pin) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.className = 'lights-marker' + (pin.id === votedId ? ' is-voted' : '');
        const dot = document.createElement('span');
        dot.className = 'lights-marker-dot';
        dot.textContent = pin.number;
        el.append(dot);
        el.setAttribute('aria-label', pin.label);

        const popup = new mapboxgl.Popup({ offset: 22, closeButton: false, maxWidth: '240px' }).setHTML(`
            <div class="w-60">
                ${pin.thumb ? `<img src="${escapeHtml(pin.thumb)}" alt="" class="h-32 w-full object-cover">` : ''}
                <div class="p-3">
                    <p class="font-bold text-forest-900">${escapeHtml(pin.label)}</p>
                    <p class="mt-0.5 text-xs text-gray-500">${escapeHtml(pin.address)}</p>
                    <button type="button" data-entry="${pin.id}" class="lights-popup-link mt-2.5 w-full rounded-full px-3 py-1.5 text-xs font-semibold" style="background: var(--xmas-evergreen); color: #fff;">See this house</button>
                </div>
            </div>`);

        markers[pin.id] = new mapboxgl.Marker({ element: el }).setLngLat([pin.lng, pin.lat]).setPopup(popup).addTo(map);
    });

    container.addEventListener('click', (e) => {
        const link = e.target.closest('.lights-popup-link');
        if (!link) { return; }
        window.dispatchEvent(new CustomEvent('lights-show-entry', { detail: { id: Number(link.dataset.entry) } }));
    });

    window.addEventListener('lights-vote-changed', (e) => {
        votedId = e.detail.id;
        Object.entries(markers).forEach(([id, marker]) => marker.getElement().classList.toggle('is-voted', Number(id) === votedId));
    });

    function fitAll(animate) {
        if (pins.length === 1) {
            map.jumpTo({ center: [pins[0].lng, pins[0].lat], zoom: 15 });
            return;
        }
        const bounds = new mapboxgl.LngLatBounds();
        pins.forEach((pin) => bounds.extend([pin.lng, pin.lat]));
        map.fitBounds(bounds, { padding: 60, maxZoom: 16, duration: animate ? 800 : 0 });
    }

    fitAll(false);
    document.getElementById('lights-map-reset')?.addEventListener('click', () => fitAll(true));
});
</script>
