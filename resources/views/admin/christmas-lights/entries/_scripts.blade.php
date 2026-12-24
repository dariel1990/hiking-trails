<script>
/**
 * Entry photos: each one uploads to a temporary folder as soon as it is
 * picked; the form submits the ordered list of existing ids and new paths.
 */
function lightsPhotos(existing) {
    let nextKey = 0;
    const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

    return {
        items: existing.map((item) => ({ ...item, key: ++nextKey, uploading: false })),
        error: '',

        addFiles(files) {
            this.error = '';
            Array.from(files || []).filter((file) => file.type.startsWith('image/')).forEach((file) => this.upload(file));
        },

        async upload(file) {
            const item = { key: ++nextKey, thumbnail_url: URL.createObjectURL(file), uploading: true };
            this.items.push(item);
            const body = new FormData();
            body.append('photo', file);

            try {
                const res = await fetch(@json(route('admin.christmas-lights.photos.upload')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                    body,
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) { throw new Error(data.errors?.photo?.[0] || data.message || 'Upload failed.'); }

                const live = this.items.find((i) => i.key === item.key);
                if (!live) { this.discard(data); return; }
                Object.assign(live, { path: data.path, thumbnail_path: data.thumbnail_path, thumbnail_url: data.thumbnail_url, uploading: false });
            } catch (e) {
                this.items = this.items.filter((i) => i.key !== item.key);
                this.error = file.name + ': ' + e.message;
            }
        },

        move(index, step) {
            const target = index + step;
            if (target < 0 || target >= this.items.length) { return; }
            const [item] = this.items.splice(index, 1);
            this.items.splice(target, 0, item);
        },

        remove(index) {
            const [item] = this.items.splice(index, 1);
            if (item.path) { this.discard(item); }
        },

        discard(item) {
            fetch(@json(route('admin.christmas-lights.photos.delete')), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ path: item.path, thumbnail_path: item.thumbnail_path }),
            }).catch(() => {});
        },
    };
}
</script>

@if($contest->hasAddresses())
<script src="https://api.mapbox.com/mapbox-gl-js/v3.10.0/mapbox-gl.js"></script>
<script>
/**
 * House location: "Find on map" looks the address up (OpenStreetMap
 * Nominatim); clicking the map or dragging the pin fine-tunes it.
 */
document.addEventListener('DOMContentLoaded', function () {
    mapboxgl.accessToken = @json(config('services.mapbox.access_token'));

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const addressInput = document.getElementById('address');
    const dropdown = document.getElementById('search-results-dropdown');
    const status = document.getElementById('search-status');
    const hasPoint = latInput.value !== '' && lngInput.value !== '';
    const start = hasPoint ? [parseFloat(lngInput.value), parseFloat(latInput.value)] : [-127.1698, 54.7804];

    const map = new mapboxgl.Map({
        container: 'coordinate-map',
        style: 'mapbox://styles/mapbox/standard',
        center: start,
        zoom: hasPoint ? 16 : 13,
        attributionControl: false,
    });
    map.addControl(new mapboxgl.NavigationControl({ showCompass: false }), 'bottom-right');

    const marker = new mapboxgl.Marker({ draggable: true, color: '#B3202A' }).setLngLat(start);
    if (hasPoint) { marker.addTo(map); }

    function setPoint(lng, lat) {
        marker.setLngLat([lng, lat]).addTo(map);
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
    }

    marker.on('dragend', () => { const p = marker.getLngLat(); setPoint(p.lng, p.lat); });
    map.on('click', (e) => setPoint(e.lngLat.lng, e.lngLat.lat));

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function findAddress() {
        let query = addressInput.value.trim();
        if (query.length < 3) { return; }
        if (!/smithers|telkwa|houston|burns lake|bc\b|british columbia/i.test(query)) { query += ', Smithers, BC'; }

        status.textContent = 'Searching…';
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&countrycodes=ca&limit=5&q=${encodeURIComponent(query)}`);
            const results = await res.json();
            status.textContent = results.length ? '' : 'Address not found — click the house on the map instead.';
            if (results.length === 1) {
                pick(results[0]);
                return;
            }
            dropdown.innerHTML = results.map((r, i) => `
                <button type="button" data-index="${i}" class="block w-full border-b p-3 text-left text-sm hover:bg-muted last:border-b-0">${escapeHtml(r.display_name)}</button>
            `).join('');
            dropdown.classList.toggle('hidden', !results.length);
            dropdown.querySelectorAll('button').forEach((btn) => btn.addEventListener('click', () => pick(results[Number(btn.dataset.index)])));
        } catch (e) {
            status.textContent = 'Search is unavailable — click the house on the map instead.';
        }
    }

    function pick(result) {
        const lat = parseFloat(result.lat);
        const lng = parseFloat(result.lon);
        setPoint(lng, lat);
        map.flyTo({ center: [lng, lat], zoom: 17 });
        dropdown.classList.add('hidden');
        status.textContent = 'Check the pin is on the right house.';
    }

    document.getElementById('find-address-btn').addEventListener('click', findAddress);
    addressInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); findAddress(); } });
    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && e.target.id !== 'find-address-btn') { dropdown.classList.add('hidden'); }
    });
});
</script>
@endif
