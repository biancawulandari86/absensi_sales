import L from 'leaflet';
import { Map as GlMap, Marker, Popup, NavigationControl } from 'maplibre-gl';

/**
 * Tombol 3D/2D pada peta Leaflet. Plugin Leaflet tidak bisa miring (pitch), jadi mode 3D = peta MapLibre
 * di atas peta Leaflet, menyalin pin + garis. Klik di 3D diteruskan ke Leaflet (mode pilih lokasi tetap jalan).
 */
export function add3d(map, el, style) {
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
        const c = map.getCenter();
        // zoom MapLibre = zoom Leaflet - 1
        gl = new GlMap({ container: box, style, center: [c.lng, c.lat], zoom: map.getZoom() - 1, pitch: 55, bearing: -15, maxPitch: 70 });
        gl.addControl(new NavigationControl({ visualizePitch: true }), 'top-left');
        gl.on('load', () => {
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
