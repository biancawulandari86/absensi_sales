import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'maplibre-gl/dist/maplibre-gl.css';
import { maplibreGL } from '@maplibre/maplibre-gl-leaflet';
import { add3d } from './map-3d';

/**
 * Peta Leaflet bergaya Liquid Glass. Elemen ditandai lewat atribut:
 *   data-map="route"  data-points='[{lat,lng,label,type,title,time,sub}]'  [data-road="1"] [data-distance-target="#id"]
 *   data-map="pick"   data-lat-input="#id" data-lng-input="#id"  [data-lat= data-lng=]   (klik/drag pin = isi input)
 *   data-map="ab"     [data-b-lat data-b-lng data-b-label] + el._setB(lat,lng,title)/_clearB(); titik A dari event window 'geo' {lat,lng}; garis A -> B
 * Peta dasar: OpenFreeMap (dark = filter CSS). Rute jalan: OSRM publik (demo, fair use); gagal = garis lurus putus-putus.
 */
// OpenFreeMap (vector, tanpa API key). Override style lewat VITE_MAP_STYLE_URL.
const STYLE_URL = import.meta.env.VITE_MAP_STYLE_URL || 'https://tiles.openfreemap.org/styles/liberty';
const ATTR = '<a href="https://openfreemap.org">OpenFreeMap</a> &copy; <a href="https://www.openmaptiles.org/">OpenMapTiles</a> Data from <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
const OSRM = 'https://router.project-osrm.org/route/v1/driving/';
const isDark = () => document.documentElement.classList.contains('dark');
const maps = new Set();

// Pin gaya Google Maps (tetesan air, ujung bawah = titik lokasi). Warna lewat class gm-<type> di app.css.
function pin(label, type, color) {
    // color (peta semua sales): warna per sales; type 'off' = cincin merah. Hanya hex 6 digit.
    const fill = /^#[0-9a-f]{6}$/i.test(color || '') ? ` style="fill:${color}"` : '';
    const ring = fill && type === 'off' ? ' gm-ring' : '';
    return L.divIcon({
        className: 'gm-pin-wrap',
        html: `<svg class="gm-pin gm-${type || 'visit'}${ring}" width="34" height="44" viewBox="0 0 34 44" aria-hidden="true">
            <path class="gm-pin-body"${fill} d="M17 1C8.2 1 1 8 1 16.7 1 28.6 17 43 17 43s16-14.4 16-26.3C33 8 25.8 1 17 1z"/>
            <circle cx="17" cy="16.5" r="9.5" fill="rgba(255,255,255,0.18)"/>
            <text x="17" y="21" text-anchor="middle" class="gm-pin-label">${label}</text>
        </svg>`,
        iconSize: [34, 44],
        iconAnchor: [17, 43],
        popupAnchor: [0, -40],
    });
}

function popupNode(p) {
    const box = document.createElement('div');
    box.className = 'gm-popup';
    const t = document.createElement('strong');
    t.textContent = `${p.label ? p.label + '. ' : ''}${p.title || ''}`;
    box.appendChild(t);
    [p.time, p.sub].filter(Boolean).forEach((line) => {
        const d = document.createElement('div');
        d.textContent = line;
        box.appendChild(d);
    });
    return box;
}

function baseMap(el, opts = {}) {
    const map = L.map(el, { zoomControl: true, attributionControl: true, scrollWheelZoom: false, minZoom: 1, maxZoom: 19, ...opts });
    const tiles = maplibreGL({ style: STYLE_URL }).addTo(map);
    map.attributionControl.addAttribution(ATTR);
    add3d(map, el, STYLE_URL);
    el._tiles = tiles;
    el._map = map;
    maps.add(el);

    // klik peta mengaktifkan scroll-zoom (supaya scroll halaman tidak tersangkut)
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());

    if (window.ResizeObserver) new ResizeObserver(() => map.invalidateSize()).observe(el);
    return map;
}

// Ganti tile saat tema berubah
new MutationObserver(() => {
    maps.forEach((el) => {
        if (!document.body.contains(el)) maps.delete(el);
    });
}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

const km = (m) => (m < 1000 ? `${Math.round(m)} m` : `${(m / 1000).toFixed(1)} km`);

/** Garis lurus dulu (langsung tampil), lalu timpa dengan rute jalan OSRM bila berhasil. */
async function drawLine(map, group, pts, { road, onDistance }) {
    group.clearLayers();
    if (pts.length < 2) return;

    const latlngs = pts.map((p) => [p.lat, p.lng]);
    const straight = L.polyline(latlngs, { color: '#4a90e2', weight: 3, opacity: 0.7, dashArray: '6 8' }).addTo(group);

    let straightM = 0;
    for (let i = 1; i < latlngs.length; i++) straightM += map.distance(latlngs[i - 1], latlngs[i]);
    onDistance && onDistance(straightM, false);

    if (!road) return;
    try {
        const coords = pts.map((p) => `${p.lng},${p.lat}`).join(';');
        const ctrl = new AbortController();
        const timer = setTimeout(() => ctrl.abort(), 8000);
        const res = await fetch(`${OSRM}${coords}?overview=full&geometries=geojson`, { signal: ctrl.signal });
        clearTimeout(timer);
        if (!res.ok) return;
        const data = await res.json();
        const route = data.routes && data.routes[0];
        if (!route) return;
        group.clearLayers();
        L.geoJSON(route.geometry, { style: { color: '#4a90e2', weight: 5, opacity: 0.9 } }).addTo(group);
        onDistance && onDistance(route.distance, true);
    } catch (e) { /* tetap garis lurus */ }
}

function setText(sel, text) {
    if (!sel) return;
    document.querySelectorAll(sel).forEach((n) => { n.textContent = text; });
}

function initRoute(el) {
    let points = [];
    try { points = JSON.parse(el.dataset.points || '[]'); } catch (e) { /* kosong */ }

    const map = baseMap(el);
    const group = L.featureGroup().addTo(map);
    const lines = L.featureGroup().addTo(map);

    if (!points.length) {
        map.setView([-2.5, 118], 4); // Indonesia
        const empty = document.createElement('div');
        empty.className = 'gm-empty';
        empty.textContent = 'Belum ada titik untuk ditampilkan';
        el.appendChild(empty);
        return;
    }

    points.forEach((p) => L.marker([p.lat, p.lng], { icon: pin(p.label, p.type, p.color) }).bindPopup(popupNode(p)).addTo(group));

    if (points.length === 1) map.setView([points[0].lat, points[0].lng], 16);
    else map.fitBounds(group.getBounds(), { padding: [40, 40], maxZoom: 17 });

    // Peta semua sales: garis lurus putus-putus per sales (warna sales), tanpa OSRM
    if (points.some((p) => p.color) && el.dataset.line !== '0') {
        const bySales = {};
        points.forEach((p) => { (bySales[p.user_id] = bySales[p.user_id] || []).push(p); });
        Object.values(bySales).forEach((list) => {
            if (list.length > 1) L.polyline(list.map((p) => [p.lat, p.lng]), { color: list[0].color, weight: 3, opacity: 0.6, dashArray: '6 8' }).addTo(lines);
        });
        return;
    }

    if (el.dataset.line === '0') return;

    drawLine(map, lines, points, {
        road: el.dataset.road === '1',
        onDistance: (m, road) => setText(el.dataset.distanceTarget, `${km(m)}${road ? ' (jalan)' : ' (garis lurus)'}`),
    });
}

function initPick(el) {
    const latIn = document.querySelector(el.dataset.latInput);
    const lngIn = document.querySelector(el.dataset.lngInput);
    const lat0 = parseFloat(el.dataset.lat);
    const lng0 = parseFloat(el.dataset.lng);
    const has = !Number.isNaN(lat0) && !Number.isNaN(lng0);

    const map = baseMap(el);
    map.setView(has ? [lat0, lng0] : [-2.5, 118], has ? 16 : 4);

    let marker = null;
    const set = (lat, lng, zoom) => {
        const ll = [lat, lng];
        if (!marker) {
            marker = L.marker(ll, { draggable: true, icon: pin('B', 'visit') }).addTo(map);
            marker.on('dragend', () => { const p = marker.getLatLng(); set(p.lat, p.lng); });
        } else marker.setLatLng(ll);
        if (latIn) { latIn.value = lat.toFixed(7); latIn.dispatchEvent(new Event('input', { bubbles: true })); }
        if (lngIn) { lngIn.value = lng.toFixed(7); lngIn.dispatchEvent(new Event('input', { bubbles: true })); }
        if (zoom) map.setView(ll, zoom);
    };

    if (has) set(lat0, lng0);
    map.on('click', (e) => set(e.latlng.lat, e.latlng.lng));
    el._setPoint = (lat, lng, zoom = 17) => set(lat, lng, zoom);
}

function initAB(el) {
    const map = baseMap(el);
    const group = L.featureGroup().addTo(map);
    const lines = L.featureGroup().addTo(map);
    map.setView([-2.5, 118], 4);

    let a = null;
    let b = null;
    let aMarker = null;
    let bMarker = null;

    const redraw = () => {
        const withBoth = a && b;
        if (withBoth) {
            drawLine(map, lines, [a, b], {
                road: true,
                onDistance: (m, road) => setText(el.dataset.distanceTarget, `${km(m)}${road ? ' (jalan)' : ' (garis lurus)'}`),
            });
        } else {
            lines.clearLayers();
            setText(el.dataset.distanceTarget, '-');
        }
        if (group.getLayers().length) map.fitBounds(group.getBounds(), { padding: [40, 40], maxZoom: 17 });
    };

    // B = customer tujuan (bisa diganti kapan saja)
    el._setB = (lat, lng, title) => {
        b = { lat, lng, label: 'B', type: 'visit', title: title || 'Customer' };
        if (bMarker) group.removeLayer(bMarker);
        bMarker = L.marker([lat, lng], { icon: pin('B', 'visit') }).bindPopup(popupNode(b)).addTo(group);
        redraw();
    };
    el._clearB = () => {
        b = null;
        if (bMarker) { group.removeLayer(bMarker); bMarker = null; }
        redraw();
    };

    const lat0 = parseFloat(el.dataset.bLat);
    const lng0 = parseFloat(el.dataset.bLng);
    if (!Number.isNaN(lat0) && !Number.isNaN(lng0)) el._setB(lat0, lng0, el.dataset.bLabel);

    // A = posisi sales saat ini (event 'geo' dari capture-form)
    window.addEventListener('geo', (e) => {
        if (!document.body.contains(el)) return;
        const d = e.detail || {};
        if (typeof d.lat !== 'number') return;
        a = { lat: d.lat, lng: d.lng, label: 'A', type: 'start', title: 'Posisi Anda' };
        if (aMarker) aMarker.setLatLng([d.lat, d.lng]);
        else aMarker = L.marker([d.lat, d.lng], { icon: pin('A', 'start') }).bindPopup(popupNode(a)).addTo(group);
        redraw();
    });
}

export function initMaps() {
    document.querySelectorAll('[data-map]').forEach((el) => {
        if (el.dataset.mapReady) return;
        el.dataset.mapReady = '1';
        const kind = el.dataset.map;
        if (kind === 'route') initRoute(el);
        else if (kind === 'pick') initPick(el);
        else if (kind === 'ab') initAB(el);
    });
}
