import L from 'leaflet';
import { Map as GlMap, Marker, Popup, NavigationControl } from 'maplibre-gl';

/**
 * Tombol 3D/2D pada peta Leaflet. Plugin Leaflet tidak bisa miring (pitch), jadi mode 3D = peta MapLibre
 * di atas peta Leaflet, menyalin pin + garis. Klik di 3D diteruskan ke Leaflet (mode pilih lokasi tetap jalan).
 */
// Sama dengan tombol 3D di demo openfreemap.org: style Liberty (sudah ada gedung 3D) + peta miring
const STYLE_3D = import.meta.env.VITE_MAP_STYLE_URL || 'https://tiles.openfreemap.org/styles/liberty';

export function add3d(map, el) {
    let gl = null;
    let box = null;
    let markers = [];
    let timer;

    function sync() {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (!gl || !gl.getSource('gm-lines')) return;
            markers.forEach((m) => m.remove());
            markers = [];
            const lines = [];
            map.eachLayer((layer) => {
                if (layer instanceof L.Marker) {
                    const node = document.createElement('div');
                    node.className = 'gm-pin-wrap';
                    node.innerHTML = layer.options.icon?.options.html || '';
                    const marker = new Marker({ element: node, anchor: 'bottom' }).setLngLat([layer.getLatLng().lng, layer.getLatLng().lat]);
                    const content = layer.getPopup()?.getContent();
                    if (content) {
                        const popup = new Popup({ offset: 40 });
                        if (typeof content === 'string') popup.setHTML(content);
                        else popup.setDOMContent(content.cloneNode(true));
                        marker.setPopup(popup);
                    }
                    markers.push(marker.addTo(gl));
                    layer.off('move', sync).on('move', sync);
                } else if (layer instanceof L.Polyline && !(layer instanceof L.Polygon)) {
                    lines.push(layer.toGeoJSON());
                }
            });
            gl.getSource('gm-lines').setData({ type: 'FeatureCollection', features: lines });
        }, 50);
    }

    function open() {
        box = L.DomUtil.create('div', 'gm-3d', el);
        L.DomEvent.disableClickPropagation(box);
        L.DomEvent.disableScrollPropagation(box);
        // Gedung baru kelihatan dari dekat: kalau masih jauh, dekatkan ke pin pertama (atau pusat peta)
        let c = map.getCenter();
        let zoom = map.getZoom() - 1;
        if (zoom < 15) {
            let first = null;
            map.eachLayer((layer) => { if (!first && layer instanceof L.Marker) first = layer.getLatLng(); });
            c = first || c;
            zoom = 15;
        }
        // zoom MapLibre = zoom Leaflet - 1
        gl = new GlMap({ container: box, style: STYLE_3D, center: [c.lng, c.lat], zoom, pitch: 0, bearing: 0, maxPitch: 65 });
        gl.addControl(new NavigationControl({ visualizePitch: true }), 'top-left');
        // Tombol putar + miring, untuk PC/touchpad yang tidak bisa klik kanan + geser
        const pad = L.DomUtil.create('div', 'gm-cam', box);
        [['\u21ba', 'Putar kiri', () => ({ bearing: gl.getBearing() - 30 })],
            ['\u21bb', 'Putar kanan', () => ({ bearing: gl.getBearing() + 30 })],
            ['\u25b2', 'Lebih miring', () => ({ pitch: Math.min(65, gl.getPitch() + 10) })],
            ['\u25bc', 'Lebih tegak', () => ({ pitch: Math.max(0, gl.getPitch() - 10) })],
        ].forEach(([icon, title, next]) => {
            const b = L.DomUtil.create('button', 'gm-3d-btn', pad);
            b.type = 'button';
            b.textContent = icon;
            b.title = title;
            b.addEventListener('click', () => gl.easeTo({ ...next(), duration: 300 }));
        });
        gl.on('load', () => {
            gl.easeTo({ pitch: 50, duration: 800 });
            gl.addSource('gm-lines', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            gl.addLayer({ id: 'gm-lines', type: 'line', source: 'gm-lines', paint: { 'line-color': '#4a90e2', 'line-width': 4 } });
            sync();
        });
        gl.on('click', (e) => {
            if (e.originalEvent.target !== gl.getCanvas()) return;
            map.fire('click', { latlng: L.latLng(e.lngLat.lat, e.lngLat.lng) });
        });
        map.on('layeradd layerremove', sync);
    }

    function close() {
        const c = gl.getCenter();
        map.off('layeradd layerremove', sync);
        map.setView([c.lat, c.lng], Math.round(gl.getZoom() + 1), { animate: false });
        gl.remove();
        box.remove();
        gl = box = null;
        markers = [];
    }

    const control = L.control({ position: 'topright' });
    control.onAdd = () => {
        const button = L.DomUtil.create('button', 'gm-3d-btn');
        button.type = 'button';
        button.textContent = '3D';
        L.DomEvent.disableClickPropagation(button);
        L.DomEvent.on(button, 'click', () => {
            if (gl) close();
            else open();
            button.textContent = gl ? '2D' : '3D';
            el.classList.toggle('gm-is-3d', !!gl);
        });
        return button;
    };
    control.addTo(map);
}
